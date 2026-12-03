// Extracted from resources/views/admin/grade-levels/index.blade.php
document.addEventListener('DOMContentLoaded', function() {
            // --- Existing script for Edit Modal ---
            const editModal = document.getElementById('editGradeLevelModal');
            editModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const level = button.getAttribute('data-level');

                const form = editModal.querySelector('#editGradeLevelForm');
                const nameInput = editModal.querySelector('#edit_name');
                const levelInput = editModal.querySelector('#edit_level');

                form.action = `/admin/grade-levels/${id}`;
                nameInput.value = name;
                levelInput.value = level;
            });

            // --- New script for adding/removing sections in Add Modal ---
            const addSectionBtn = document.getElementById('add-section-btn');
            const sectionsContainer = document.getElementById('sections-container');

            // Add a new section input field
            addSectionBtn.addEventListener('click', function() {
                const newSectionDiv = document.createElement('div');
                newSectionDiv.classList.add('input-group', 'mb-2');
                newSectionDiv.innerHTML = `
                <input type="text" class="form-control" name="sections[]" placeholder="Section Name">
                <button class="btn btn-outline-danger remove-section-btn" type="button">Remove</button>
            `;
                sectionsContainer.appendChild(newSectionDiv);
            });

            // Remove a section input field using event delegation
            sectionsContainer.addEventListener('click', function(event) {
                if (event.target && event.target.classList.contains('remove-section-btn')) {
                    event.target.closest('.input-group').remove();
                }
            });

            // Initialize DataTables for the grade levels table
            if (window.jQuery && $.fn.DataTable) {
                $('#grade-levels-table').DataTable();
            }
        });
