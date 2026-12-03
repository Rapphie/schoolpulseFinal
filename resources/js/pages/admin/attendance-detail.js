const pageData = JSON.parse(document.getElementById('attendance-detail-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const schoolYearSelect = document.getElementById('schoolYearSelect');
    const gradeFilter = document.getElementById('gradeFilter');
    const exportBtn = document.getElementById('exportBtn');
    const currentType = pageData.type;

    function updateFilters() {
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeFilter.value) {
            params.append('grade_level_id', gradeFilter.value);
        }

        const baseUrl = pageData.baseUrl.replace('__TYPE__', currentType);
        window.location.href = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
    }

    function updateExportLink() {
        if (!exportBtn) return;
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeFilter.value) {
            params.append('grade_level_id', gradeFilter.value);
        }
        if (currentType !== 'records') {
            params.append('status', currentType);
        }

        const exportBaseUrl = pageData.exportBaseUrl;
        exportBtn.href = params.toString() ? `${exportBaseUrl}?${params.toString()}` : exportBaseUrl;
    }

    schoolYearSelect.addEventListener('change', updateFilters);
    gradeFilter.addEventListener('change', updateFilters);

    // Initial update
    updateExportLink();
});
