const pageData = JSON.parse(document.getElementById('attendance-pattern-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    const gradeLevelFilter = document.getElementById('grade_level_id');
    const sectionFilter = document.getElementById('section_id');
    const subjectFilter = document.getElementById('subject_id');
    const monthFilter = document.getElementById('month');
    const exportBtn = document.getElementById('exportBtn');

    function updateExportLink() {
        const baseUrl = pageData.exportUrl;
        const params = new URLSearchParams();

        if (sectionFilter.value) {
            params.append('section_id', sectionFilter.value);
        }
        if (monthFilter.value) {
            params.append('month', monthFilter.value);
        }

        const hasRequired = sectionFilter.value && monthFilter.value;
        const url = `${baseUrl}?${params.toString()}`;

        if (hasRequired) {
            exportBtn.href = url;
            exportBtn.classList.remove('disabled');
            exportBtn.style.pointerEvents = 'auto';
            exportBtn.title = 'Export SF2 for ' + (sectionFilter.options[sectionFilter.selectedIndex]?.text || 'Section');
        } else {
            exportBtn.href = '#';
            exportBtn.classList.add('disabled');
            exportBtn.style.pointerEvents = 'none';
            exportBtn.title = 'Select Section and Month to export SF2';
        }
    }

    updateExportLink();

    gradeLevelFilter.addEventListener('change', updateExportLink);
    sectionFilter.addEventListener('change', updateExportLink);
    subjectFilter.addEventListener('change', updateExportLink);
    monthFilter.addEventListener('change', updateExportLink);
    monthFilter.addEventListener('input', updateExportLink);
});
