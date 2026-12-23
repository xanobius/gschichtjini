import './passkeys';
import { createPlayer, registerBookPage } from './player';

// Livewire ships Alpine and starts it on DOMContentLoaded, after this module has run.
document.addEventListener('alpine:init', () => {
    window.Alpine.store('player', createPlayer());
    window.Alpine.store('player').boot();
    registerBookPage(window.Alpine);
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
