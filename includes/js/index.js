// Import styles so Webpack can bundle and output to public/css
import '../styles/_index.scss';

function setupRegistrationUsername() {
    const field = document.getElementById('registration-username');
    const error = document.getElementById('registration-username-error');
    if (!field || !error) return;

    function showError() {
        const value = field.value;
        const letters = (value.match(/[A-Za-z]/g) || []).length;
        const digits = (value.match(/[0-9]/g) || []).length;
    
        if (!value) {
            error.textContent = 'Enter a username.';
        } else if (/[^A-Za-z0-9]/.test(value)) {
            error.textContent = 'Remove spaces and special characters.';
        } else if (letters < 3) {
            const missing = 3 - letters;
            error.textContent = `Add at least ${missing} more ${missing === 1 ? 'letter' : 'letters'}.`;
        } else if (digits < 2) {
            error.textContent = digits === 0
                ? 'Add at least 2 digits.'
                : 'Add at least 1 more digit.';
        } else if (value.length > 20) {
            error.textContent = 'Shorten your username to 20 characters.';
        } else {
            error.textContent = '';
            field.removeAttribute('aria-invalid');
            return;
        }
    
        field.setAttribute('aria-invalid', 'true');
    }

    field.addEventListener('invalid', showError);

    field.addEventListener('input', () => {
        if (field.validity.valid) {
            error.textContent = '';
            field.removeAttribute('aria-invalid');
        } else if (field.getAttribute('aria-invalid') === 'true') {
            showError();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupRegistrationUsername);
} else {
    setupRegistrationUsername();
}