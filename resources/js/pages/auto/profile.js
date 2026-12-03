// Extracted from resources/views/profile.blade.php
document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('profile_picture');
            const preview = document.getElementById('profile_picture_preview');
            const cancelBtn = document.getElementById('profile_picture_cancel');

            if (!input || !preview || !cancelBtn) return;

            let objectUrl = null;

            function resetToOriginal() {
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                input.value = '';
                preview.src = preview.getAttribute('data-original-src') || preview.src;
                cancelBtn.style.display = 'none';
            }

            input.addEventListener('change', function(e) {
                if (e.target.files && e.target.files[0]) {
                    if (objectUrl) {
                        URL.revokeObjectURL(objectUrl);
                    }
                    objectUrl = URL.createObjectURL(e.target.files[0]);
                    preview.src = objectUrl;
                    cancelBtn.style.display = 'inline-block';
                }
            });

            cancelBtn.addEventListener('click', resetToOriginal);

            // Password visibility toggles
            document.querySelectorAll('.toggle-password').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var targetId = this.getAttribute('data-target');
                    var input = document.getElementById(targetId);
                    if (!input) return;
                    var isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';

                    var icon = this.querySelector('i');
                    if (icon) {
                        if (isPassword) {
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        } else {
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                    }
                    this.title = isPassword ? 'Hide password' : 'Show password';
                });
            });
        });
