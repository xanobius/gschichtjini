const { calendar, error: errorMessage } = document.body.dataset;
const storageKey = `calendar-${calendar}`;
const sheet = document.querySelector('.sheet');
const content = document.querySelector('.sheet-content');
const toast = document.querySelector('.toast');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

// Only remembers which doors look open. Whether a door may be opened is decided on the server.
let opened = [];
try {
    opened = JSON.parse(localStorage.getItem(storageKey)) ?? [];
} catch {
    // Private mode or damaged data: start with closed doors.
}

let toastTimer;
function notify(message) {
    toast.textContent = message;
    toast.dataset.visible = '';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => delete toast.dataset.visible, 3500);
}

async function openDoor(door) {
    if (door.dataset.opening !== undefined) return;
    door.dataset.opening = '';

    try {
        const [response] = await Promise.all([
            fetch(door.dataset.url),
            new Promise((resolve) => setTimeout(resolve, reducedMotion ? 0 : 450)),
        ]);
        if (!response.ok) throw new Error(String(response.status));
        content.innerHTML = await response.text();
        // Older iPhones and Macs cannot play Ogg Vorbis: say so instead of showing a dead player.
        const unsupported = content.querySelector('.sheet-unsupported');
        if (unsupported && !content.querySelector('audio').canPlayType('audio/ogg; codecs="vorbis"')) unsupported.hidden = false;
        sheet.showModal();
        sheet.scrollTop = 0;

        door.dataset.opened = '';
        opened = [...new Set([...opened, Number(door.dataset.day)])];
        try {
            localStorage.setItem(storageKey, JSON.stringify(opened));
        } catch {
            // Not essential.
        }
    } catch {
        notify(errorMessage);
    } finally {
        delete door.dataset.opening;
    }
}

for (const door of document.querySelectorAll('.door')) {
    if (door.dataset.url && opened.includes(Number(door.dataset.day))) door.dataset.opened = '';

    door.addEventListener('click', () => {
        if (door.dataset.url) {
            openDoor(door);
            return;
        }
        door.dataset.shake = '';
        door.addEventListener('animationend', () => delete door.dataset.shake, { once: true });
        notify(door.dataset.locked);
    });
}

// Closing also stops the audio.
sheet.addEventListener('close', () => {
    content.querySelector('audio')?.pause();
    content.replaceChildren();
});
sheet.addEventListener('click', (event) => {
    if (event.target === sheet) sheet.close();
});

// A tab left open overnight should show the new door.
const loadedOn = new Date().toDateString();
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && !sheet.open && new Date().toDateString() !== loadedOn) location.reload();
});
