// Grade management page behaviour (grade grid, autosave, recitation modal).
//
// Page state is rendered by the Blade view as a JSON blob
// (#assessments-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('assessments-page-data')?.textContent || '{}');

$(document).ready(function() {
    const highlightStudentId = pageData.highlightStudentId;
    const classId = pageData.classId;
    const selectedSubjectId = pageData.selectedSubjectId;
    const saveGradesEndpoint = pageData.saveGradesEndpoint;
    const autoSaveDelayMs = 30000;
    const quarterLocks = pageData.quarterLocks;
    const quarterNumbers = [1, 2, 3, 4];
    const areAllQuartersLocked = quarterNumbers.every((quarter) => Boolean(quarterLocks?.[quarter]
        ?.is_locked));
    const dirtyGrades = new Map();
    const invalidCells = new Map();
    let autoSaveTimeout = null;
    let isSaving = false;
    let pendingManualSave = false;
    const typeWeights = pageData.typeWeights;
    const $gradeManagementCard = $('#gradeManagementCard');
    const gradeManagementCard = $gradeManagementCard.get(0);
    const $toggleFullscreenButton = $('#toggleFullscreen');
    const $saveButton = $('#saveAllGrades');
    const $saveStateBadge = $('#gradeSaveState');
    let isFallbackFullscreen = false;

    initializeAssessmentInputsState();

    function isQuarterLocked(quarter) {
        const normalizedQuarter = parseInt(quarter, 10);

        return Boolean(quarterLocks?.[normalizedQuarter]?.is_locked);
    }

    function updateRecitationActionsForQuarter(quarter) {
        const locked = isQuarterLocked(quarter);
        const $recitationButton = $('#openRecitationMode');
        const $applyRecitationButton = $('#applyRecitationScores');
        const $manageLink = $('#manageOralParticipationLink');

        $recitationButton.prop('disabled', locked);
        $applyRecitationButton.prop('disabled', locked);

        $manageLink.toggleClass('disabled', locked);
        if (locked) {
            $manageLink.attr('aria-disabled', 'true');
            $manageLink.attr('tabindex', '-1');
        } else {
            $manageLink.removeAttr('aria-disabled');
            $manageLink.removeAttr('tabindex');
        }
    }

    function getGradeKey(studentId, assessmentId) {
        return `${studentId}:${assessmentId}`;
    }

    function getGradeInputByCoordinates(studentId, assessmentId) {
        return $(
            `tr[data-student-id="${studentId}"] .grade-input[data-assessment-id="${assessmentId}"]`
        ).first();
    }

    function normalizeScoreForPayload(value) {
        const raw = String(value ?? '').trim();
        if (raw === '') {
            return null;
        }

        const numericValue = parseFloat(raw);

        return Number.isNaN(numericValue) ? null : numericValue;
    }

    function setSaveButtonState(isBusy) {
        if (isBusy) {
            $saveButton.prop('disabled', true).html(
                '<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

            return;
        }

        if (areAllQuartersLocked) {
            $saveButton.prop('disabled', true).html('<i class="fas fa-lock"></i> All Quarters Locked');
            return;
        }

        $saveButton.prop('disabled', false).html('<i class="fas fa-save"></i> Save Grades');
    }

    const $quarterLockIndicator = $('#quarterLockIndicator');
    const $quarterLockReason = $('#quarterLockReason');

    function updateQuarterLockIndicator(quarter) {
        const lockInfo = quarterLocks?.[quarter];
        const isLocked = lockInfo?.is_locked;
        const lockReason = lockInfo?.lock_reason_label;

        if (isLocked && lockReason) {
            $quarterLockReason.text(lockReason);
            $quarterLockIndicator.show();
        } else {
            $quarterLockIndicator.hide();
        }
    }

    function updateSaveState(state, message = null) {
        $saveStateBadge.removeClass(
            'text-bg-success text-bg-warning text-bg-primary text-bg-danger retry text-white');

        if (state === 'locked') {
            const activeTab = document.querySelector('.tab-pane.active');
            const activeQuarter = activeTab ? parseInt(activeTab.id.replace('quarter', ''), 10) : 1;
            const lockReason = quarterLocks?.[activeQuarter]?.lock_reason_label ?? 'Locked';
            $saveStateBadge.addClass('text-bg-warning', 'text-white');
            $saveStateBadge.text(message ?? `Locked (${lockReason})`);
            $saveStateBadge.attr('title', message ?? `Locked: ${lockReason}`);

            return;
        }

        if (state === 'dirty') {
            $saveStateBadge.addClass('text-bg-warning');
            $saveStateBadge.text(message ?? 'Unsaved changes');
            $saveStateBadge.attr('title', message ?? 'Unsaved changes');

            return;
        }

        if (state === 'saving') {
            $saveStateBadge.addClass('text-bg-primary');
            $saveStateBadge.text(message ?? 'Saving...');
            $saveStateBadge.attr('title', message ?? 'Saving...');

            return;
        }

        if (state === 'invalid') {
            $saveStateBadge.addClass('text-bg-warning');
            $saveStateBadge.text(message ?? 'Fix invalid scores');
            $saveStateBadge.attr('title', message ?? 'Fix invalid scores');

            return;
        }

        if (state === 'error') {
            $saveStateBadge.addClass('text-bg-danger retry');
            $saveStateBadge.text(message ?? 'Save failed - Retry');
            $saveStateBadge.attr('title', message ?? 'Save failed - Retry');

            return;
        }

        $saveStateBadge.addClass('text-bg-success');
        $saveStateBadge.text(message ?? 'Saved');
        $saveStateBadge.attr('title', message ?? 'Saved');
    }

    function invalidCountMessage(count) {
        const suffix = count === 1 ? '' : 's';

        return `Fix ${count} invalid score${suffix}`;
    }

    function syncSaveStateBadge() {
        const activeTab = document.querySelector('.tab-pane.active');
        const currentQuarter = activeTab ? parseInt(activeTab.id.replace('quarter', ''), 10) : 1;

        if (isQuarterLocked(currentQuarter)) {
            return;
        }

        if (areAllQuartersLocked) {
            updateSaveState('locked', 'All quarters locked');
            return;
        }

        if (invalidCells.size > 0) {
            updateSaveState('invalid', invalidCountMessage(invalidCells.size));

            return;
        }

        if (collectDirtyGradePayload().length > 0) {
            updateSaveState('dirty');

            return;
        }

        updateSaveState('saved', 'Saved');
    }

    function clearInputInvalidState($input) {
        $input.removeClass('is-invalid');
        $input.removeAttr('title');
    }

    function setInputInvalidState($input, reason) {
        $input.addClass('is-invalid');
        $input.attr('title', reason);
    }

    function getInputContext($input) {
        const assessmentId = parseInt($input.data('assessment-id'), 10);
        const studentId = parseInt($input.closest('tr').data('student-id'), 10);
        const isOralParticipation = String($input.data('is-oral-participation')) === '1';
        const quarter = parseInt($input.data('quarter'), 10);
        const trackable = Boolean(
            assessmentId &&
            assessmentId !== -999 &&
            !isOralParticipation &&
            studentId &&
            !$input.prop('disabled') &&
            !$input.prop('readOnly') &&
            !isQuarterLocked(quarter)
        );

        return {
            assessmentId,
            studentId,
            quarter,
            trackable,
        };
    }

    function validateGradeInput($input) {
        const context = getInputContext($input);
        if (!context.trackable) {
            return {
                ...context,
                isValid: true,
                normalizedScore: null,
                reason: null,
            };
        }

        if (isQuarterLocked(context.quarter)) {
            return {
                ...context,
                isValid: false,
                normalizedScore: null,
                reason: `Quarter ${context.quarter} is locked.`,
            };
        }

        const rawValue = String($input.val() ?? '').trim();
        if (rawValue === '') {
            return {
                ...context,
                isValid: true,
                normalizedScore: null,
                reason: null,
            };
        }

        const numericValue = parseFloat(rawValue);
        if (Number.isNaN(numericValue)) {
            return {
                ...context,
                isValid: false,
                normalizedScore: null,
                reason: 'Enter a valid numeric score.',
            };
        }

        if (numericValue < 0) {
            return {
                ...context,
                isValid: false,
                normalizedScore: null,
                reason: 'Score cannot be negative.',
            };
        }

        const maxScoreRaw = $input.attr('data-max-score');
        const maxScoreText = maxScoreRaw === undefined || maxScoreRaw === null ? '' : String(maxScoreRaw)
            .trim();
        if (maxScoreText !== '') {
            const maxScore = parseFloat(maxScoreText);
            if (!Number.isNaN(maxScore) && numericValue > maxScore) {
                return {
                    ...context,
                    isValid: false,
                    normalizedScore: null,
                    reason: `Score cannot exceed ${maxScore}.`,
                };
            }
        }

        return {
            ...context,
            isValid: true,
            normalizedScore: numericValue,
            reason: null,
        };
    }

    function applySavedStateToInputs(gradePayload) {
        gradePayload.forEach((gradeEntry) => {
            const key = getGradeKey(gradeEntry.student_id, gradeEntry.assessment_id);
            const currentDraft = dirtyGrades.get(key);
            const sentScore = normalizeScoreForPayload(gradeEntry.score);

            if (currentDraft && currentDraft.score === sentScore) {
                dirtyGrades.delete(key);
                invalidCells.delete(key);
                const $input = getGradeInputByCoordinates(gradeEntry.student_id, gradeEntry
                    .assessment_id);
                $input.removeClass('grade-input-dirty');
                clearInputInvalidState($input);
            }
        });
    }

    function applyRejectedStateToInputs(rejectedCells) {
        rejectedCells.forEach((rejectedCell) => {
            const studentId = parseInt(rejectedCell.student_id, 10);
            const assessmentId = parseInt(rejectedCell.assessment_id, 10);
            if (!studentId || !assessmentId) {
                return;
            }

            const key = getGradeKey(studentId, assessmentId);
            const reason = rejectedCell.reason ?? 'Invalid score.';

            dirtyGrades.delete(key);
            invalidCells.set(key, {
                student_id: studentId,
                assessment_id: assessmentId,
                reason,
            });

            const $input = getGradeInputByCoordinates(studentId, assessmentId);
            $input.removeClass('grade-input-dirty');
            setInputInvalidState($input, reason);
        });
    }

    function scheduleAutoSave() {
        if (autoSaveTimeout) {
            clearTimeout(autoSaveTimeout);
        }

        if (dirtyGrades.size === 0) {
            autoSaveTimeout = null;

            return;
        }

        autoSaveTimeout = setTimeout(() => {
            if (dirtyGrades.size > 0) {
                void saveDirtyGrades(false);
            }
        }, autoSaveDelayMs);
    }

    function collectDirtyGradePayload() {
        const payload = [];
        dirtyGrades.forEach((gradePayload, key) => {
            const quarter = gradePayload.quarter;
            if (!invalidCells.has(key) && !isQuarterLocked(quarter)) {
                payload.push({
                    student_id: gradePayload.student_id,
                    assessment_id: gradePayload.assessment_id,
                    score: gradePayload.score
                });
            }
        });

        return payload;
    }

    function markInputDirty($input) {
        const validation = validateGradeInput($input);
        if (!validation.trackable) {
            return;
        }

        const key = getGradeKey(validation.studentId, validation.assessmentId);

        if (!validation.isValid) {
            dirtyGrades.delete(key);
            invalidCells.set(key, {
                student_id: validation.studentId,
                assessment_id: validation.assessmentId,
                reason: validation.reason,
            });
            $input.removeClass('grade-input-dirty');
            setInputInvalidState($input, validation.reason);
            syncSaveStateBadge();
            scheduleAutoSave();
            return;
        }

        invalidCells.delete(key);
        clearInputInvalidState($input);

        const payload = {
            student_id: validation.studentId,
            assessment_id: validation.assessmentId,
            score: validation.normalizedScore,
            quarter: validation.quarter
        };

        dirtyGrades.set(key, payload);
        $input.addClass('grade-input-dirty');
        syncSaveStateBadge();
        scheduleAutoSave();
    }

    function refreshInputValidationState($input) {
        const validation = validateGradeInput($input);
        if (!validation.trackable) {
            return;
        }

        const key = getGradeKey(validation.studentId, validation.assessmentId);

        if (!validation.isValid) {
            dirtyGrades.delete(key);
            invalidCells.set(key, {
                student_id: validation.studentId,
                assessment_id: validation.assessmentId,
                reason: validation.reason,
            });
            $input.removeClass('grade-input-dirty');
            setInputInvalidState($input, validation.reason);

            return;
        }

        invalidCells.delete(key);
        clearInputInvalidState($input);
    }

    async function saveDirtyGrades(isManualSave) {
        const gradesPayload = collectDirtyGradePayload();

        if (gradesPayload.length === 0) {
            if (invalidCells.size > 0) {
                syncSaveStateBadge();
                if (isManualSave) {
                    alert(`${invalidCountMessage(invalidCells.size)} before saving.`);
                }

                return;
            }

            if (isManualSave) {
                syncSaveStateBadge();
                alert('No unsaved changes to save.');
            }

            return;
        }

        if (isSaving) {
            if (isManualSave) {
                pendingManualSave = true;
            }

            return;
        }

        isSaving = true;
        if (isManualSave) {
            pendingManualSave = false;
        }
        if (autoSaveTimeout) {
            clearTimeout(autoSaveTimeout);
            autoSaveTimeout = null;
        }

        setSaveButtonState(true);
        updateSaveState('saving');
        let requestFailed = false;

        try {
            const response = await $.ajax({
                url: saveGradesEndpoint,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    grades: gradesPayload,
                }),
            });

            const rejectedCells = Array.isArray(response?.rejected_cells) ? response.rejected_cells :
        [];
            if (rejectedCells.length > 0) {
                applyRejectedStateToInputs(rejectedCells);
            }
            applySavedStateToInputs(gradesPayload);
            syncSaveStateBadge();

            if (isManualSave) {
                const responseMessage = response?.message || 'Grades saved successfully.';
                if (rejectedCells.length > 0) {
                    const suffix = rejectedCells.length === 1 ? '' : 's';
                    alert(
                        `${responseMessage} ${rejectedCells.length} invalid score${suffix} still need correction.`
                    );
                } else {
                    alert(responseMessage);
                }
            }
        } catch (xhr) {
            requestFailed = true;
            let errorMessage = xhr?.responseJSON?.message || 'Validation failed.';

            if (xhr?.status === 419) {
                errorMessage = 'Session expired. Please refresh this page.';
                if (typeof window.handleSessionExpired === 'function') {
                    window.handleSessionExpired();
                }
            } else if (xhr?.status === 413) {
                errorMessage = 'Request is too large. Save in smaller changes.';
            }

            updateSaveState('error', 'Save failed - Retry');

            if (isManualSave) {
                alert(`Error saving grades: ${errorMessage}`);
            }
        } finally {
            isSaving = false;
            setSaveButtonState(false);

            if (pendingManualSave) {
                pendingManualSave = false;
                if (collectDirtyGradePayload().length > 0) {
                    void saveDirtyGrades(true);
                    return;
                }
            }

            if (!requestFailed && dirtyGrades.size > 0) {
                scheduleAutoSave();
            }
        }
    }

    function getCurrentFullscreenElement() {
        return document.fullscreenElement || document.webkitFullscreenElement ||
            document.msFullscreenElement || null;
    }

    function isNativeFullscreenActive() {
        return getCurrentFullscreenElement() === gradeManagementCard;
    }

    function updateFullscreenToggleIcon() {
        const isFullscreen = isNativeFullscreenActive() || isFallbackFullscreen;
        const iconName = isFullscreen ? 'minimize' : 'maximize';
        const buttonLabel = isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen';

        $toggleFullscreenButton.html(`<i data-feather="${iconName}"></i>`);
        $toggleFullscreenButton.attr('title', buttonLabel);
        $toggleFullscreenButton.attr('aria-label', buttonLabel);

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    function adjustVisibleDataTables() {
        if (typeof $.fn.dataTable === 'undefined') {
            return;
        }

        const visibleTables = $.fn.dataTable.tables({
            visible: true,
            api: true
        });

        if (visibleTables && typeof visibleTables.columns === 'function') {
            visibleTables.columns.adjust();
        }
    }

    function enterFallbackFullscreen() {
        isFallbackFullscreen = true;
        $gradeManagementCard.addClass('grade-card-fullscreen');
        $('body').css('overflow', 'hidden');
        updateFullscreenToggleIcon();
        adjustVisibleDataTables();
    }

    function exitFallbackFullscreen() {
        isFallbackFullscreen = false;
        $gradeManagementCard.removeClass('grade-card-fullscreen');
        $('body').css('overflow', '');
        updateFullscreenToggleIcon();
        adjustVisibleDataTables();
    }

    function requestNativeFullscreen() {
        if (!gradeManagementCard) {
            return Promise.reject(new Error('Grade card not found.'));
        }

        if (gradeManagementCard.requestFullscreen) {
            return gradeManagementCard.requestFullscreen();
        }

        if (gradeManagementCard.webkitRequestFullscreen) {
            gradeManagementCard.webkitRequestFullscreen();
            return Promise.resolve();
        }

        if (gradeManagementCard.msRequestFullscreen) {
            gradeManagementCard.msRequestFullscreen();
            return Promise.resolve();
        }

        return Promise.reject(new Error('Fullscreen API not supported.'));
    }

    function exitNativeFullscreen() {
        if (document.exitFullscreen) {
            return document.exitFullscreen();
        }

        if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
            return Promise.resolve();
        }

        if (document.msExitFullscreen) {
            document.msExitFullscreen();
            return Promise.resolve();
        }

        return Promise.reject(new Error('Fullscreen API exit not supported.'));
    }

    function supportsNativeFullscreen() {
        if (!gradeManagementCard) {
            return false;
        }

        const canRequest = gradeManagementCard.requestFullscreen || gradeManagementCard
            .webkitRequestFullscreen ||
            gradeManagementCard.msRequestFullscreen;
        const canExit = document.exitFullscreen || document.webkitExitFullscreen || document
            .msExitFullscreen;

        return Boolean(canRequest && canExit);
    }

    $toggleFullscreenButton.on('click', function() {
        if (isFallbackFullscreen) {
            exitFallbackFullscreen();
            return;
        }

        if (supportsNativeFullscreen()) {
            if (isNativeFullscreenActive()) {
                exitNativeFullscreen().catch(() => {});
            } else {
                requestNativeFullscreen().catch(() => {
                    enterFallbackFullscreen();
                });
            }

            return;
        }

        enterFallbackFullscreen();
    });

    $(document).on('fullscreenchange webkitfullscreenchange MSFullscreenChange', function() {
        if (!isNativeFullscreenActive() && !isFallbackFullscreen) {
            $('body').css('overflow', '');
        }

        updateFullscreenToggleIcon();
        adjustVisibleDataTables();
    });

    $(document).on('keydown', function(event) {
        if (event.key === 'Escape' && isFallbackFullscreen && !isNativeFullscreenActive()) {
            event.preventDefault();
            exitFallbackFullscreen();
        }

        // Handle multi-cell deletion with Delete or Backspace
        if ((event.key === 'Delete' || event.key === 'Backspace') && selectedGradeCells.length >
            1) {
            // Prevent Backspace from navigating back in browser history
            event.preventDefault();

            selectedGradeCells.forEach(cell => {
                const input = getEditableInputFromCell(cell);
                if (input && !input.readOnly && !input.disabled) {
                    input.value = '';
                    // Trigger input event to recalculate grades and mark as dirty
                    input.dispatchEvent(new Event('input', {
                        bubbles: true
                    }));
                }
            });
        }
    });

    updateFullscreenToggleIcon();

    function updateManageOralParticipationLink(quarter) {
        const baseUrl = pageData.oralParticipationUrl;
        const params = new URLSearchParams();

        if (selectedSubjectId) {
            params.append('subject_id', selectedSubjectId);
        }

        const quarterNum = parseInt(quarter);
        if (!isNaN(quarterNum) && quarterNum >= 1 && quarterNum <= 4) {
            params.append('quarter', quarterNum);
        }

        const queryString = params.toString();
        const newHref = queryString ? `${baseUrl}?${queryString}` : baseUrl;

        $('#manageOralParticipationLink').attr('href', newHref);
    }

    function getActiveQuarter() {
        const activeTabLink = $('#quarterTabs .nav-link.active');
        const activeTabId = activeTabLink.attr('id');
        if (activeTabId) {
            const match = activeTabId.match(/quarter(\d+)/);
            if (match && match[1]) {
                return parseInt(match[1]);
            }
        }
        return 1; // Default to 1
    }

    function normalizeSearchValue(value) {
        return String(value ?? '').trim().toLowerCase();
    }

    function applyStudentSearchFilter() {
        const searchTerm = normalizeSearchValue($('#studentSearchInput').val());

        $('#quarterTabContent .tab-pane').each(function() {
            const $tabPane = $(this);
            const $studentRows = $tabPane.find('tbody tr[data-student-id]');

            $studentRows.each(function() {
                const $row = $(this);
                const searchText = normalizeSearchValue($row.data('student-search'));
                const isMatch = searchTerm === '' || searchText.includes(searchTerm);
                $row.toggle(isMatch);
            });

            $tabPane.find('tbody tr.gender-group-row').each(function() {
                const $groupRow = $(this);
                const genderGroup = normalizeSearchValue($groupRow.data('gender-group'));
                const visibleStudentsInGroup = $tabPane.find(
                    `tbody tr[data-student-id][data-gender-group="${genderGroup}"]:visible`
                ).length;
                const shouldShowGroup = searchTerm === '' || visibleStudentsInGroup > 0;
                $groupRow.toggle(shouldShowGroup);
            });
        });
    }

    // Set initial link and lock-aware actions on page load
    const initialQuarter = getActiveQuarter();
    updateManageOralParticipationLink(initialQuarter);
    updateRecitationActionsForQuarter(initialQuarter);
    updateQuarterLockIndicator(initialQuarter);
    syncSaveStateBadge();
    applyStudentSearchFilter();

    $('#studentSearchInput').on('input', function() {
        applyStudentSearchFilter();
    });

    $('#manageOralParticipationLink').on('click', function(event) {
        const quarter = getActiveQuarter();
        if (isQuarterLocked(quarter)) {
            event.preventDefault();
        }
    });

    $('#clearStudentSearch').on('click', function() {
        $('#studentSearchInput').val('');
        applyStudentSearchFilter();
        $('#studentSearchInput').trigger('focus');
    });

    if (highlightStudentId) {
        const $rows = $(`tr[data-student-id="${highlightStudentId}"]`);
        if ($rows.length) {
            const $firstRow = $rows.first();
            const $nameCells = $rows.find('.student-name');
            $nameCells.addClass('student-highlight');
            const $scrollContainer = $firstRow.closest('.table-responsive');
            if ($scrollContainer.length) {
                const targetScroll = $firstRow.position().top + $scrollContainer.scrollTop() - 60;
                $scrollContainer.animate({
                    scrollTop: targetScroll
                }, 600);
            } else {
                $('html, body').animate({
                    scrollTop: $firstRow.offset().top - 120
                }, 600);
            }
            setTimeout(() => $nameCells.removeClass('student-highlight'), 6000);
        }
    }

    // Subject filter functionality
    $('#subjectFilter').change(function() {
        const subjectId = $(this).val();
        window.location.href = `/teacher/classes/assessments/${classId}?subject_id=${subjectId}`;
    });

    // Calculate grades when input changes
    $(document).on('input change', '.grade-input', function(event) {
        const $input = $(this);

        // Mark dirty regardless of event origin to catch pasted values/JS changes
        markInputDirty($input);

        const $row = $(this).closest('tr');
        const quarter = $(this).closest('.tab-pane').attr('id').replace('quarter', '');
        calculateQuarterGrades($row, parseInt(quarter));
    });

    // Handle max score updates
    $(document).on('change', '.max-score-input', function() {
        const $input = $(this);
        const quarter = parseInt($input.closest('table.grade-table').data('quarter'), 10);
        if (isQuarterLocked(quarter)) {
            return;
        }
        const assessmentId = $input.data('assessment-id');
        const maxScoreRaw = ($input.val() ?? '').trim();
        const isBlank = maxScoreRaw === '';
        let maxScore = null;

        if (!isBlank) {
            maxScore = parseFloat(maxScoreRaw);

            if (Number.isNaN(maxScore) || maxScore <= 0) {
                alert('Please enter a valid maximum score greater than zero.');
                return;
            }
        }

        $.ajax({
            url: pageData.updateMaxScoreUrl,
            method: 'POST',
            data: {
                assessment_id: assessmentId,
                max_score: maxScore
            },
            success: function(response) {
                const serverMaxScore = response?.max_score ?? maxScore;
                const formattedMax = formatScoreValue(serverMaxScore);
                $input.val(formattedMax);
                updateAssessmentInputsState(assessmentId, serverMaxScore);
                // Recalculate grades
                $('.grade-input').trigger('change');
            },
            error: function(xhr) {
                let msg = 'Error updating max score: ' + (xhr.responseJSON?.message ||
                    'Unknown error');
                if (xhr.responseJSON?.errors) {
                    msg += '\n' + Object.values(xhr.responseJSON.errors).map(e => e
                        .join('\n')).join('\n');
                }
                alert(msg);
            }
        });
    });


    // Initialize calculations when tab is shown
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
        const targetId = $(e.target).attr('aria-controls');
        if (targetId && targetId.startsWith('quarter')) {
            const quarter = targetId.replace('quarter', '');
            initializeQuarterCalculations(parseInt(quarter));
            updateManageOralParticipationLink(quarter);
            updateRecitationActionsForQuarter(quarter);
            updateQuarterLockIndicator(quarter);
            syncSaveStateBadge();
        }
    });

    // Initialize all quarters on load for accurate summaries
    for (let quarter = 1; quarter <= 4; quarter++) {
        initializeQuarterCalculations(quarter);
    }
    refreshFinalGradesTable();

    function initializeQuarterCalculations(quarter) {
        $(`#quarter${quarter} tbody tr[data-student-id]`).each(function() {
            calculateQuarterGrades($(this), quarter);
        });
    }

    function initializeAssessmentInputsState() {
        $('.max-score-input').each(function() {
            const $maxInput = $(this);
            const rawValue = ($maxInput.val() ?? '').trim();
            const parsedValue = rawValue === '' ? null : parseFloat(rawValue);
            updateAssessmentInputsState($maxInput.data('assessment-id'), parsedValue);
        });
    }

    function updateAssessmentInputsState(assessmentId, maxScoreValue) {
        const $relatedGrades = $(`.grade-input[data-assessment-id="${assessmentId}"]`);

        if ($relatedGrades.length === 0) return;

        const quarterNumber = parseInt($relatedGrades.first().data('quarter'), 10);
        if (isQuarterLocked(quarterNumber)) {
            // Let blade handle the readonly state visually
            return;
        }

        const numericMax = typeof maxScoreValue === 'number' ? maxScoreValue : parseFloat(maxScoreValue);
        const hasValidMax = !Number.isNaN(numericMax) && numericMax > 0;

        if (!hasValidMax) {
            $relatedGrades.each(function() {
                const $gradeInput = $(this);
                const context = getInputContext($gradeInput);
                if (context.trackable) {
                    const key = getGradeKey(context.studentId, context.assessmentId);
                    dirtyGrades.delete(key);
                    invalidCells.delete(key);
                }

                $gradeInput.removeClass('grade-input-dirty');
                clearInputInvalidState($gradeInput);
            });

            $relatedGrades.val('');
            $relatedGrades.prop('readonly', true).addClass('readonly');
            $relatedGrades.removeAttr('max');
            $relatedGrades.attr('data-max-score', '');
            syncSaveStateBadge();

            return;
        }

        $relatedGrades.prop('readonly', false).removeClass('readonly');
        $relatedGrades.attr('max', numericMax);
        $relatedGrades.attr('data-max-score', numericMax);
        $relatedGrades.each(function() {
            refreshInputValidationState($(this));
        });
        syncSaveStateBadge();
    }

    function formatScoreValue(value) {
        if (value === null || value === undefined || value === '') {
            return '';
        }

        const numericValue = typeof value === 'number' ? value : parseFloat(value);

        if (Number.isNaN(numericValue)) {
            return '';
        }

        return Number.isInteger(numericValue) ? numericValue.toString() :
            numericValue.toFixed(2).replace(/\.0+$/, '').replace(/0+$/, '');
    }

    /**
     * DepEd Transmutation Table
     * Converts raw/initial grades (0-100%) to transmuted grades (60-100)
     * Based on DepEd Order No. 8, s. 2015
     */
    function transmuteGrade(rawGrade) {
        if (rawGrade === null || rawGrade === undefined || Number.isNaN(rawGrade)) {
            return null;
        }

        // Clamp between 0 and 100
        rawGrade = Math.max(0, Math.min(100, rawGrade));

        // DepEd Transmutation Table thresholds
        const transmutationTable = [
            [100.00, 100],
            [98.40, 99],
            [96.80, 98],
            [95.20, 97],
            [93.60, 96],
            [92.00, 95],
            [90.40, 94],
            [88.80, 93],
            [87.20, 92],
            [85.60, 91],
            [84.00, 90],
            [82.40, 89],
            [80.80, 88],
            [79.20, 87],
            [77.60, 86],
            [76.00, 85],
            [74.40, 84],
            [72.80, 83],
            [71.20, 82],
            [69.60, 81],
            [68.00, 80],
            [66.40, 79],
            [64.80, 78],
            [63.20, 77],
            [61.60, 76],
            [60.00, 75],
            [56.00, 74],
            [52.00, 73],
            [48.00, 72],
            [44.00, 71],
            [40.00, 70],
            [36.00, 69],
            [32.00, 68],
            [28.00, 67],
            [24.00, 66],
            [20.00, 65],
            [16.00, 64],
            [12.00, 63],
            [8.00, 62],
            [4.00, 61],
            [0.00, 60]
        ];

        for (const [threshold, transmuted] of transmutationTable) {
            if (rawGrade >= threshold) {
                return transmuted;
            }
        }

        return 60; // Minimum transmuted grade
    }

    function calculateQuarterGrades($row, quarter) {
        // Dynamically get types from PHP data
        const types = pageData.typeKeys;
        let quarterGrade = 0;
        let quarterHasScores = false;

        types.forEach(type => {
            let total = 0;
            let maxTotal = 0;

            $row.find(`.${type}-score[data-quarter="${quarter}"]`).each(function() {
                if ($(this).hasClass('is-invalid')) {
                    return;
                }

                const rawValue = $(this).val();
                const hasValue = typeof rawValue === 'string' ? rawValue.trim() !== '' :
                    rawValue !== '';
                if (!hasValue) {
                    return;
                }

                const value = parseFloat(rawValue);
                // SAFELY retrieve maxScore fallback to 0
                const maxScoreAttr = $(this).attr('data-max-score');
                let maxScore = maxScoreAttr !== undefined ? parseFloat(maxScoreAttr) : 0;

                if (Number.isNaN(value) || Number.isNaN(maxScore) || maxScore <= 0) {
                    return;
                }

                total += value;
                maxTotal += maxScore;
                const displayValue = Number.isInteger(value) ? value.toString() : value
                    .toFixed(2).replace(/\.0+$/, '').replace(/0+$/, '');
                $(this).val(displayValue);
            });

            let ps = maxTotal > 0 ? (total / maxTotal) * 100 : 0;

            // Round PS to 2 decimal places to align with PHP backend calculation
            ps = Math.round((ps + Number.EPSILON) * 100) / 100;

            $row.find(`.${type}-total[data-quarter="${quarter}"]`).text(total.toFixed(0));
            $row.find(`.${type}-ps[data-quarter="${quarter}"]`).text(ps.toFixed(2));

            const weighted = ps * (typeWeights[type] || 0);
            const roundedWeighted = Math.round((weighted + Number.EPSILON) * 100) / 100;

            $row.find(`.${type}-weighted[data-quarter="${quarter}"]`).text(roundedWeighted.toFixed(
                2));
            quarterGrade += roundedWeighted;

            if (maxTotal > 0) {
                quarterHasScores = true;
            }
        });

        // Round the initial grade to 2 decimal places to avoid floating point issues near transmutation thresholds.
        const initialGrade = quarterHasScores ? parseFloat(quarterGrade.toFixed(2)) : null;

        const initialGradeText = initialGrade !== null ? initialGrade.toFixed(2) : '--';
        const transmutedQuarterGrade = initialGrade !== null ? transmuteGrade(initialGrade) : null;
        const transmutedGradeText = transmutedQuarterGrade !== null ? transmutedQuarterGrade : '--';

        $row.find(`.initial-grade[data-quarter="${quarter}"]`).text(initialGradeText);

        // Quarter grade displays the transmuted grade per DepEd guidelines
        $row.find(`.quarter-grade[data-quarter="${quarter}"]`)
            .text(transmutedGradeText)
            .attr('data-has-grade', initialGrade !== null ? '1' : '0')
            .attr('data-raw-grade', initialGradeText)
            .data('has-grade', initialGrade !== null ? 1 : 0);

        const studentId = $row.data('student-id');
        updateFinalGradeRow(studentId);
    }

    function updateFinalGradeRow(studentId) {
        const $finalRow = $(`#finalGrade tbody tr[data-student-id="${studentId}"]`);
        if (!$finalRow.length) {
            return;
        }

        let total = 0;
        let countedQuarters = 0;

        for (let quarter = 1; quarter <= 4; quarter++) {
            const $quarterRow = $(`#quarter${quarter} tbody tr[data-student-id="${studentId}"]`);
            if (!$quarterRow.length) {
                continue;
            }

            const $gradeCell = $quarterRow.find(`.quarter-grade[data-quarter="${quarter}"]`).first();
            const gradeText = $gradeCell.text();
            const numericGrade = parseFloat(gradeText);
            const hasGradeFlag = $gradeCell.attr('data-has-grade');
            const hasGrade = (hasGradeFlag === '1') && !Number.isNaN(numericGrade);
            $finalRow.find(`.final-quarter-grade[data-quarter="${quarter}"]`).text(hasGrade ? numericGrade :
                '--');

            if (hasGrade) {
                total += numericGrade;
                countedQuarters++;
            }
        }

        // The Final Grade is always the sum of all quarter grades divided by 4.
        // It is only displayed when all 4 quarters have grades to avoid premature failing grades.
        const finalGrade = countedQuarters === 4 ? Math.round(total / 4) : null;
        $finalRow.find('.final-grade').text(finalGrade !== null ? finalGrade : '--');
        const remarks = finalGrade !== null ? (finalGrade >= 75 ? 'PASSED' : 'FAILED') : '--';
        $finalRow.find('.final-remarks').text(remarks);
    }

    function refreshFinalGradesTable() {
        $('#finalGrade tbody tr[data-student-id]').each(function() {
            updateFinalGradeRow($(this).data('student-id'));
        });
    }

    $saveStateBadge.on('click', function() {
        if ($(this).hasClass('retry') && collectDirtyGradePayload().length > 0) {
            void saveDirtyGrades(true);
        }
    });

    $(window).on('beforeunload', function(event) {
        if (collectDirtyGradePayload().length === 0 && invalidCells.size === 0) {
            return;
        }

        const warningMessage = 'You have unsaved grade changes.';
        event.preventDefault();
        event.returnValue = warningMessage;

        return warningMessage;
    });

    // Save all grades
    $('#saveAllGrades').click(function() {
        if (areAllQuartersLocked) {
            alert('All quarters are locked. Grade saving is disabled.');
            return;
        }

        void saveDirtyGrades(true);
    });

    // Recitation Mode Logic for Assessments Page

    function syncRecitationModal(quarter) {
        $('#recitationQuarter').val(quarter);
        // Default activity max score is 10 for new activities
        $('#recitationMaxScore').val(10);

        // Reset all student inputs to 0
        $('.recitation-score-input').val(0);
    }

    // Open Modal
    $('#recitationModeModal').on('show.bs.modal', function() {
        // Find active tab from assessments page tabs
        // Try standard selector first
        let activeTabLink = $('#quarterTabs .nav-link.active');
        // Fallback if not found (e.g. mobile view or structure change)
        if (!activeTabLink.length) {
            activeTabLink = $('.nav-tabs .nav-link.active');
        }

        let activeTabId = activeTabLink.attr('id');
        let activeQuarter = 1;
        if (activeTabId) {
            // Extract number from "quarter1-tab"
            const match = activeTabId.match(/quarter(\d+)/);
            if (match && match[1]) {
                activeQuarter = parseInt(match[1]);
            }
        }
        syncRecitationModal(activeQuarter);
        updateRecitationActionsForQuarter(activeQuarter);

        // Adjust columns
        setTimeout(() => {
            if (typeof recitationTable !== 'undefined') {
                recitationTable.columns.adjust().draw();
            }
        }, 200);
    });

    $('#recitationQuarter').on('change', function() {
        const selectedQuarter = parseInt($(this).val(), 10);
        updateRecitationActionsForQuarter(selectedQuarter);
        updateManageOralParticipationLink(selectedQuarter);
    });

    // Max Score Change
    $('#recitationMaxScore').on('input change', function() {
        const newMax = parseFloat($(this).val()) || 10;
        // Validate existing scores
        $('.recitation-score-input').each(function() {
            let val = parseFloat($(this).val()) || 0;
            if (val > newMax) $(this).val(newMax);
        });
    });

    // Plus Button
    $(document).on('click', '.plus-btn', function() {
        const $input = $(this).closest('div').find('.recitation-score-input');
        const maxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        let currentScore = parseFloat($input.val()) || 0;

        if (currentScore < maxScore) {
            $input.val(currentScore + 1).trigger('change');
        }
    });

    // Minus Button
    $(document).on('click', '.minus-btn', function() {
        const $input = $(this).closest('div').find('.recitation-score-input');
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
        const quarter = parseInt($('#recitationQuarter').val(), 10);
        if (isQuarterLocked(quarter)) {
            return;
        }
        const sessionMaxScore = parseFloat($('#recitationMaxScore').val()) || 10;
        const subjectId = pageData.selectedSubjectId;

        const scoresData = [];
        $('.recitation-score-input').each(function() {
            const studentId = $(this).data('student-id');
            const score = parseFloat($(this).val()) || 0;
            scoresData.push({
                student_id: studentId,
                score: score
            });
        });

        console.log('Sending payload:', {
            subject_id: subjectId,
            quarter: quarter,
            session_max_score: sessionMaxScore,
            scores: scoresData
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
                alert(
                    `Success! Added ${sessionMaxScore} points to the total max score.`
                );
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
        ordering: true,
        columnDefs: [{
            orderable: false,
            targets: [1]
        }],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search student..."
        }
    });

    // Excel-like selection, copy, and paste support for quarter grade table cells
    let isSelectingGradeRange = false;
    let gradeSelectionAnchorCell = null;
    let selectedGradeCells = [];
    let activeSelectionTable = null;

    function clearGradeSelection() {
        selectedGradeCells.forEach((cell) => {
            cell.classList.remove('grade-cell-selected');

            const input = cell.querySelector('.grade-input, .max-score-input');
            if (input) {
                input.classList.remove('grade-input-selected');
            }
        });

        selectedGradeCells = [];
    }

    function getSelectionTableFromCell(cell) {
        return cell.closest('table.grade-table[data-quarter]');
    }

    function getSelectableRows(table) {
        if (!table) {
            return [];
        }

        const headerRows = table.querySelectorAll('thead tr');
        const lastHeaderRow = headerRows.length > 0 ? headerRows[headerRows.length - 1] : null;
        const studentRows = Array.from(table.querySelectorAll('tbody tr[data-student-id]'));

        return lastHeaderRow ? [lastHeaderRow, ...studentRows] : studentRows;
    }

    function getCellPosition(cell) {
        const tr = cell.closest('tr');
        const table = getSelectionTableFromCell(cell);
        if (!tr || !table) {
            return null;
        }

        const rows = getSelectableRows(table);
        const rowIndex = rows.indexOf(tr);
        const colIndex = Array.from(tr.children).indexOf(cell);

        if (rowIndex < 0 || colIndex < 0) {
            return null;
        }

        return {
            table,
            rowIndex,
            colIndex,
        };
    }

    function markCellSelected(cell) {
        cell.classList.add('grade-cell-selected');
        const input = cell.querySelector('.grade-input, .max-score-input');
        if (input) {
            input.classList.add('grade-input-selected');
        }
        selectedGradeCells.push(cell);
    }

    function selectCellRange(anchorCell, focusCell) {
        const anchorPos = getCellPosition(anchorCell);
        const focusPos = getCellPosition(focusCell);

        if (!anchorPos || !focusPos || anchorPos.table !== focusPos.table) {
            clearGradeSelection();
            markCellSelected(focusCell);
            activeSelectionTable = getSelectionTableFromCell(focusCell);
            return;
        }

        const minRow = Math.min(anchorPos.rowIndex, focusPos.rowIndex);
        const maxRow = Math.max(anchorPos.rowIndex, focusPos.rowIndex);
        const minCol = Math.min(anchorPos.colIndex, focusPos.colIndex);
        const maxCol = Math.max(anchorPos.colIndex, focusPos.colIndex);
        const rows = getSelectableRows(anchorPos.table);

        clearGradeSelection();

        for (let row = minRow; row <= maxRow; row++) {
            const rowElement = rows[row];
            if (!rowElement) {
                continue;
            }

            for (let col = minCol; col <= maxCol; col++) {
                const cell = rowElement.children[col];
                if (!cell) {
                    continue;
                }

                markCellSelected(cell);
            }
        }

        activeSelectionTable = anchorPos.table;
    }

    function getCellValue(cell) {
        const input = cell.querySelector('.grade-input, .max-score-input');
        if (input) {
            return String(input.value ?? '').trim();
        }

        return String(cell.textContent ?? '').replace(/\s+/g, ' ').trim();
    }

    function buildClipboardTextFromSelection() {
        if (selectedGradeCells.length === 0) {
            return '';
        }

        const positioned = selectedGradeCells
            .map((cell) => ({
                cell,
                position: getCellPosition(cell),
            }))
            .filter((entry) => entry.position !== null);

        if (positioned.length === 0) {
            return '';
        }

        const rowIndexes = positioned.map((entry) => entry.position.rowIndex);
        const colIndexes = positioned.map((entry) => entry.position.colIndex);
        const minRow = Math.min(...rowIndexes);
        const maxRow = Math.max(...rowIndexes);
        const minCol = Math.min(...colIndexes);
        const maxCol = Math.max(...colIndexes);

        const valueMap = new Map();
        positioned.forEach((entry) => {
            const key = `${entry.position.rowIndex}:${entry.position.colIndex}`;
            valueMap.set(key, getCellValue(entry.cell));
        });

        const lines = [];
        for (let row = minRow; row <= maxRow; row++) {
            const values = [];
            for (let col = minCol; col <= maxCol; col++) {
                values.push(valueMap.get(`${row}:${col}`) ?? '');
            }
            lines.push(values.join('\t'));
        }

        return lines.join('\n');
    }

    function getTopLeftSelectedCell() {
        if (selectedGradeCells.length === 0) {
            return null;
        }

        let topLeftCell = null;
        let topLeftRow = Number.MAX_SAFE_INTEGER;
        let topLeftCol = Number.MAX_SAFE_INTEGER;

        selectedGradeCells.forEach((cell) => {
            const position = getCellPosition(cell);
            if (!position) {
                return;
            }

            if (position.rowIndex < topLeftRow || (position.rowIndex === topLeftRow && position
                    .colIndex < topLeftCol)) {
                topLeftCell = cell;
                topLeftRow = position.rowIndex;
                topLeftCol = position.colIndex;
            }
        });

        return topLeftCell;
    }

    function getEditableInputFromCell(cell) {
        const input = cell.querySelector('.grade-input, .max-score-input');
        if (!input || input.disabled || input.readOnly) {
            return null;
        }

        return input;
    }

    $(document).on('mousedown', '.grade-table[data-quarter] td, .grade-table[data-quarter] th', function(
        event) {
        if (event.button !== 0) {
            return;
        }

        const cell = this;
        const table = getSelectionTableFromCell(cell);
        if (!table) {
            return;
        }

        // Check if target is an input element
        const input = event.target.closest('.grade-input, .max-score-input');
        if (input) {
            // Prevent native text selection/drag on inputs
            event.preventDefault();
            // Focus the input for editing
            input.focus();
            // Position cursor at the rightmost end of the input
            const val = input.value;
            input.value = '';
            input.value = val;
        }

        activeSelectionTable = table;

        if (event.shiftKey && gradeSelectionAnchorCell) {
            selectCellRange(gradeSelectionAnchorCell, cell);
            return;
        }

        isSelectingGradeRange = true;
        // Disable user-select during drag to prevent text highlighting
        $('body').addClass('selecting-range');
        gradeSelectionAnchorCell = cell;
        clearGradeSelection();
        markCellSelected(cell);
    });

    $(document).on('mouseover', '.grade-table[data-quarter] td, .grade-table[data-quarter] th',
        function(event) {
            // Only select if left mouse button is physically held down
            if (event.buttons !== 1) {
                // Button not held - cancel any stuck selection state
                if (isSelectingGradeRange) {
                    isSelectingGradeRange = false;
                    $('body').removeClass('selecting-range');
                }
                return;
            }

            if (!isSelectingGradeRange || !gradeSelectionAnchorCell) {
                return;
            }

            selectCellRange(gradeSelectionAnchorCell, this);
        });

    $(document).on('mouseup', function() {
        isSelectingGradeRange = false;
        $('body').removeClass('selecting-range');
    });

    $(document).on('mousedown', function(event) {
        if ($(event.target).closest('.grade-table[data-quarter]').length === 0) {
            activeSelectionTable = null;
            gradeSelectionAnchorCell = null;
            clearGradeSelection();
        }
    });

    document.addEventListener('copy', function(e) {
        if (!activeSelectionTable || selectedGradeCells.length === 0) {
            return;
        }

        const clipboardText = buildClipboardTextFromSelection();
        if (!clipboardText) {
            return;
        }

        e.preventDefault();
        e.clipboardData.setData('text/plain', clipboardText);
    });

    document.addEventListener('paste', function(e) {
        const targetCell = e.target.closest(
            '.grade-table[data-quarter] td, .grade-table[data-quarter] th');
        if (!targetCell) {
            return;
        }

        e.preventDefault();

        const clipboardData = e.clipboardData || window.clipboardData;
        const pastedData = clipboardData.getData('Text');
        if (!pastedData) {
            return;
        }

        // Support Windows (CRLF), Unix (LF), and old Mac (CR) line endings
        const rows = pastedData.split(/\r\n|\n|\r/).filter((rowText, index, arr) => {
            return !(index === arr.length - 1 && rowText.trim() === '');
        });

        const isMultiSelection = selectedGradeCells.length > 1;
        const startCell = isMultiSelection && selectedGradeCells.includes(targetCell) ?
            (getTopLeftSelectedCell() || targetCell) :
            targetCell;

        const startPos = getCellPosition(startCell);
        if (!startPos) {
            return;
        }

        let maxSelectedRow = Number.MAX_SAFE_INTEGER;
        let maxSelectedCol = Number.MAX_SAFE_INTEGER;

        if (isMultiSelection && selectedGradeCells.includes(targetCell)) {
            let maxRow = -1;
            let maxCol = -1;
            selectedGradeCells.forEach((cell) => {
                const pos = getCellPosition(cell);
                if (pos) {
                    if (pos.rowIndex > maxRow) maxRow = pos.rowIndex;
                    if (pos.colIndex > maxCol) maxCol = pos.colIndex;
                }
            });
            if (maxRow >= 0) maxSelectedRow = maxRow;
            if (maxCol >= 0) maxSelectedCol = maxCol;
        }

        const tableRows = getSelectableRows(startPos.table);

        // Calculate the starting input index ONCE based on the start cell's position in its row
        // All rows should have the same structure, so this index works for all rows
        const startRow = tableRows[startPos.rowIndex];
        if (!startRow) {
            return;
        }

        const startRowInputs = Array.from(startRow.querySelectorAll(
            '.grade-input:not([readonly]):not([disabled]), .max-score-input:not([readonly]):not([disabled])'
        ));

        let startInputIndex = 0;
        // Find the first editable input at or after the start cell's visual column
        for (let i = startPos.colIndex; i < startRow.children.length; i++) {
            const cell = startRow.children[i];
            const input = getEditableInputFromCell(cell);
            if (input) {
                const index = startRowInputs.indexOf(input);
                if (index >= 0) {
                    startInputIndex = index;
                    break;
                }
            }
        }

        rows.forEach((rowText, rowIndex) => {
            // First try splitting by tabs (standard Excel/Sheets format)
            let columns = rowText.split('\t');

            // Fallback: if no tabs found, try splitting by whitespace
            if (columns.length === 1 && columns[0].includes(' ')) {
                columns = columns[0].trim().split(/\s+/);
            }

            const currentRowIndex = startPos.rowIndex + rowIndex;
            if (currentRowIndex > maxSelectedRow) {
                return; // Omit rows beyond the selection bounding box
            }

            const targetRow = tableRows[currentRowIndex];
            if (!targetRow) {
                return;
            }

            // Get all editable inputs for this row (same structure as startRow)
            const rowInputs = Array.from(targetRow.querySelectorAll(
                '.grade-input:not([readonly]):not([disabled]), .max-score-input:not([readonly]):not([disabled])'
            ));

            columns.forEach((colText, colIndex) => {
                const targetInput = rowInputs[startInputIndex + colIndex];
                if (!targetInput) {
                    return;
                }

                if (isMultiSelection && selectedGradeCells.includes(targetCell)) {
                    const inputCell = targetInput.closest('td, th');
                    const visualColIndex = Array.from(targetRow.children).indexOf(
                        inputCell);
                    if (visualColIndex > maxSelectedCol) {
                        return; // Omit columns beyond the selection bounding box
                    }
                }

                // Strip thousands separators (commas) and trim whitespace
                const cleanValue = colText.trim().replace(/,/g, '');
                targetInput.value = cleanValue;
                targetInput.dispatchEvent(new Event('input', {
                    bubbles: true,
                }));
            });
        });
    });

    // Configure Weights Logic
    const useDefaultWeightsCheckbox = document.getElementById('useDefaultWeights');
    const customWeightsContainer = document.getElementById('customWeightsContainer');
    const weightInputs = document.querySelectorAll('.weight-input');
    const qaWeightInput = document.getElementById('qaWeight'); // Add a reference to the QA input
    const totalWeightDisplay = document.getElementById('totalWeightDisplay');
    const weightErrorText = document.getElementById('weightErrorText');
    const saveWeightsBtn = document.getElementById('saveWeightsBtn');

    // Add an event listener to auto-correct 0 to 65
    if (qaWeightInput) {
        qaWeightInput.addEventListener('change', function() {
            if (this.value === '0') {
                this.value = '65';
                validateTotalWeight(); // Instantly update the total weight display
            }
        });
    }

    if (useDefaultWeightsCheckbox) {
        useDefaultWeightsCheckbox.addEventListener('change', function() {
            const isDefault = this.checked;
            if (isDefault) {
                customWeightsContainer.classList.add('opacity-50');
                weightInputs.forEach(input => {
                    input.readOnly = true;
                });
                weightErrorText.classList.add('d-none');
                saveWeightsBtn.disabled = false;
            } else {
                customWeightsContainer.classList.remove('opacity-50');
                weightInputs.forEach(input => input.readOnly = false);
                validateTotalWeight();
            }
        });
    }

    function validateTotalWeight() {
        if (useDefaultWeightsCheckbox && useDefaultWeightsCheckbox.checked) return;

        let total = 0;
        weightInputs.forEach(input => {
            total += parseInt(input.value) || 0;
        });

        totalWeightDisplay.textContent = total + '%';

        if (total !== 100) {
            weightErrorText.classList.remove('d-none');
            totalWeightDisplay.classList.add('text-danger');
            saveWeightsBtn.disabled = true;
        } else {
            weightErrorText.classList.add('d-none');
            totalWeightDisplay.classList.remove('text-danger');
            saveWeightsBtn.disabled = false;
        }
    }

    if (weightInputs.length) {
        weightInputs.forEach(input => {
            input.addEventListener('input', validateTotalWeight);
        });
    }

    const configureWeightsForm = document.getElementById('configureWeightsForm');
    if (configureWeightsForm) {
        configureWeightsForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const btn = document.getElementById('saveWeightsBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML =
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
            btn.disabled = true;

            const formData = new FormData(this);

            if (pageData.selectedSubjectId) {
                formData.append('subject_id', pageData.selectedSubjectId);
            }
            formData.append('is_default', useDefaultWeightsCheckbox.checked ? 1 : 0);

            fetch(pageData.updateWeightsUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Accept': 'application/json',
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.showToast(data.message, 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        window.showToast(data.message || 'An error occurred.', 'danger');
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    window.showToast('A network or server error occurred.', 'danger');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        });
    }
});
