// Admin schedule creation: grade/class/subject cascades, time dropdowns, and
// old-input restoration.
//
// Page state is rendered by the Blade view as a JSON blob
// (#schedules-create-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('schedules-create-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    // ── Time dropdown population (15-min intervals, 7 AM – 5 PM) ──
    function populateTimeDropdowns(startId, endId) {
        const startSel = document.getElementById(startId);
        const endSel = document.getElementById(endId);
        if (!startSel || !endSel) return;
        startSel.innerHTML = '<option value="">-- Select --</option>';
        endSel.innerHTML = '<option value="">-- Select --</option>';
        let cur = new Date();
        cur.setHours(7, 0, 0, 0);
        const stop = new Date();
        stop.setHours(17, 0, 0, 0);
        while (cur <= stop) {
            const h = cur.getHours(),
                m = cur.getMinutes();
            const ampm = h >= 12 ? 'PM' : 'AM';
            const dh = h % 12 === 0 ? 12 : h % 12;
            const dm = m < 10 ? '0' + m : m;
            const label = `${dh}:${dm} ${ampm}`;
            const val = `${h < 10 ? '0'+h : h}:${dm}`;
            startSel.add(new Option(label, val));
            endSel.add(new Option(label, val));
            cur.setMinutes(m + 15);
        }
    }
    populateTimeDropdowns('start_time', 'end_time');

    const gradeLevelSelect = document.getElementById('grade_level_id');
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_id');
    const oldGradeLevel = pageData.oldGradeLevel;
    const oldClass = pageData.oldClass;
    const oldSubject = pageData.oldSubject;

    // Pass the full collections from PHP to JavaScript
    const classes = pageData.classes;
    const subjects = pageData.subjects;

    gradeLevelSelect.addEventListener('change', function() {
        const gradeId = parseInt(this.value, 10);

        // Reset class and subject options when grade level changes.
        classSelect.innerHTML = '<option value="">-- Select a grade level first --</option>';
        subjectSelect.innerHTML = '<option value="">-- Select a grade level first --</option>';

        if (gradeId) {
            // Populate Classes
            classSelect.innerHTML = '<option value="">-- Select a class --</option>';
            const filteredClasses = classes.filter(c => c.section.grade_level_id === gradeId);
            if (filteredClasses.length > 0) {
                filteredClasses.forEach(function(classItem) {
                    const option = new Option(
                        `${classItem.section.grade_level.name} - ${classItem.section.name}`,
                        classItem.id);
                    classSelect.add(option);
                });
            } else {
                classSelect.innerHTML = '<option value="">No classes found for this grade</option>';
            }

            // Populate Subjects
            subjectSelect.innerHTML = '<option value="">-- Select a subject --</option>';
            const filteredSubjects = subjects.filter(s => s.grade_level_id === gradeId);
            if (filteredSubjects.length > 0) {
                filteredSubjects.forEach(function(subject) {
                    const option = new Option(subject.name, subject.id);
                    subjectSelect.add(option);
                });
            } else {
                subjectSelect.innerHTML =
                    '<option value="">No subjects found for this grade</option>';
            }
        }
    });

    if (oldGradeLevel) {
        gradeLevelSelect.value = String(oldGradeLevel);
        gradeLevelSelect.dispatchEvent(new Event('change'));

        if (oldClass) {
            classSelect.value = String(oldClass);
        }

        if (oldSubject) {
            subjectSelect.value = String(oldSubject);
        }
    }
});
