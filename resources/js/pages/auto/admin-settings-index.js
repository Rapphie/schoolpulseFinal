// Extracted from resources/views/admin/settings/index.blade.php
document.addEventListener('DOMContentLoaded', function() {
            const weightInputs = document.querySelectorAll('.weight-input');

            weightInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const row = this.closest('tr');
                    const inputs = row.querySelectorAll('.weight-input');
                    let total = 0;
                    inputs.forEach(i => total += parseInt(i.value) || 0);

                    const totalSpan = row.querySelector('.weight-total');
                    totalSpan.textContent = total;
                    totalSpan.className = 'weight-total ' + (total === 100 ? 'text-success' : 'text-danger');
                });
            });
        });
