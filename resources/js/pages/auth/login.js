// Login page: password visibility toggle and the inline "recover account" flow.
//
// The password-reset URL is rendered by the Blade view as a JSON blob
// (#login-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('login-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const loginButton = document.getElementById('login-button');
    const forgotPasswordLink = document.getElementById('forgot-password-link');
    const recoverButton = document.getElementById('recover-button');
    const passwordField = document.querySelector('label[for="password"]').parentElement;
    const roleField = document.querySelector('label[for="role"]').parentElement;
    const rememberMeField = document.querySelector('.form-check');
    const form = document.getElementById('form');
    const h3 = document.querySelector('.login-content h3');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    }

    forgotPasswordLink.addEventListener('click', function(e) {
        e.preventDefault();
        passwordField.classList.add('d-none');
        roleField.classList.add('d-none');
        rememberMeField.classList.add('d-none');
        loginButton.classList.add('d-none');
        recoverButton.classList.remove('d-none');
        h3.textContent = 'Recover Account';
        form.action = pageData.passwordEmailUrl;
        forgotPasswordLink.textContent = 'Back to Login';
    });

    recoverButton.addEventListener('click', function() {
        form.submit();
    });
});
