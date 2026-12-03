// Extracted from resources/views/admin/teachers/index.blade.php
document.addEventListener('DOMContentLoaded', function() {
            // Initialize DataTable with better configuration for list view
            $('#teachersTable').DataTable({
                responsive: true,
                order: [
                    [1, 'asc']
                ], // Sort by name column (index 1)
                columnDefs: [{
                        orderable: false,
                        targets: [0, 7]
                    }, // Disable sorting for profile image and actions columns
                    {
                        width: "8%",
                        targets: 0
                    }, // Profile column width
                    {
                        width: "14%",
                        targets: 1
                    }, // Name column width
                    {
                        width: "12%",
                        targets: 2
                    }, // Grade level column width
                    {
                        width: "12%",
                        targets: 3
                    }, // Section column width
                    {
                        width: "20%",
                        targets: 4
                    }, // Contact column width
                    {
                        width: "17%",
                        targets: 5
                    }, // Subjects column width
                    {
                        width: "9%",
                        targets: 6
                    }, // Status column width
                    {
                        width: "8%",
                        targets: 7
                    } // Actions column width
                ],
                language: {
                    lengthMenu: "Show _MENU_ teachers per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ teachers",
                    infoEmpty: "Showing 0 to 0 of 0 teachers",
                    infoFiltered: "(filtered from _MAX_ total teachers)"
                },
                dom: 'lrtip' // This removes the search box from the DataTable
            });

            // Connect the custom search box to DataTable
            $('#searchTeacher').on('keyup', function() {
                $('#teachersTable').DataTable().search(this.value).draw();
            });

            // Connect the grade level filter
            $('#gradeLevelFilter').on('change', function() {
                let value = $(this).val();
                $('#teachersTable').DataTable().column(2).search(value).draw();
            });

            // Connect the status filter
            $('#statusFilter').on('change', function() {
                let value = $(this).val();
                $('#teachersTable').DataTable().column(6).search(value).draw();
            });

            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Initialize popovers
            var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
            var popoverList = popoverTriggerList.map(function(popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl)
            })
        });
