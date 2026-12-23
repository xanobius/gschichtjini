// The audiobook player. There is one <audio> element for the whole visit: it lives outside the DOM,
// so it keeps playing while Livewire navigates between pages, and iOS keeps it unlocked for auto-advance.
const audio = new Audio();
audio.preload = 'metadata';

const SAVE_EVERY_MS = 15_000;
const STALE_AFTER_MS = 5 * 60_000;
export const RATES = [0.75, 1, 1.25, 1.5, 1.75, 2];

export function formatTime(seconds) {
    const s = Math.max(0, Math.floor(seconds || 0));
    const pad = (n) => String(n).padStart(2, '0');
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    return h ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`;
}

/** Older iPhones and Macs cannot play Ogg Vorbis. Everything else we accept plays everywhere. */
const canPlay = (mime) => mime !== 'audio/ogg' || audio.canPlayType('audio/ogg; codecs="vorbis"') !== '';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function fetchPosition(book) {
    const response = await fetch(book.positionUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
    if (!response.ok) throw new Error(String(response.status));
    return (await response.json()).position;
}

/** Where listening starts: the saved position, or the beginning after finishing the book. */
function startPoint(book, position) {
    const index = position && !position.completed ? book.chapters.findIndex((c) => c.id === position.chapter_id) : -1;
    return index < 0 ? { index: 0, seconds: 0 } : { index, seconds: position.seconds };
}

export function createPlayer() {
    return {
        book: null,
        index: 0,
        playing: false,
        waiting: false,
        failed: false,
        completed: false,
        open: false,
        time: 0,
        duration: 0,
        rate: 1,
        rates: RATES,
        sleep: 'off', // 'off' | 'chapter' | minutes
        sleepUntil: null,

        // Seek target while a newly set source has no metadata yet.
        pending: null,
        lastSaved: 0,
        hiddenAt: null,

        get chapter() {
            return this.book?.chapters[this.index] ?? null;
        },
        get unsupported() {
            return !!this.chapter && !canPlay(this.chapter.mime);
        },
        get percent() {
            return this.duration ? Math.min(100, (this.time / this.duration) * 100) : 0;
        },
        get hasNext() {
            return !!this.book && this.index < this.book.chapters.length - 1;
        },
        format: formatTime,

        boot() {
            const savedRate = Number(localStorage.getItem('player.rate'));
            if (RATES.includes(savedRate)) this.setRate(savedRate);

            audio.addEventListener('loadedmetadata', () => {
                if (Number.isFinite(audio.duration)) this.duration = audio.duration;
                if (this.pending !== null) {
                    audio.currentTime = Math.min(this.pending, Math.max(0, (audio.duration || Infinity) - 1));
                    this.pending = null;
                }
                audio.playbackRate = this.rate;
                this.updateSystemPosition();
            });
            audio.addEventListener('play', () => { this.playing = true; this.failed = false; });
            audio.addEventListener('playing', () => { this.waiting = false; this.updateSystemPosition(); });
            audio.addEventListener('waiting', () => { this.waiting = true; });
            audio.addEventListener('pause', () => {
                this.playing = false;
                this.waiting = false;
                // At the end of a chapter "ended" follows and saves the next chapter instead.
                if (!audio.ended) this.save();
            });
            audio.addEventListener('timeupdate', () => this.tick());
            audio.addEventListener('seeked', () => this.updateSystemPosition());
            audio.addEventListener('ended', () => this.chapterEnded());
            audio.addEventListener('error', () => {
                if (!audio.getAttribute('src')) return;
                this.pending ??= this.time;
                this.playing = this.waiting = false;
                this.failed = true;
            });

            window.addEventListener('pagehide', () => this.save({ beacon: true }));
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    this.hiddenAt = Date.now();
                    this.save({ beacon: true });
                } else if (this.hiddenAt && Date.now() - this.hiddenAt > STALE_AFTER_MS) {
                    this.refresh();
                }
            });

            this.registerSystemControls();
        },

        // --- Starting and moving -------------------------------------------------

        start(book, { index, seconds }) {
            if (this.book && this.book.slug !== book.slug) this.save();
            this.book = book;
            this.goTo(index, seconds, true);
        },

        goTo(index, seconds = 0, play = this.playing) {
            this.index = index;
            this.time = seconds;
            this.duration = this.chapter.duration ?? 0;
            this.failed = false;
            this.completed = false;
            this.pending = seconds;
            audio.src = this.chapter.src;
            audio.defaultPlaybackRate = this.rate;
            this.updateSystemMetadata();
            if (play) this.play();
            this.save();
        },

        async play() {
            if (this.failed) {
                this.failed = false;
                audio.load();
            }
            try {
                await audio.play();
            } catch (error) {
                // AbortError only means another chapter was chosen in the meantime.
                if (error.name !== 'AbortError') this.playing = false;
            }
        },

        toggle() {
            if (!audio.paused) return audio.pause();
            if (this.completed) return this.goTo(0, 0, true);
            return this.play();
        },

        seek(seconds) {
            const target = Math.min(Math.max(0, seconds), this.duration || Infinity);
            this.time = target;
            if (audio.readyState > 0) audio.currentTime = target;
            else this.pending = target;
            if (audio.paused) this.save();
        },
        skip(seconds) {
            this.seek(this.time + seconds);
        },
        next() {
            if (this.hasNext) this.goTo(this.index + 1);
        },
        previous() {
            // Like most players: first back to the start of the chapter, then to the previous one.
            if (this.time > 5 || this.index === 0) this.seek(0);
            else this.goTo(this.index - 1);
        },

        chapterEnded() {
            const stop = this.sleep === 'chapter';
            if (stop) this.setSleep('off');

            if (this.hasNext) {
                this.goTo(this.index + 1, 0, !stop);
                return;
            }
            this.completed = true;
            this.save();
        },

        // --- Speed and sleep timer -----------------------------------------------

        setRate(rate) {
            this.rate = rate;
            audio.defaultPlaybackRate = rate;
            audio.playbackRate = rate;
            localStorage.setItem('player.rate', rate);
            this.updateSystemPosition();
        },

        setSleep(value) {
            this.sleep = value;
            this.sleepUntil = typeof value === 'number' ? Date.now() + value * 60_000 : null;
        },

        // --- Progress ------------------------------------------------------------

        tick() {
            if (this.pending !== null) return;
            this.time = audio.currentTime;

            // Compared here because phones slow down timers while the screen is locked.
            if (this.sleepUntil && Date.now() >= this.sleepUntil) {
                this.setSleep('off');
                audio.pause();
                return;
            }
            if (!audio.paused && Date.now() - this.lastSaved > SAVE_EVERY_MS) this.save();
        },

        save({ beacon = false } = {}) {
            if (!this.book || !this.chapter) return;
            // Opening the app without listening must not overwrite progress from another device.
            if (beacon && audio.paused) return;
            this.lastSaved = Date.now();

            const body = new FormData();
            body.append('_token', csrf());
            body.append('chapter_id', this.chapter.id);
            body.append('seconds', Math.floor(this.time));
            body.append('completed', this.completed ? '1' : '0');

            if (beacon && navigator.sendBeacon?.(this.book.positionUrl, body)) return;
            fetch(this.book.positionUrl, { method: 'POST', body, headers: { Accept: 'application/json' }, keepalive: true }).catch(() => {});
        },

        /** Picks up progress made on another device, unless something is playing here. */
        async refresh() {
            const book = this.book;
            if (!book || !audio.paused) return;
            try {
                const position = await fetchPosition(book);
                if (!position || this.book !== book || !audio.paused) return;
                const { index, seconds } = startPoint(book, position);
                if (position.completed || (index === this.index && Math.abs(seconds - this.time) < 5)) return;
                this.index = index;
                this.time = this.pending = seconds;
                this.duration = this.chapter.duration ?? 0;
                audio.src = this.chapter.src;
                this.updateSystemMetadata();
            } catch {
                // Offline: keep the local position.
            }
        },

        // --- Lock screen and headphones --------------------------------------------

        registerSystemControls() {
            if (!('mediaSession' in navigator)) return;
            const handlers = {
                play: () => this.toggle(),
                pause: () => audio.pause(),
                seekbackward: (e) => this.skip(-(e.seekOffset || 15)),
                seekforward: (e) => this.skip(e.seekOffset || 30),
                seekto: (e) => this.seek(e.seekTime),
                previoustrack: () => this.previous(),
                nexttrack: () => this.next(),
            };
            for (const [action, handler] of Object.entries(handlers)) {
                try {
                    navigator.mediaSession.setActionHandler(action, handler);
                } catch {
                    // Not supported by this browser.
                }
            }
        },
        updateSystemMetadata() {
            if (!('mediaSession' in navigator)) return;
            navigator.mediaSession.metadata = new MediaMetadata({
                title: this.chapter.title,
                artist: this.book.author ?? '',
                album: this.book.title,
                artwork: [{ src: this.book.cover ?? '/icons/icon-512.png' }],
            });
        },
        updateSystemPosition() {
            if (!navigator.mediaSession?.setPositionState || !Number.isFinite(audio.duration) || !audio.duration) return;
            navigator.mediaSession.setPositionState({
                duration: audio.duration,
                playbackRate: this.rate,
                position: Math.min(audio.currentTime, audio.duration),
            });
        },
    };
}

export function registerBookPage(Alpine) {
    Alpine.data('bookPage', (book) => ({
        book,
        position: book.position,

        async init() {
            if (this.isCurrent) {
                this.$store.player.refresh();
                return;
            }
            // Livewire may show this page from its cache, so ask for the latest position before play is pressed.
            try {
                this.position = await fetchPosition(this.book);
            } catch {
                // Offline or no access: the position from the page has to do.
            }
        },

        get isCurrent() {
            return this.$store.player.book?.slug === this.book.slug;
        },
        get isPlaying() {
            return this.isCurrent && this.$store.player.playing;
        },
        get point() {
            const player = this.$store.player;
            return this.isCurrent ? { index: player.index, seconds: player.time } : startPoint(this.book, this.position);
        },
        get state() {
            if (this.isPlaying) return 'pause';
            if (this.isCurrent ? this.$store.player.completed : this.position?.completed) return 'restart';
            return this.point.index > 0 || this.point.seconds > 0 ? 'resume' : 'play';
        },
        isActive(index) {
            return this.state !== 'play' && this.state !== 'restart' && this.point.index === index;
        },

        toggle() {
            if (this.isCurrent) this.$store.player.toggle();
            else this.$store.player.start(this.book, this.point);
        },
        playChapter(index) {
            const player = this.$store.player;
            if (this.isCurrent && player.index === index) player.toggle();
            else player.start(this.book, { index, seconds: this.isActive(index) ? this.point.seconds : 0 });
        },
    }));
}
