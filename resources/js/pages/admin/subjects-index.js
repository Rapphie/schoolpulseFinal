// Admin subjects index: section/subject matrix editing and filters.
//
// Page state is rendered by the Blade view as a JSON blob
// (#subjects-index-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('subjects-index-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    const gradeMatrixTabStorageKey = 'admin-subjects-active-grade-tab';
    const subjectUpdateUrlTemplate = pageData.subjectUpdateUrlTemplate;

    const restoreTab = function(containerSelector, storageKey) {
        const savedTarget = sessionStorage.getItem(storageKey);
        if (!savedTarget) {
            return;
        }

        const savedTabTrigger = document.querySelector(
            `${containerSelector} [data-bs-toggle="tab"][data-bs-target="${savedTarget}"]`
        );

        if (savedTabTrigger) {
            bootstrap.Tab.getOrCreateInstance(savedTabTrigger).show();
        }
    };

    document.querySelectorAll('#gradeLevelMatrixTabs [data-bs-toggle="tab"]').forEach(function(tabTrigger) {
        tabTrigger.addEventListener('shown.bs.tab', function(event) {
            sessionStorage.setItem(gradeMatrixTabStorageKey, event.target.getAttribute('data-bs-target'));
        });
    });

    restoreTab('#gradeLevelMatrixTabs', gradeMatrixTabStorageKey);

    $('#searchMatrix').on('keyup', function() {
        const query = this.value.toLowerCase().trim();

        $('.matrix-grade-table tbody tr').each(function() {
            const $row = $(this);
            const isEmptyStateRow = $row.find('td').length === 1;

            if (isEmptyStateRow) {
                $row.show();
                return;
            }

            const rowText = $row.text().toLowerCase();
            $row.toggle(rowText.includes(query));
        });
    });

    $('.toggle-status-btn').on('click', function() {
        const id = $(this).data('id');
        const currentStatus = $(this).data('status');
        const newStatus = !currentStatus;

        fetch(`/admin/subject-assignments/${id}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({
                is_active: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.message) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the status.');
        });
    });

    $('.edit-catalog-btn').on('click', function() {
        const subjectId = $(this).data('id');
        const formAction = subjectUpdateUrlTemplate.replace('__SUBJECT_ID__', subjectId);

        $('#editSubjectForm').attr('action', formAction);
        $('#edit_subject_id').val(subjectId);
        $('#edit_name').val($(this).data('name') || '');
        $('#edit_code').val($(this).data('code') || '');
        $('#edit_description').val($(this).data('description') || '');
    });

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('openModal') === 'true') {
        const assignSubjectModal = new bootstrap.Modal(document.getElementById('assignSubjectModal'));
        assignSubjectModal.show();

        const url = new URL(window.location);
        url.searchParams.delete('openModal');
        window.history.pushState({}, '', url);
    }

    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    $('.modal').on('shown.bs.modal', function() {
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    });

});
