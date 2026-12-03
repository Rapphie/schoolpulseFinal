// Extracted from resources/views/admin/teachers/edit.blade.php
document.addEventListener('DOMContentLoaded', function() {
                    const input = document.getElementById('profile_picture');
                    const preview = document.getElementById('profile_picture_preview');
                    const cancelBtn = document.getElementById('profile_picture_cancel');

                    if (!input || !preview || !cancelBtn) return;

                    let objectUrl = null;

                    // Only show cancel when a new file is selected
                    cancelBtn.style.display = 'none';

                    function resetToOriginal() {
                        if (objectUrl) {
                            URL.revokeObjectURL(objectUrl);
                            objectUrl = null;
                        }
                        input.value = '';
                        preview.src = preview.getAttribute('data-original-src') || preview.src;
                        cancelBtn.style.display = 'none';
                    }

                    input.addEventListener('change', function() {
                        const file = input.files && input.files[0];
                        if (!file) {
                            resetToOriginal();
                            return;
                        }
                        if (!file.type || !file.type.startsWith('image/')) {
                            resetToOriginal();
                            return;
                        }
                        if (objectUrl) URL.revokeObjectURL(objectUrl);
                        objectUrl = URL.createObjectURL(file);
                        preview.src = objectUrl;
                        cancelBtn.style.display = '';
                    });

                    cancelBtn.addEventListener('click', function() {
                        resetToOriginal();
                    });
                });
