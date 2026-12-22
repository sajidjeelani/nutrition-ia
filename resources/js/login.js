/** Display-only login controls. Credentials are never read or submitted. */
export function togglePasswordVisibility(input, button) {
    if (!input) return;
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(visible));
    button.setAttribute('aria-label', visible ? button.dataset.hideLabel : button.dataset.showLabel);
    button.textContent = visible ? button.dataset.hide : button.dataset.show;
}

export function showAuthenticationUnavailable(event, form) {
    event.preventDefault();
    const feedback = form.querySelector('[data-login-feedback]');
    if (!feedback) return;
    feedback.textContent = form.dataset.unavailableMessage;
    feedback.classList.remove('d-none');
    feedback.focus();
}

export function initLoginPreview($) {
    $('[data-login-preview]').each(function () {
        const form = this;
        const $form = $(form);
        $form.on('submit', function (event) {
            showAuthenticationUnavailable(event, form);
        });
        $form.find('[data-password-toggle]').on('click', function () {
            togglePasswordVisibility(document.getElementById(this.getAttribute('aria-controls')), this);
        }).prop('disabled', false);
        // Enable submission only after the handler that cancels it is attached.
        $form.find('[data-login-submit]').prop('disabled', false);
    });
}
