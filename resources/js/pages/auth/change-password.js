// Change-password page: password visibility toggles.

document.addEventListener('DOMContentLoaded', function() {
    function togglePasswordVisibility(buttonId, inputId) {
        const toggleButton = document.getElementById(buttonId);
        const passwordInput = document.getElementById(inputId);

        if (toggleButton && passwordInput) {
            toggleButton.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' :
                    'password';
                passwordInput.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        }
    }

    togglePasswordVisibility('toggleCurrentPassword', 'current_password');
    togglePasswordVisibility('togglePassword', 'password');
    togglePasswordVisibility('togglePasswordConfirmation', 'password_confirmation');
});
