// Teacher absenteeism analytics page: tables, charts, filters, and the
// intervention (flag/mend/reopen) actions.
//
// Page state is rendered by the Blade view as a JSON blob
// (#absenteeism-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('absenteeism-page-data')?.textContent || '{}');

document.addEventListener("DOMContentLoaded", function() {
    // A cache-miss request queues the analytics payload and renders a
    // "preparing" state; refresh until the background job has produced it
    // (bounded so a failed job cannot reload forever).
    if (pageData.analyticsPending) {
        const refreshKey = 'absenteeism-analytics-refresh';
        const attempts = parseInt(window.sessionStorage.getItem(refreshKey) || '0', 10);

        if (attempts < 30) {
            window.sessionStorage.setItem(refreshKey, String(attempts + 1));
            window.setTimeout(function() {
                window.location.reload();
            }, 5000);
        }
    } else {
        window.sessionStorage.removeItem('absenteeism-analytics-refresh');
    }

    // DataTables configuration
    const dataTableOptions = {
        paging: true,
        pageLength: 10,
        lengthMenu: [
            [10, 25, 50, -1],
            [10, 25, 50, "All"]
        ],
        ordering: true,
        info: true,
        autoWidth: false,
        language: {
            emptyTable: "No student data available",
            info: "Showing _START_ to _END_ of _TOTAL_ students",
            infoEmpty: "No students to show",
            infoFiltered: "(filtered from _MAX_ total students)",
            lengthMenu: "Show _MENU_ students",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        }
    };

    // Initialize DataTables for each table
    let table1, table2, table3, table4, recognitionTable, interventionTable, decliningTrendTable;

    // Table 1: Current Month Risk - sort by risk (column 1) descending
    if (document.getElementById('riskTable1')) {
        table1 = $('#riskTable1').DataTable({
            ...dataTableOptions,
            order: [
                [1, 'desc']
            ],
            columnDefs: [{
                    orderable: true,
                    targets: [0, 1]
                },
                {
                    orderable: false,
                    targets: [2]
                },
                {
                    type: 'num',
                    targets: [1],
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            const match = $(data).text().match(/(\d+)/);
                            return match ? parseInt(match[1]) : 0;
                        }
                        return data;
                    }
                }
            ]
        });
    }

    // Table 3: Next Month Forecast - sort by predicted risk descending
    if (document.getElementById('riskTable3')) {
        table3 = $('#riskTable3').DataTable({
            ...dataTableOptions,
            order: [
                [1, 'desc']
            ],
            columnDefs: [{
                    orderable: true,
                    targets: [0, 1]
                },
                {
                    orderable: false,
                    targets: [2]
                },
                {
                    type: 'num',
                    targets: [1],
                    render: function(data, type) {
                        if (type === 'sort' || type === 'type') {
                            const match = $(data).text().match(/(\d+)/);
                            return match ? parseInt(match[1]) : 0;
                        }
                        return data;
                    }
                }
            ]
        });
    }

    if (document.getElementById('recognitionTopTable')) {
        const recognitionHasHonorsColumn = document.getElementById('recognitionTopTable').dataset
            .honorsEnabled === '1';
        recognitionTable = $('#recognitionTopTable').DataTable({
            ...dataTableOptions,
            order: [
                [2, 'desc']
            ],
            columnDefs: recognitionHasHonorsColumn ? [{
                    orderable: true,
                    targets: [0, 1, 2]
                },
                {
                    orderable: false,
                    targets: [3, 4]
                }
            ] : [{
                    orderable: true,
                    targets: [0, 1, 2]
                },
                {
                    orderable: false,
                    targets: [3]
                }
            ]
        });
    }

    const honorsCollapse = document.getElementById('honorsRecognitionCollapse');
    if (honorsCollapse) {
        honorsCollapse.addEventListener('shown.bs.collapse', function() {
            if (recognitionTable) {
                recognitionTable.columns.adjust().draw(false);
            }
        });
    }

    if (document.getElementById('interventionTable')) {
        interventionTable = $('#interventionTable').DataTable({
            ...dataTableOptions,
            order: [
                [1, 'asc']
            ],
            columnDefs: [{
                    orderable: true,
                    targets: [0, 1, 2]
                },
                {
                    orderable: false,
                    targets: [3, 4]
                }
            ]
        });
    }

    if (document.getElementById('decliningTrendTable')) {
        decliningTrendTable = $('#decliningTrendTable').DataTable({
            ...dataTableOptions,
            order: [
                [4, 'desc']
            ],
            columnDefs: [{
                    orderable: true,
                    targets: [0, 1, 2, 3, 4, 5]
                },
                {
                    type: 'num',
                    targets: [2, 3, 4],
                    render: function(data, type) {
                        if (type === 'sort' || type === 'type') {
                            const match = String(data).match(/([\d.]+)/);
                            return match ? parseFloat(match[1]) : 0;
                        }
                        return data;
                    }
                }
            ]
        });
    }

    // Mended Students Table
    if (document.getElementById('mendedTable')) {
        table4 = $('#mendedTable').DataTable({
            ...dataTableOptions,
            order: [
                [4, 'desc']
            ],
            columnDefs: [{
                    orderable: true,
                    targets: [0, 1, 3, 4]
                },
                {
                    orderable: false,
                    targets: [2, 5]
                }
            ]
        });
    }

    // Risk level filter functionality
    function updateRiskCounts(tableId, prefix) {
        const table = tableId === 'riskTable1' ? table1 : table3;
        if (!table) return;

        let counts = {
            all: 0,
            high: 0,
            medium: 0,
            low: 0
        };

        // Count all rows (not just visible ones)
        table.rows().every(function() {
            const row = this.node();
            const riskLevel = $(row).data('risk-level');
            counts.all++;
            if (riskLevel === 'high') counts.high++;
            else if (riskLevel === 'medium') counts.medium++;
            else if (riskLevel === 'low') counts.low++;
        });

        // Update badge counts
        $(`#${prefix}-count-all`).text(counts.all);
        $(`#${prefix}-count-high`).text(counts.high);
        $(`#${prefix}-count-medium`).text(counts.medium);
        $(`#${prefix}-count-low`).text(counts.low);
    }

    function applyRiskFilter(tableId, riskLevel) {
        const table = tableId === 'riskTable1' ? table1 : table3;
        if (!table) return;

        // Clear any existing custom filter
        $.fn.dataTable.ext.search.pop();

        if (riskLevel !== 'all') {
            // Add custom filter
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== tableId) return true;
                const row = table.row(dataIndex).node();
                return $(row).data('risk-level') === riskLevel;
            });
        }

        table.draw();

        // Remove the filter after drawing (so it doesn't affect other tables)
        if (riskLevel !== 'all') {
            $.fn.dataTable.ext.search.pop();
        }
    }

    // Initialize risk filter tabs
    function initRiskFilterTabs() {
        // Table 1 filter buttons
        $('#table1RiskFilter .nav-link').on('click', function() {
            const riskFilter = $(this).data('risk-filter');
            $('#table1RiskFilter .nav-link').removeClass('active');
            $(this).addClass('active');
            applyRiskFilter('riskTable1', riskFilter);
        });

        // Table 3 filter buttons
        $('#table3RiskFilter .nav-link').on('click', function() {
            const riskFilter = $(this).data('risk-filter');
            $('#table3RiskFilter .nav-link').removeClass('active');
            $(this).addClass('active');
            applyRiskFilter('riskTable3', riskFilter);
        });

        // Update counts after tables are initialized
        setTimeout(() => {
            updateRiskCounts('riskTable1', 'table1');
            updateRiskCounts('riskTable3', 'table3');
        }, 100);
    }

    // Initialize risk filter tabs after DataTables
    initRiskFilterTabs();

    // Adjust columns for mended table when Done tab is shown
    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
        if (e.target.id === 'mended-tab' && table4) {
            table4.columns.adjust().draw(false);
        }
    });

    // Table 2: Student Insights - sort by engagement score descending
    if (document.getElementById('insightsTable')) {
        const insightsHasHonorsColumn = document.getElementById('insightsTable').dataset
            .honorsEnabled === '1';
        table2 = $('#insightsTable').DataTable({
            ...dataTableOptions,
            order: [
                [1, 'desc']
            ], // Sort by Engagement Score descending
            columnDefs: insightsHasHonorsColumn ? [{
                    orderable: true,
                    targets: [0, 1]
                },
                {
                    orderable: false,
                    targets: [3, 4]
                },
                {
                    type: 'num',
                    targets: [1],
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            const match = $(data).find('.engagement-circle').text().match(
                                /(\d+)/);
                            return match ? parseInt(match[1]) : 0;
                        }
                        return data;
                    }
                }
            ] : [{
                    orderable: true,
                    targets: [0, 1]
                },
                {
                    orderable: false,
                    targets: [2, 3]
                },
                {
                    type: 'num',
                    targets: [1],
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            const match = $(data).find('.engagement-circle').text().match(
                                /(\d+)/);
                            return match ? parseInt(match[1]) : 0;
                        }
                        return data;
                    }
                }
            ]
        });
    }

    // Grade/Class selector and search filter
    const gradeSelector = document.getElementById('gradeSelector');
    const classSelector = document.getElementById('classSelector');
    const searchInput = document.getElementById('classSearch');
    const clearSearchButton = document.getElementById('clearSearchBtn');
    const resetFiltersButton = document.getElementById('resetFiltersBtn');
    const classesEndpoint = pageData.classesEndpoint;

    function populateClassOptions(options, selectedId = null) {
        if (!classSelector) return;
        const safeOptions = Array.isArray(options) ? options : [];
        classSelector.innerHTML = '';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = safeOptions.length ? 'All Classes in Grade' :
            'Select grade level first';
        classSelector.appendChild(defaultOption);

        safeOptions.forEach(opt => {
            const optionEl = document.createElement('option');
            optionEl.value = String(opt.id);
            optionEl.textContent = opt.label;
            classSelector.appendChild(optionEl);
        });

        if (selectedId) {
            classSelector.value = String(selectedId);
        }
        classSelector.disabled = safeOptions.length === 0;
    }

    function navigateWithFilters(gradeId, classId) {
        const url = new URL(window.location.href);
        if (gradeId) {
            url.searchParams.set('grade_level_id', gradeId);
        } else {
            url.searchParams.delete('grade_level_id');
        }
        if (classId) {
            url.searchParams.set('class_id', classId);
        } else {
            url.searchParams.delete('class_id');
        }
        window.location.href = url.toString();
    }

    // Custom search that works with DataTables
    function applySearchFilter() {
        const term = (searchInput ? searchInput.value : '').toLowerCase().trim();

        // Apply search to all DataTables
        if (table1) table1.search(term).draw();
        if (table2) table2.search(term).draw();
        if (table3) table3.search(term).draw();
        if (table4) table4.search(term).draw();
        if (recognitionTable) recognitionTable.search(term).draw();
        if (interventionTable) interventionTable.search(term).draw();
        if (decliningTrendTable) decliningTrendTable.search(term).draw();
    }

    function clearSearchTerm() {
        if (!searchInput) {
            return;
        }

        searchInput.value = '';
        applySearchFilter();
    }

    function loadClassesForGrade(gradeId) {
        if (!classSelector) return;

        if (!gradeId) {
            populateClassOptions([]);
            return;
        }

        classSelector.disabled = true;
        classSelector.innerHTML = '<option value="">Loading...</option>';

        const url = `${classesEndpoint}?grade_level_id=${encodeURIComponent(gradeId)}`;

        fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                const options = data.classes || [];
                populateClassOptions(options);
                // Always enable if we got a valid response, even if empty
                // (user should be able to select "All Classes in Grade")
                if (options.length > 0) {
                    classSelector.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error fetching classes:', error);
                populateClassOptions([]);
            });
    }

    if (gradeSelector) {
        gradeSelector.addEventListener('change', () => {
            const gradeId = gradeSelector.value;
            // Load sections for this grade (don't navigate yet - let user pick a section)
            loadClassesForGrade(gradeId);

            // Update URL without navigating (for bookmarking purposes)
            const url = new URL(window.location.href);
            if (gradeId) {
                url.searchParams.set('grade_level_id', gradeId);
            } else {
                url.searchParams.delete('grade_level_id');
            }
            url.searchParams.delete('class_id');
            window.history.replaceState({}, '', url.toString());
        });
    }

    if (classSelector) {
        classSelector.addEventListener('change', () => {
            const gradeId = gradeSelector ? gradeSelector.value : '';
            const classId = classSelector.value;
            // Navigate to reload data with the selected class filter
            navigateWithFilters(gradeId, classId);
        });
    }

    if (searchInput) {
        // Use debounce for better performance
        let searchTimeout;
        searchInput.addEventListener('keyup', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(applySearchFilter, 300);
        });
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(applySearchFilter, 300);
        });
        searchInput.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                clearSearchTerm();
            }
        });
    }

    if (clearSearchButton) {
        clearSearchButton.addEventListener('click', () => {
            clearSearchTerm();
            if (searchInput) {
                searchInput.focus();
            }
        });
    }

    if (resetFiltersButton) {
        resetFiltersButton.addEventListener('click', () => {
            clearSearchTerm();
            const url = new URL(window.location.href);
            url.searchParams.delete('grade_level_id');
            url.searchParams.delete('class_id');
            window.location.href = url.toString();
        });
    }

    // Server already rendered the correct options - no need to repopulate on load

    // Intervention Flag/Mend/Reopen button handlers
    let pendingInterventionId = null;

    function showToast(message, type) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const colors = { success: '#198754', danger: '#dc3545', warning: '#ffc107' };
        const bg = colors[type] || '#6c757d';
        const html = `<div class="toast align-items-center text-white border-0 show" role="alert"
            style="background-color: ${bg};" data-bs-delay="3000">
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>`;
        container.insertAdjacentHTML('beforeend', html);
        setTimeout(() => { if (container.lastElementChild) container.lastElementChild.remove(); }, 3500);
    }

    // Flag button: open modal with student info
    document.addEventListener('click', function(e) {
        const flagBtn = e.target.closest('.flag-student-btn');
        if (flagBtn) {
            e.preventDefault();
            document.getElementById('flagStudentName').textContent = flagBtn.dataset.studentName || '';
            document.getElementById('flagRiskLabel').textContent = flagBtn.dataset.riskLabel || '';
            document.getElementById('flagForecastPct').textContent =
                '(' + parseFloat(flagBtn.dataset.forecastPct || 0).toFixed(1) + '% forecast)';
            document.getElementById('flagRemarks').value = '';
            document.getElementById('submitFlagBtn').dataset.studentId = flagBtn.dataset.studentId;
            document.getElementById('submitFlagBtn').dataset.riskLabel = flagBtn.dataset.riskLabel;
            document.getElementById('submitFlagBtn').dataset.forecastPct = flagBtn.dataset.forecastPct;
            const modal = new bootstrap.Modal(document.getElementById('flagInterventionModal'));
            modal.show();
        }
    });

    document.getElementById('submitFlagBtn')?.addEventListener('click', function() {
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
        const studentId = parseInt(btn.dataset.studentId);
        const riskLabel = btn.dataset.riskLabel;
        const forecastPct = parseFloat(btn.dataset.forecastPct || 0);
        const remarks = document.getElementById('flagRemarks').value;

        fetch(pageData.flagUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                student_id: studentId,
                risk_label: riskLabel,
                forecast_pct: forecastPct,
                remarks: remarks || null
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('flagInterventionModal'))?.hide();
                showToast(data.message, 'success');
                window.location.reload();
            } else {
                showToast(data.message || 'Failed to flag student.', 'danger');
            }
        })
        .catch(() => showToast('Network error. Please try again.', 'danger'))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-flag me-1"></i>Flag for Intervention';
        });
    });

    // Mend button: open modal with intervention id
    document.addEventListener('click', function(e) {
        const mendBtn = e.target.closest('.mend-btn');
        if (mendBtn) {
            e.preventDefault();
            pendingInterventionId = parseInt(mendBtn.dataset.interventionId);
            document.getElementById('mendRemarks').value = '';
            const modal = new bootstrap.Modal(document.getElementById('mendInterventionModal'));
            modal.show();
        }
    });

    document.getElementById('submitMendBtn')?.addEventListener('click', function() {
        const btn = this;
        if (!pendingInterventionId) return;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
        const remarks = document.getElementById('mendRemarks').value;

        fetch(pageData.mendUrl.replace(':id', pendingInterventionId), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ remarks: remarks || null })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('mendInterventionModal'))?.hide();
                showToast(data.message, 'success');
                window.location.reload();
            } else {
                showToast(data.message || 'Failed to mark as mended.', 'danger');
            }
        })
        .catch(() => showToast('Network error. Please try again.', 'danger'))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Mark as Mended';
        });
    });

    // Reopen button: confirm + AJAX
    document.addEventListener('click', function(e) {
        const reopenBtn = e.target.closest('.reopen-btn');
        if (reopenBtn) {
            e.preventDefault();
            if (!confirm('Reopen this intervention? The student will be moved back to pending status.')) return;
            const interventionId = parseInt(reopenBtn.dataset.interventionId);

            fetch(pageData.reopenUrl.replace(':id', interventionId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    window.location.reload();
                } else {
                    showToast(data.message || 'Failed to reopen.', 'danger');
                }
            })
            .catch(() => showToast('Network error. Please try again.', 'danger'));
        }
    });
});
