// Extracted from resources/views/admin/sections/index.blade.php
document.addEventListener('DOMContentLoaded', function() {
            function getActiveGrade() {
                const activeTab = document.querySelector('#gradeLevelTabs .nav-link.active');
                if (activeTab) {
                    const id = activeTab.id || '';
                    const match = id.match(/grade-(\d+)-tab/);
                    if (match && match[1]) return parseInt(match[1], 10);
                    const text = activeTab.textContent || '';
                    const textMatch = text.match(/Grade\s*(\d+)/i);
                    if (textMatch && textMatch[1]) return parseInt(textMatch[1], 10);
                }
                return null;
            }

            function setGradeDropdown(gradeLevel) {
                const dropdown = document.getElementById('grade_level_id');
                if (!dropdown || !gradeLevel) return;

                // Find the option that matches the grade level
                for (let option of dropdown.options) {
                    const optionText = option.textContent.toLowerCase();
                    if (optionText.includes('grade ' + gradeLevel) || optionText === 'grade ' + gradeLevel) {
                        dropdown.value = option.value;
                        break;
                    }
                }
            }

            // Initialize on load
            setGradeDropdown(getActiveGrade());

            // Update when a tab is shown
            document.querySelectorAll('#gradeLevelTabs .nav-link').forEach(function(el) {
                el.addEventListener('shown.bs.tab', function() {
                    setGradeDropdown(getActiveGrade());
                });
            });

            // Also refresh when modal opens
            const modal = document.getElementById('addClassModal');
            if (modal) {
                modal.addEventListener('shown.bs.modal', function() {
                    setGradeDropdown(getActiveGrade());
                });
            }

            // Initialize DataTables for each grade table
            if (window.jQuery && $.fn.DataTable) {
                document.querySelectorAll('table.js-datatable').forEach(function(tableEl) {
                    if (!$.fn.DataTable.isDataTable(tableEl)) {
                        $(tableEl).DataTable();
                    }
                });

                // Fix column sizing when switching tabs (tables inside hidden panes)
                document.querySelectorAll('#gradeLevelTabs .nav-link').forEach(function(tabEl) {
                    tabEl.addEventListener('shown.bs.tab', function() {
                        const targetSelector = tabEl.getAttribute('data-bs-target');
                        const pane = targetSelector ? document.querySelector(targetSelector) : null;
                        const tableEl = pane ? pane.querySelector('table.js-datatable') : null;
                        if (tableEl && $.fn.DataTable.isDataTable(tableEl)) {
                            $(tableEl).DataTable().columns.adjust();
                        }
                    });
                });
            }

            // Session Storage for Tab Persistence
            const gradeLevelTabStorageKey = 'admin-sections-active-grade-tab';

            const restoreGradeTab = function() {
                const savedTarget = sessionStorage.getItem(gradeLevelTabStorageKey);
                if (!savedTarget) {
                    return;
                }

                try {
                    const savedTabTrigger = document.querySelector(
                        `#gradeLevelTabs [data-bs-toggle="tab"][data-bs-target="${savedTarget}"]`
                    );

                    if (savedTabTrigger) {
                        bootstrap.Tab.getOrCreateInstance(savedTabTrigger).show();
                    }
                } catch (error) {
                    sessionStorage.removeItem(gradeLevelTabStorageKey);
                }
            };

            document.querySelectorAll('#gradeLevelTabs [data-bs-toggle="tab"]').forEach(function(tabTrigger) {
                tabTrigger.addEventListener('shown.bs.tab', function(event) {
                    sessionStorage.setItem(gradeLevelTabStorageKey, event.target.getAttribute('data-bs-target'));
                });
            });

            restoreGradeTab();
        });
