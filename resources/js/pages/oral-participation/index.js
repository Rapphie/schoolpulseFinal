const pageData = JSON.parse(document.getElementById('oral-participation-page-data')?.textContent || '{}');

$(document).ready(function() {
    // Store last max scores for each quarter
    const lastMaxScores = pageData.lastMaxScores;
    const activeQuarterNumber = pageData.activeQuarterNumber;

    // Subject filter functionality
    $('#subjectFilter').change(function() {
        const classId = pageData.classId;
        const subjectId = $(this).val();
        window.location.href = `/teacher/oral-participation/${classId}?subject_id=${subjectId}`;
    });

    // Recitation Mode Logic (Table based)

    function syncRecitationModal(quarter) {
        const resolvedQuarter = activeQuarterNumber || quarter;
        $('#recitationQuarter').val(resolvedQuarter);
        // Use the last max score for this quarter, default to 10
        const defaultMax = lastMaxScores[resolvedQuarter] || 10;
        $('#recitationMaxScore').val(defaultMax);
        // Reset all student inputs to 0
        $('.recitation-score-input').val(0);
    }

    // Update max score when quarter is changed in the modal
    $('#recitationQuarter').change(function() {
        const quarter = $(this).val();
        const defaultMax = lastMaxScores[quarter] || 10;
        $('#recitationMaxScore').val(defaultMax);
    });

    $('#recitationModeModal').on('show.bs.modal', function() {
        // Find active tab from oral participation page tabs
        let activeTabLink = $('#quarterTabs .nav-link.active');
        let activeTabId = activeTabLink.attr('id');
        let activeQuarter = 1;
        if (activeTabId) {
            const match = activeTabId.match(/quarter(\d+)/);
            if (match && match[1]) {
                activeQuarter = parseInt(match[1]);
            }
        }
        syncRecitationModal(activeQuarterNumber || activeQuarter);

        // Adjust columns
        setTimeout(() => {
            if (typeof recitationTable !== 'undefined') {
                recitationTable.columns.adjust().draw();
            }
        }, 200);
    });

    // Max Score Change
    $('#recitationMaxScore').on('input change', function() {
        const newMax = parseFloat($(this).val()) || 10;

        // Update the sticky default for this session
        const quarter = $('#recitationQuarter').val();
        if (quarter) {
            lastMaxScores[quarter] = newMax;
        }

        // Validate existing scores
        $('.recitation-score-input').each(function() {
            let val = parseFloat($(this).val()) || 0;
            if (val > newMax) $(this).val(newMax);
        });
    });

    // Plus Button
    $(document).on('click', '.plus-btn', function() {
        const $input = $(this).siblings('.recitation-score-input');
        const maxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        let currentScore = parseFloat($input.val()) || 0;

        if (currentScore < maxScore) {
            $input.val(currentScore + 1).trigger('change');
        }
    });

    // Minus Button
    $(document).on('click', '.minus-btn', function() {
        const $input = $(this).siblings('.recitation-score-input');
        let currentScore = parseFloat($input.val()) || 0;

        if (currentScore > 0) {
            $input.val(currentScore - 1).trigger('change');
        }
    });

    // Direct Input Validation
    $(document).on('input change', '.recitation-score-input', function() {
        const maxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        let val = $(this).val();
        if (val === '') return;

        val = parseFloat(val);
        if (isNaN(val)) val = 0;
        if (val > maxScore) val = maxScore;
        if (val < 0) val = 0;

        $(this).val(val);
    });

    // Reset All
    $('#resetRecitation').click(function() {
        $('.recitation-score-input').val(0);
    });

    // Fill Perfect
    $('#fillPerfectRecitation').click(function() {
        const maxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        $('.recitation-score-input').val(maxScore);
    });

    // Apply & Save
    $('#applyRecitationScores').click(function() {
        const quarter = activeQuarterNumber || $('#recitationQuarter').val();
        const sessionMaxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        const subjectId = pageData.selectedSubjectId;

        if (!quarter) {
            alert('No active quarter available. Please contact the administrator.');
            return;
        }

        const scoresData = [];
        $('.recitation-score-input').each(function() {
            const studentId = $(this).data('student-id');
            const score = parseFloat($(this).val()) || 0;
            scoresData.push({
                student_id: studentId,
                score: score
            });
        });

        const $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');

        $.ajax({
            url: pageData.appendScoresUrl,
            method: 'POST',
            data: {
                subject_id: subjectId,
                quarter: quarter,
                session_max_score: sessionMaxScore,
                scores: scoresData
            },
            success: function(response) {
                alert(`Success! Participation recorded.`);
                location.reload();
            },
            error: function(xhr) {
                let msg = 'Error saving scores: ' + (xhr.responseJSON?.message ||
                    'Unknown error');
                if (xhr.responseJSON?.errors) {
                    msg += '\n' + Object.values(xhr.responseJSON.errors).map(e => e
                        .join('\n')).join('\n');
                }
                alert(msg);
                $btn.prop('disabled', false).html(
                    '<i class="fas fa-check-circle me-2"></i> Apply & Save');
            }
        });
    });

    // Initialize Recitation DataTable
    let recitationTable = $('#recitationTable').DataTable({
        paging: false,
        info: false,
        scrollY: '50vh',
        scrollCollapse: true,
        searching: true,
        ordering: false,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search student..."
        }
    });

    // View Session Scores Logic
    $(document).on('click', '.view-session-btn', function() {
        const sessionId = $(this).data('session-id');
        const sessionDate = $(this).data('session-date');
        const sessionMax = $(this).data('session-max');
        const classId = pageData.classId;

        $('#viewSessionDate').text(sessionDate);
        $('#viewSessionMax').text(sessionMax);

        // Set data attributes for the edit button within view modal
        $('#editFromViewBtn').data('session-id', sessionId);

        // Show modal
        $('#viewSessionModal').modal('show');

        // Reset table
        $('#viewSessionScoresBody').html(
            '<tr><td colspan="3" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div> Loading scores...</td></tr>'
        );

        // Fetch scores via AJAX
        $.ajax({
            url: `/teacher/oral-participation/${classId}/${sessionId}/scores-json`,
            method: 'GET',
            success: function(response) {
                let html = '';
                if (!response.scores || response.scores.length === 0) {
                    html =
                        '<tr><td colspan="3" class="text-center py-3 text-muted">No student scores found for this session.</td></tr>';
                } else {
                    // Group by gender in frontend
                    const grouped = {
                        'male': [],
                        'female': []
                    };
                    response.scores.forEach(s => {
                        const g = s.gender.toLowerCase();
                        if (grouped[g]) grouped[g].push(s);
                        else {
                            if (!grouped['other']) grouped['other'] = [];
                            grouped['other'].push(s);
                        }
                    });

                    ['male', 'female', 'other'].forEach(gender => {
                        if (grouped[gender] && grouped[gender].length > 0) {
                            html +=
                                `<tr class="table-light"><td class="fw-bold text-primary small">${gender.toUpperCase()}</td><td></td><td></td></tr>`;
                            grouped[gender].forEach(function(score) {
                                let pctClass = '';
                                if (score.percentage >= 75) pctClass =
                                    'text-success fw-bold';
                                else if (score.percentage >= 50)
                                    pctClass =
                                    'text-warning fw-bold';
                                else pctClass = 'text-danger fw-bold';

                                html += `
                                    <tr>
                                        <td class="align-middle text-start ps-4">${score.student_name}</td>
                                        <td class="text-center align-middle fw-bold">${score.score}</td>
                                        <td class="text-center align-middle ${pctClass}">${score.percentage.toFixed(1)}%</td>
                                    </tr>
                                `;
                            });
                        }
                    });
                }
                $('#viewSessionScoresBody').html(html);
            },
            error: function() {
                $('#viewSessionScoresBody').html(
                    '<tr><td colspan="3" class="text-center py-3 text-danger">Failed to load scores.</td></tr>'
                );
            }
        });
    });

    // Edit Session Modal Logic
    function openEditModal(sessionId) {
        const classId = pageData.classId;

        $('#viewSessionModal').modal('hide');
        $('#editSessionModal').modal('show');

        $('#editSessionLoading').show();
        $('#editSessionContent').hide();
        $('#editSessionScoresBody').empty();

        $.ajax({
            url: `/teacher/oral-participation/${classId}/${sessionId}/scores-json`,
            method: 'GET',
            success: function(response) {
                $('#editAssessmentId').val(response.assessment.id);
                $('#editSessionMaxScore').val(response.assessment.max_score);

                let html = '';
                const grouped = {
                    'male': [],
                    'female': []
                };
                response.scores.forEach(s => {
                    const g = s.gender.toLowerCase();
                    if (grouped[g]) grouped[g].push(s);
                    else {
                        if (!grouped['other']) grouped['other'] = [];
                        grouped['other'].push(s);
                    }
                });

                ['male', 'female', 'other'].forEach(gender => {
                    if (grouped[gender] && grouped[gender].length > 0) {
                        html +=
                            `<tr class="table-light"><td class="fw-bold text-primary">${gender.toUpperCase()}</td><td></td></tr>`;
                        grouped[gender].forEach(s => {
                            html += `
                                <tr class="edit-score-row" data-student-id="${s.student_id}">
                                    <td class="align-middle fw-bold ps-4">${s.student_name}</td>
                                    <td class="align-middle text-center">
                                        <div class="input-group justify-content-center" style="max-width: 160px; margin: 0 auto;">
                                            <button class="btn btn-outline-danger edit-minus-btn" type="button"><i class="fas fa-minus"></i></button>
                                            <input type="number" class="form-control text-center edit-score-input fw-bold"
                                                data-student-id="${s.student_id}" value="${s.score}" min="0" max="${response.assessment.max_score}">
                                            <button class="btn btn-outline-success edit-plus-btn" type="button"><i class="fas fa-plus"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                });

                $('#editSessionScoresBody').html(html);
                $('#editSessionLoading').hide();
                $('#editSessionContent').show();
            }
        });
    }

    $(document).on('click', '.edit-session-btn', function() {
        openEditModal($(this).data('session-id'));
    });

    $('#editFromViewBtn').click(function() {
        openEditModal($(this).data('session-id'));
    });

    // Edit Modal Plus/Minus
    $(document).on('click', '.edit-plus-btn', function() {
        const $input = $(this).siblings('.edit-score-input');
        const max = parseFloat($('#editSessionMaxScore').val());
        let val = parseFloat($input.val()) || 0;
        if (val < max) $input.val(val + 1).trigger('change');
    });

    $(document).on('click', '.edit-minus-btn', function() {
        const $input = $(this).siblings('.edit-score-input');
        let val = parseFloat($input.val()) || 0;
        if (val > 0) $input.val(val - 1).trigger('change');
    });

    $(document).on('input change', '.edit-score-input', function() {
        const max = parseFloat($('#editSessionMaxScore').val());
        let val = parseFloat($(this).val());
        if (isNaN(val)) val = 0;
        if (val > max) val = max;
        if (val < 0) val = 0;
        $(this).val(val);
    });

    $('#fillPerfectEdit').click(function() {
        const max = $('#editSessionMaxScore').val();
        $('.edit-score-input').val(max);
    });

    $('#saveEditScores').click(function() {
        const assessmentId = $('#editAssessmentId').val();
        const scores = [];
        $('.edit-score-input').each(function() {
            scores.push({
                student_id: $(this).data('student-id'),
                assessment_id: assessmentId,
                score: $(this).val()
            });
        });

        const $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: pageData.saveScoresUrl,
            method: 'POST',
            data: {
                scores: scores
            },
            success: function() {
                alert('Scores updated successfully!');
                location.reload();
            },
            error: function(xhr) {
                alert('Error saving scores: ' + (xhr.responseJSON?.message ||
                    'Unknown error'));
                $btn.prop('disabled', false).html(
                    '<i class="fas fa-save me-2"></i> Save Changes');
            }
        });
    });
});
