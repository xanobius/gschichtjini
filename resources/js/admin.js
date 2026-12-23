import './passkeys';

// Chunked audio upload for the Filament admin. Works around low PHP upload limits on shared hosting.
const RETRY_DELAYS = [1000, 3000, 8000];
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function uuid() {
    return crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
        (+c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (+c / 4)))).toString(16));
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('chunkedAudioUpload', (config, state) => ({
        config,
        state,
        uploads: [],
        dragging: false,
        running: false,

        get files() {
            if (this.config.multiple) return this.state ?? [];
            return this.state ? [{ path: this.state, name: this.uploaded?.path === this.state ? this.uploaded.name : '' }] : [];
        },

        uploaded: null,

        add(fileList) {
            const files = [...fileList].slice(0, this.config.multiple ? undefined : 1);

            for (const file of files) {
                this.uploads.push({
                    id: uuid(),
                    name: file.name,
                    file,
                    progress: 0,
                    error: file.size > this.config.maxBytes ? this.config.messages.tooLarge : null,
                });
            }

            this.run();
        },

        retry(upload) {
            upload.error = null;
            upload.id = uuid();
            this.run();
        },

        cancel(upload) {
            upload.cancelled = true;
            this.uploads = this.uploads.filter((u) => u.id !== upload.id);
        },

        remove(file) {
            this.state = this.config.multiple ? this.state.filter((f) => f.path !== file.path) : null;
        },

        // One file at a time keeps the load on the host low.
        async run() {
            if (this.running) return;
            this.running = true;
            this.notifyForm('form-processing-started', { message: this.config.messages.uploading });

            let next;
            while ((next = this.uploads.find((u) => !u.error))) {
                await this.send(next);
            }

            this.running = false;
            this.notifyForm('form-processing-finished');
        },

        async send(upload) {
            const total = Math.max(1, Math.ceil(upload.file.size / this.config.chunkBytes));

            try {
                for (let index = 0; index < total; index++) {
                    if (upload.cancelled) return;
                    const result = await this.sendChunk(upload, index, total);
                    upload.progress = (index + 1) / total;

                    if (result.file && !upload.cancelled) {
                        this.done(upload, result.file);
                        return;
                    }
                }
                if (!upload.cancelled) upload.error = this.config.messages.failed;
            } catch (error) {
                upload.error = error.message || this.config.messages.failed;
            }
        },

        async sendChunk(upload, index, total) {
            const start = index * this.config.chunkBytes;

            for (let attempt = 0; ; attempt++) {
                const body = new FormData();
                body.append('upload_id', upload.id);
                body.append('index', index);
                body.append('total', total);
                body.append('name', upload.name);
                body.append('chunk', upload.file.slice(start, start + this.config.chunkBytes), 'chunk');

                let response = null;
                try {
                    response = await fetch(this.config.uploadUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.config.csrf },
                        body,
                    });
                } catch {
                    // Connection lost: retried below.
                }

                if (response?.ok) return response.json();

                // A rejected file stays rejected, only connection and server errors are worth retrying.
                if (response?.status === 422) {
                    const { errors, message } = await response.json();
                    throw new Error(Object.values(errors ?? {})[0]?.[0] ?? message);
                }
                if (attempt >= RETRY_DELAYS.length || upload.cancelled) throw new Error(this.config.messages.failed);
                await wait(RETRY_DELAYS[attempt]);
            }
        },

        done(upload, file) {
            this.uploads = this.uploads.filter((u) => u.id !== upload.id);

            if (this.config.multiple) {
                this.state = [...(this.state ?? []), { path: file.path, name: file.name }];
            } else {
                this.uploaded = { path: file.path, name: upload.name };
                this.state = file.path;
            }
        },

        // Filament disables the submit button of the form between these two events.
        notifyForm(name, detail = {}) {
            this.$root.closest('form')?.dispatchEvent(new CustomEvent(name, { composed: true, cancelable: true, detail }));
        },
    }));
});
