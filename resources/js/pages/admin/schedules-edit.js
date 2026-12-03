// Admin schedule edit: grade/class/subject cascades, time dropdowns, and
// prefilled schedule state.
//
// Page state is rendered by the Blade view as a JSON blob
// (#schedules-edit-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('schedules-edit-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    const gradeLevelSelect = document.getElementById('grade_level_id');
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_id');
    const startTimeSelect = document.getElementById('start_time');
    const endTimeSelect = document.getElementById('end_time');

    const classes = pageData.classes;
    const subjects = pageData.subjects;
    const schedule = pageData.schedule;

    function populateTimeDropdowns() {
        startTimeSelect.innerHTML = '<option value="">-- Select --</option>';
        endTimeSelect.innerHTML = '<option value="">-- Select --</option>';

        const cursor = new Date();
        cursor.setHours(7, 0, 0, 0);

        const stop = new Date();
        stop.setHours(17, 0, 0, 0);

        while (cursor <= stop) {
            const hours = cursor.getHours();
            const minutes = cursor.getMinutes();
            const amPm = hours >= 12 ? 'PM' : 'AM';
            const displayHours = hours % 12 === 0 ? 12 : hours % 12;
            const displayMinutes = minutes < 10 ? `0${minutes}` : `${minutes}`;
            const label = `${displayHours}:${displayMinutes} ${amPm}`;
            const value = `${hours < 10 ? '0' + hours : hours}:${displayMinutes}`;

            startTimeSelect.add(new Option(label, value));
            endTimeSelect.add(new Option(label, value));

            cursor.setMinutes(minutes + 15);
        }

        const startTime = (schedule.start_time || '').substring(0, 5);
        const endTime = (schedule.end_time || '').substring(0, 5);
        if (startTime) {
            startTimeSelect.value = startTime;
        }
        if (endTime) {
            endTimeSelect.value = endTime;
        }
    }

    function populateByGrade(selectedGradeLevelId) {
        classSelect.innerHTML = '<option value="">-- Select a class --</option>';
        subjectSelect.innerHTML = '<option value="">-- Select a subject --</option>';

        if (!selectedGradeLevelId) {
            classSelect.disabled = true;
            subjectSelect.disabled = true;
            return;
        }

        const gradeLevelId = parseInt(selectedGradeLevelId, 10);

        const filteredClasses = classes.filter(item =>
            item.section && item.section.grade_level_id === gradeLevelId
        );
        filteredClasses.forEach(item => {
            const gradeName = item.section && item.section.grade_level ? item.section.grade_level.name : 'Grade';
            const sectionName = item.section ? item.section.name : `Class ${item.id}`;
            classSelect.add(new Option(`${gradeName} - ${sectionName}`, item.id));
        });

        const filteredSubjects = subjects.filter(item => item.grade_level_id === gradeLevelId);
        filteredSubjects.forEach(item => {
            subjectSelect.add(new Option(item.name, item.id));
        });

        classSelect.disabled = filteredClasses.length === 0;
        subjectSelect.disabled = filteredSubjects.length === 0;

        if (schedule.class_id) {
            classSelect.value = String(schedule.class_id);
        }
        if (schedule.subject_id) {
            subjectSelect.value = String(schedule.subject_id);
        }
    }

    gradeLevelSelect.addEventListener('change', function() {
        populateByGrade(this.value);
    });

    const currentClass = classes.find(item => item.id === Number(schedule.class_id));
    const currentGradeLevelId = currentClass && currentClass.section ? currentClass.section.grade_level_id : null;
    if (currentGradeLevelId) {
        gradeLevelSelect.value = String(currentGradeLevelId);
        populateByGrade(currentGradeLevelId);
    }

    populateTimeDropdowns();
});
