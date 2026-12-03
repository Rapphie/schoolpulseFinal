document.addEventListener('DOMContentLoaded', function() {
    let table = $('#classTable').DataTable({
        responsive: true,
    });

    // Handle subject modal
    const subjectModal = document.getElementById('subjectModal');
    const modalClassName = document.getElementById('modalClassName');
    const subjectsList = document.getElementById('subjectsList');

    // Add click event listeners to all subject modal buttons
    document.querySelectorAll('.subject-modal-btn').forEach(button => {
        button.addEventListener('click', function() {
            const classId = this.dataset.classId;
            const className = this.dataset.className;

            // Set the class name in modal
            modalClassName.textContent = className;

            // Fetch subjects for this class
            fetchSubjectsForClass(classId);
        });
    });

    function fetchSubjectsForClass(classId) {
        // Clear existing subjects
        subjectsList.innerHTML =
            '<div class="text-center"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        // Fetch subjects from the server
        fetch(`/teacher/classes/${classId}/subjects`)
            .then(response => response.json())
            .then(data => {
                subjectsList.innerHTML = '';

                if (data.subjects && data.subjects.length > 0) {
                    data.subjects.forEach(subject => {
                        const subjectButton = document.createElement('a');
                        subjectButton.href =
                            `/teacher/classes/assessments/${classId}?subject_id=${subject.id}`;
                        subjectButton.className = 'btn btn-outline-primary text-start';
                        const timeRange = (subject.start_time && subject.end_time) ?
                            `${subject.start_time}-${subject.end_time}` : '';
                        const roomInfo = subject.room ? `Room ${subject.room}` : '';
                        subjectButton.innerHTML =
                            `<i data-feather="book-open" class="me-2"></i>${subject.name}<br><small class="text-muted">${subject.days || ''} ${timeRange} ${roomInfo}</small>`;
                        subjectsList.appendChild(subjectButton);
                    });

                    // Re-initialize feather icons for new buttons
                    feather.replace();
                } else {
                    subjectsList.innerHTML =
                        '<div class="alert alert-info">No subjects found for this class.</div>';
                }
            })
            .catch(error => {
                subjectsList.innerHTML =
                    '<div class="alert alert-danger">Error loading subjects. Please try again.</div>';
            });
    }
});
