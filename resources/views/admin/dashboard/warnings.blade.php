{{-- Admin dashboard: warnings section. Included from admin/dashboard.blade.php. --}}
{{-- School Year Warnings Section --}}
@php
    $warnings = [];
    $today = \Carbon\Carbon::today();

    // Check if no school year exists
    if ($schoolYears->isEmpty()) {
        $warnings[] = [
            'type' => 'danger',
            'icon' => 'alert-circle',
            'title' => 'No School Year Setup',
            'message' => 'There are no school years configured in the system. Please add a school year to begin.',
            'action' => 'addSchoolYearModal',
            'actionText' => 'Add School Year',
        ];
    } else {
        // Check if no real globally active school year
        if (!$realActiveSchoolYear || !$realActiveSchoolYear->is_active) {
            $warnings[] = [
                'type' => 'warning',
                'icon' => 'alert-triangle',
                'title' => 'No Active School Year',
                'message' =>
                    'No school year is currently set as active. Please activate a school year to enable full system functionality.',
                'action' => null,
                'actionText' => null,
            ];
        } elseif (($viewSchoolYearId ?? null) && $activeSchoolYear && $realActiveSchoolYear && $activeSchoolYear->id !== $realActiveSchoolYear->id) {
            $warnings[] = [
                'type' => 'info',
                'icon' => 'eye',
                'title' => 'Admin View Mode Enabled',
                'message' =>
                    "You are viewing \"{$activeSchoolYear->name}\" for this session only. The real active school year for all users remains \"{$realActiveSchoolYear->name}\".",
                'action' => null,
                'actionText' => null,
            ];
        } elseif ($activeSchoolYear) {
            // Check if active school year is not within current date range
            $isWithinDateRange = $today->between($activeSchoolYear->start_date, $activeSchoolYear->end_date);

            if (!$isWithinDateRange) {
                if ($today->lt($activeSchoolYear->start_date)) {
                    $daysUntilStart = $today->diffInDays($activeSchoolYear->start_date);
                    $warnings[] = [
                        'type' => 'info',
                        'icon' => 'clock',
                        'title' => 'School Year Not Yet Started',
                        'message' =>
                            "The active school year \"{$activeSchoolYear->name}\" hasn't started yet. It begins on " .
                            $activeSchoolYear->start_date->format('F j, Y') .
                            " ({$daysUntilStart} days from now).",
                        'action' => null,
                        'actionText' => null,
                    ];
                } else {
                    $daysPastEnd = $today->diffInDays($activeSchoolYear->end_date);
                    $warnings[] = [
                        'type' => 'danger',
                        'icon' => 'alert-octagon',
                        'title' => 'School Year Has Ended',
                        'message' =>
                            "The active school year \"{$activeSchoolYear->name}\" ended on " .
                            $activeSchoolYear->end_date->format('F j, Y') .
                            " ({$daysPastEnd} days ago). Please set up a new school year or update the current one.",
                        'action' => 'addSchoolYearModal',
                        'actionText' => 'Add New School Year',
                    ];
                }
            } else {
                // Check if school year is ending soon (within 30 days)
                $daysUntilEnd = $today->diffInDays($activeSchoolYear->end_date, false);
                if ($daysUntilEnd >= 0 && $daysUntilEnd <= 30) {
                    $warnings[] = [
                        'type' => 'warning',
                        'icon' => 'calendar',
                        'title' => 'School Year Ending Soon',
                        'message' =>
                            "The current school year \"{$activeSchoolYear->name}\" will end on " .
                            $activeSchoolYear->end_date->format('F j, Y') .
                            ". Only {$daysUntilEnd} days remaining. Consider preparing for the next school year.",
                        'action' => 'addSchoolYearModal',
                        'actionText' => 'Prepare Next School Year',
                    ];
                }
            }

            // Check if no quarters are set up
            $quartersCount = $activeSchoolYear->quarters()->count();
            if ($quartersCount === 0) {
                $warnings[] = [
                    'type' => 'warning',
                    'icon' => 'layers',
                    'title' => 'No Quarters Configured',
                    'message' => "The active school year \"{$activeSchoolYear->name}\" has no quarters set up. Quarter configuration is required for grade management.",
                    'action' => 'quartersModal' . $activeSchoolYear->id,
                    'actionText' => 'Set Up Quarters',
                ];
            } else {
                // Check current quarter status
                $currentQuarter = $activeSchoolYear
                    ->quarters()
                    ->where('start_date', '<=', $today)
                    ->where('end_date', '>=', $today)
                    ->first();

                if ($currentQuarter) {
                    // Check if quarter is ending soon (within 14 days)
                    $quarterDaysRemaining = $currentQuarter->daysRemaining();
                    if ($quarterDaysRemaining >= 0 && $quarterDaysRemaining <= 14) {
                        $warnings[] = [
                            'type' => 'warning',
                            'icon' => 'clock',
                            'title' => 'Quarter Ending Soon',
                            'message' =>
                                "{$currentQuarter->name} will end on " .
                                $currentQuarter->end_date->format('F j, Y') .
                                ". Only {$quarterDaysRemaining} days remaining. Ensure all grades are submitted before the deadline.",
                            'action' => null,
                            'actionText' => null,
                        ];
                    }

                    // Check if grade submission deadline is approaching
                    if ($currentQuarter->grade_submission_deadline) {
                        $daysUntilDeadline = $currentQuarter->daysUntilDeadline();
                        if ($daysUntilDeadline !== null && $daysUntilDeadline >= 0 && $daysUntilDeadline <= 7) {
                            $warnings[] = [
                                'type' => 'warning',
                                'icon' => 'edit-3',
                                'title' => 'Grade Submission Deadline Approaching',
                                'message' =>
                                    "The grade submission deadline for {$currentQuarter->name} is on " .
                                    $currentQuarter->grade_submission_deadline->format('F j, Y') .
                                    ". Only {$daysUntilDeadline} days remaining.",
                                'action' => null,
                                'actionText' => null,
                            ];
                        } elseif ($daysUntilDeadline !== null && $daysUntilDeadline < 0) {
                            $daysPassed = abs($daysUntilDeadline);
                            $warnings[] = [
                                'type' => 'danger',
                                'icon' => 'alert-circle',
                                'title' => 'Grade Submission Deadline Passed',
                                'message' =>
                                    "The grade submission deadline for {$currentQuarter->name} was " .
                                    $currentQuarter->grade_submission_deadline->format('F j, Y') .
                                    " ({$daysPassed} days ago).",
                                'action' => null,
                                'actionText' => null,
                            ];
                        }
                    }
                } else {
                    // No current quarter - check if we're between quarters or before/after all quarters
            $nextQuarter = $activeSchoolYear
                ->quarters()
                ->where('start_date', '>', $today)
                ->orderBy('start_date', 'asc')
                ->first();

            $lastQuarter = $activeSchoolYear
                ->quarters()
                ->where('end_date', '<', $today)
                ->orderBy('end_date', 'desc')
                ->first();

            if ($nextQuarter && $lastQuarter) {
                // Between quarters
                $daysUntilNextQuarter = $today->diffInDays($nextQuarter->start_date);
                $warnings[] = [
                    'type' => 'info',
                    'icon' => 'pause-circle',
                    'title' => 'Between Quarters',
                    'message' =>
                        "{$lastQuarter->name} has ended. {$nextQuarter->name} will begin on " .
                        $nextQuarter->start_date->format('F j, Y') .
                        " ({$daysUntilNextQuarter} days from now).",
                    'action' => null,
                    'actionText' => null,
                ];
            } elseif ($lastQuarter && !$nextQuarter) {
                // All quarters have ended
                $warnings[] = [
                    'type' => 'warning',
                    'icon' => 'check-square',
                    'title' => 'All Quarters Completed',
                    'message' =>
                        "All quarters for the current school year have ended. The last quarter ({$lastQuarter->name}) ended on " .
                        $lastQuarter->end_date->format('F j, Y') .
                        '.',
                    'action' => null,
                    'actionText' => null,
                ];
            }
        }

        // Check if quarters are incomplete (less than 4)
        if ($quartersCount > 0 && $quartersCount < 4) {
            $warnings[] = [
                'type' => 'info',
                'icon' => 'info',
                'title' => 'Incomplete Quarter Setup',
                'message' => "Only {$quartersCount} out of 4 quarters are configured for the current school year. Consider adding the remaining quarters.",
                'action' => 'quartersModal' . $activeSchoolYear->id,
                'actionText' => 'Manage Quarters',
                    ];
                }
            }
        }
    }
@endphp

@if (count($warnings) > 0)
    <div class="row mb-4">
        <div class="col-12">
            @foreach ($warnings as $warning)
                <div class="alert alert-{{ $warning['type'] }} alert-dismissible fade show d-flex align-items-start shadow-sm mb-3"
                    role="alert">
                    <i data-feather="{{ $warning['icon'] }}" class="me-3 flex-shrink-0"
                        style="width: 24px; height: 24px;"></i>
                    <div class="flex-grow-1">
                        <strong>{{ $warning['title'] }}</strong>
                        <p class="mb-0 mt-1">{{ $warning['message'] }}</p>
                    </div>
                    @if ($warning['action'])
                        <button type="button" class="btn btn-sm btn-{{ $warning['type'] }} ms-3 flex-shrink-0"
                            data-bs-toggle="modal" data-bs-target="#{{ $warning['action'] }}">
                            {{ $warning['actionText'] }}
                        </button>
                    @endif
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endforeach
        </div>
    </div>
@endif
