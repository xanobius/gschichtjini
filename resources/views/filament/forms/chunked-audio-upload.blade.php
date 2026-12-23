<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="chunkedAudioUpload(@js($getUploadConfig()), $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }})"
        class="audio-upload"
    >
        <input
            x-ref="input"
            type="file"
            accept="{{ $getAccept() }}"
            @if ($isMultiple()) multiple @endif
            x-on:change="add($event.target.files); $event.target.value = ''"
            hidden
        >

        <template x-if="!config.disabled && (config.multiple || (!state && !uploads.length))">
            <button
                type="button"
                class="audio-upload-drop"
                x-on:click="$refs.input.click()"
                x-on:dragover.prevent="dragging = true"
                x-on:dragleave="dragging = false"
                x-on:drop.prevent="dragging = false; add($event.dataTransfer.files)"
                x-bind:data-dragging="dragging"
            >
                <strong>{{ $isMultiple() ? __('admin.upload.choose_many') : __('admin.upload.choose') }}</strong>
                <span>{{ __('admin.upload.formats') }}</span>
            </button>
        </template>

        <template x-for="upload in uploads" x-bind:key="upload.id">
            <div class="audio-upload-row">
                <div class="audio-upload-line">
                    <span class="audio-upload-name" x-text="upload.name"></span>
                    <span x-show="!upload.error" x-text="Math.round(upload.progress * 100) + ' %'"></span>
                    <button type="button" x-show="upload.error && upload.file" x-on:click="retry(upload)">{{ __('admin.upload.retry') }}</button>
                    <button type="button" x-on:click="cancel(upload)">{{ __('admin.upload.remove') }}</button>
                </div>
                <progress max="1" x-bind:value="upload.progress" x-show="!upload.error"></progress>
                <p class="audio-upload-error" role="alert" x-show="upload.error" x-text="upload.error"></p>
            </div>
        </template>

        <template x-for="file in files" x-bind:key="file.path">
            <div class="audio-upload-row">
                <div class="audio-upload-line">
                    <span class="audio-upload-name" x-text="file.name"></span>
                    <button type="button" x-show="!config.disabled" x-on:click="remove(file)">{{ __('admin.upload.remove') }}</button>
                </div>
                <audio controls preload="none" x-bind:src="config.listenUrl + '?path=' + encodeURIComponent(file.path)"></audio>
            </div>
        </template>
    </div>
</x-dynamic-component>
