const pageData = JSON.parse(document.getElementById('enrollees-detail-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const schoolYearSelect = document.getElementById('schoolYearSelect');
    const gradeFilter = document.getElementById('gradeFilter');
    const currentType = pageData.type;

    function updateFilters() {
        const params = new URLSearchParams();
        if (schoolYearSelect.value) {
            params.append('school_year_id', schoolYearSelect.value);
        }
        if (gradeFilter.value) {
            params.append('grade', gradeFilter.value);
        }

        const baseUrl = pageData.baseUrl.replace('__TYPE__', currentType);
        window.location.href = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
    }

    schoolYearSelect.addEventListener('change', updateFilters);
    gradeFilter.addEventListener('change', updateFilters);
});
