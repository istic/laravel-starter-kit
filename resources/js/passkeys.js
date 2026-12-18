import { Passkeys } from '@laravel/passkeys';

/**
 * Wire up passkey sign-in on the login page and passkey registration on the
 * profile page. Both are progressive: without WebAuthn support the passkey
 * controls are hidden and the password forms work as before.
 */
export function initPasskeys() {
    const loginButton = document.querySelector('[data-passkey-login]');
    const registerForm = document.querySelector('[data-passkey-register]');

    if (!loginButton && !registerForm) {
        return;
    }

    if (!Passkeys.isSupported()) {
        document.querySelector('[data-passkey-login-section]')?.setAttribute('hidden', '');
        registerForm?.setAttribute('hidden', '');
        document.querySelector('[data-passkey-unsupported]')?.removeAttribute('hidden');
        return;
    }

    if (loginButton) {
        initLogin(loginButton);
    }

    if (registerForm) {
        initRegister(registerForm);
    }
}

function initLogin(button) {
    const section = button.closest('[data-passkey-login-section]') ?? button.parentElement;
    const remember = () => document.querySelector('input[name="remember"]')?.checked ?? false;
    const onSuccess = (response) => {
        window.location.assign(response?.redirect ?? '/dashboard');
    };

    // Offer passkeys in the email field's autofill dropdown, where supported.
    Passkeys.autofill({ remember })
        .then((response) => {
            if (response) {
                onSuccess(response);
            }
        })
        .catch((error) => showError(section, error));

    button.addEventListener('click', async () => {
        clearError(section);
        button.disabled = true;

        try {
            onSuccess(await Passkeys.verify({ remember }));
        } catch (error) {
            showError(section, error);
            button.disabled = false;
        }
    });
}

function initRegister(form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(form);

        const submit = form.querySelector('[type="submit"]');
        const name = form.querySelector('input[name="name"]').value.trim();

        if (submit) {
            submit.disabled = true;
        }

        try {
            await Passkeys.register({ name });
            window.location.reload();
        } catch (error) {
            showError(form, error);

            if (submit) {
                submit.disabled = false;
            }
        }
    });
}

function showError(container, error) {
    const target = container.querySelector('[data-passkey-error]');

    if (!target) {
        console.error('[passkeys]', error);
        return;
    }

    // A cancelled browser prompt is not worth an error message.
    if (['AbortError', 'NotAllowedError', 'UserCancelledError'].includes(error?.name)) {
        return;
    }

    target.textContent = error?.message || 'Something went wrong with the passkey. Please try again.';
    target.removeAttribute('hidden');
}

function clearError(container) {
    const target = container.querySelector('[data-passkey-error]');

    if (target) {
        target.textContent = '';
        target.setAttribute('hidden', '');
    }
}
