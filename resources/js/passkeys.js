import { NotSupportedError, PasskeyExistsError, Passkeys, ServerError, UserCancelledError } from '@laravel/passkeys';

// Works through data attributes and delegation, so it survives Livewire updates in the admin login.
//   <div data-passkeys data-error="…" …>   messages for this block
//     <button data-passkey-verify>         log in or confirm
//     <form data-passkey-register>         add a passkey

const scopeOf = (element) => element.closest('[data-passkeys]');
const remember = () => document.querySelector('input[name="remember"]')?.checked ?? true;

function show(scope, message) {
    const box = scope.querySelector('[data-passkey-message]');
    box.textContent = message ?? '';
    box.hidden = !message;
}

function fail(scope, error) {
    if (error instanceof UserCancelledError) return;
    // The confirmation has expired or the session has ended: the server knows where to go.
    if (error instanceof ServerError && [401, 419, 423].includes(error.status)) return location.reload();

    const { error: general, rejected, exists, unsupported, throttled } = scope.dataset;
    if (error instanceof PasskeyExistsError) show(scope, exists);
    else if (error instanceof NotSupportedError) show(scope, unsupported);
    else if (error instanceof ServerError && error.status === 422) show(scope, rejected ?? general);
    else if (error instanceof ServerError && error.status === 429) show(scope, throttled);
    else show(scope, general);
}

async function run(scope, button, action) {
    show(scope, null);
    button.disabled = true;
    try {
        await action();
    } catch (error) {
        fail(scope, error);
    } finally {
        button.disabled = false;
    }
}

const routes = ({ options, submit }) => (options ? { options, submit } : undefined);

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-passkey-verify]');
    if (!button) return;
    const scope = scopeOf(button);

    run(scope, button, async () => {
        const { redirect } = await Passkeys.verify({ remember, routes: routes(button.dataset) });
        location.assign(button.dataset.redirect || redirect || '/');
    });
});

document.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-passkey-register]')) return;
    event.preventDefault();
    const form = event.target;

    run(scopeOf(form), form.querySelector('button'), async () => {
        await Passkeys.register({ name: form.elements.name.value.trim() });
        location.reload();
    });
});

function deviceName() {
    const agent = navigator.userAgent;
    // iPads pretend to be Macs, but have a touch screen.
    if (/iPhone/.test(agent)) return 'iPhone';
    if (/iPad/.test(agent) || (/Macintosh/.test(agent) && navigator.maxTouchPoints > 1)) return 'iPad';
    if (/Android/.test(agent)) return 'Android';
    if (/Macintosh/.test(agent)) return 'Mac';
    if (/Windows/.test(agent)) return 'Windows';
    return '';
}

function setUp() {
    const supported = Passkeys.isSupported();
    for (const scope of document.querySelectorAll('[data-passkeys]')) {
        scope.toggleAttribute('data-unsupported', !supported);
    }
    if (!supported) return;

    const name = document.querySelector('[data-passkey-register] input[name="name"]');
    if (name && !name.value) name.value = deviceName();

    // Offers passkeys right in the email field, like saved passwords. Failing silently is fine here.
    const autofill = document.querySelector('[data-passkey-autofill]');
    if (autofill) {
        Passkeys.autofill({ remember })
            .then((response) => response && location.assign(response.redirect ?? '/'))
            .catch((error) => error instanceof ServerError && error.status === 422 && fail(scopeOf(autofill), error));
    }
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setUp);
else setUp();
