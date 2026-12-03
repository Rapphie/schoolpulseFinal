{{-- Admin dashboard: recent-activities section. Included from admin/dashboard.blade.php. --}}
<!-- Recent Activities Section -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Recent Activities</h5>
                <div class="d-flex align-items-center">
                    <label for="activityTypeFilter" class="visually-hidden">Filter activities by type</label>
                    <select class="form-select form-select-sm" id="activityTypeFilter" style="width: auto;"
                        aria-label="Filter activities by type" title="Filter activities by type">
                        <option value="all">All Activities</option>
                        <option value="Enrollment">Enrollments</option>
                        <option value="Assessment">Assessments</option>
                        <option value="Absence">Absences</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="activitiesTable">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentActivities ?? [] as $activity)
                                <tr class="activity-row" data-type="{{ $activity['type'] ?? 'Other' }}">
                                    <td>
                                        @php
                                            $type = $activity['type'] ?? 'Other';
                                            $badgeClass = match ($type) {
                                                'Enrollment' => 'bg-primary',
                                                'Assessment' => 'bg-info',
                                                'Absence' => 'bg-warning text-dark',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $type }}</span>
                                    </td>
                                    <td>{{ $activity['description'] ?? 'No description' }}</td>
                                    <td>
                                        <small class="text-muted">
                                            {{ isset($activity['created_at']) ? $activity['created_at']->diffForHumans() : 'Recently' }}
                                        </small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No recent activities found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addSchoolYearModal" tabindex="-1" aria-labelledby="addSchoolYearModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addSchoolYearModalLabel">Add School Year</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="schoolYearForm" method="POST" action="{{ route('admin.school-year.store') }}">
                    @csrf
                    {{-- Hidden inputs for actual date values --}}
                    <input type="hidden" id="start_date" name="start_date" value="{{ old('start_date') }}">
                    <input type="hidden" id="end_date" name="end_date" value="{{ old('end_date') }}">

                    {{-- School Year Selection --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold">School Year</label>
                        <div class="d-flex align-items-center gap-2">
                            @php
                                $currentYear = (int) date('Y');
                                $yearRangeStart = $currentYear - 5;
                                $yearRangeEnd = $currentYear + 5;
                            @endphp
                            <select class="form-select" id="addStartYear" style="width: auto;">
                                @for ($y = $yearRangeStart; $y <= $yearRangeEnd; $y++)
                                    <option value="{{ $y }}" {{ $y == $currentYear ? 'selected' : '' }}>
                                        {{ $y }}</option>
                                @endfor
                            </select>
                            <span class="text-muted">—</span>
                            <select class="form-select" id="addEndYear" style="width: auto;" disabled>
                                @for ($y = $yearRangeStart + 1; $y <= $yearRangeEnd + 1; $y++)
                                    <option value="{{ $y }}"
                                        {{ $y == $currentYear + 1 ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-primary fs-6" id="addSchoolYearPreview">S.Y.
                                {{ $currentYear }}-{{ $currentYear + 1 }}</span>
                        </div>
                        @error('start_date')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        @error('end_date')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- School Year Period --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">School Year Period</label>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="addEnableCustomDates"
                                    role="switch">
                                <label class="form-check-label small text-muted" for="addEnableCustomDates">Customize
                                    dates</label>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="addStartMonth" class="form-label small text-muted">Start Month</label>
                                <select class="form-select" id="addStartMonth" disabled>
                                    <option value="1">January</option>
                                    <option value="2">February</option>
                                    <option value="3">March</option>
                                    <option value="4">April</option>
                                    <option value="5">May</option>
                                    <option value="6" selected>June</option>
                                    <option value="7">July</option>
                                    <option value="8">August</option>
                                    <option value="9">September</option>
                                    <option value="10">October</option>
                                    <option value="11">November</option>
                                    <option value="12">December</option>
                                </select>
                                <small class="text-muted">Defaults to June 1</small>
                            </div>
                            <div class="col-md-6">
                                <label for="addEndMonth" class="form-label small text-muted">End Month</label>
                                <select class="form-select" id="addEndMonth" disabled>
                                    <option value="1">January</option>
                                    <option value="2">February</option>
                                    <option value="3" selected>March</option>
                                    <option value="4">April</option>
                                    <option value="5">May</option>
                                    <option value="6">June</option>
                                    <option value="7">July</option>
                                    <option value="8">August</option>
                                    <option value="9">September</option>
                                    <option value="10">October</option>
                                    <option value="11">November</option>
                                    <option value="12">December</option>
                                </select>
                                <small class="text-muted">Defaults to March 31</small>
                            </div>
                        </div>
                        <div class="alert alert-light border mt-3 py-2 px-3">
                            <small>
                                <i data-feather="calendar" class="feather-sm me-1"></i>
                                <strong>Period:</strong> <span id="addDateRangePreview">June 1, {{ $currentYear }} —
                                    March 31, {{ $currentYear + 1 }}</span>
                            </small>
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="isCurrentYear" name="is_active"
                            value="1" {{ old('is_active') ? 'checked' : '' }}>
                        <label class="form-check-label" for="isCurrentYear">
                            Set as current school year
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="schoolYearForm" class="btn btn-primary"
                    id="saveSchoolYear">Save</button>
            </div>
        </div>
    </div>
</div>

@foreach ($schoolYears as $year)
    @php
        $yearStartDate = \Carbon\Carbon::parse($year->start_date);
        $yearEndDate = \Carbon\Carbon::parse($year->end_date);
        $editStartYear = $yearStartDate->year;
        $editEndYear = $yearEndDate->year;
        $editStartMonth = $yearStartDate->month;
        $editEndMonth = $yearEndDate->month;
        $currentYear = (int) date('Y');
        $yearRangeStart = $currentYear - 5;
        $yearRangeEnd = $currentYear + 5;
    @endphp
    <div class="modal fade text-left" id="editSchoolYearModal{{ $year->id }}" tabindex="-1" role="dialog"
        aria-labelledby="editSchoolYearModalLabel{{ $year->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSchoolYearModalLabel{{ $year->id }}">Edit School Year</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.school-year.update', $year->id) }}"
                    class="edit-school-year-form">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        {{-- Hidden inputs for actual date values --}}
                        <input type="hidden" class="edit-start-date" name="start_date"
                            value="{{ $yearStartDate->format('Y-m-d') }}">
                        <input type="hidden" class="edit-end-date" name="end_date"
                            value="{{ $yearEndDate->format('Y-m-d') }}">

                        {{-- School Year Selection --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">School Year</label>
                            <div class="d-flex align-items-center gap-2">
                                <select class="form-select edit-start-year" style="width: auto;"
                                    data-year-id="{{ $year->id }}">
                                    @for ($y = $yearRangeStart; $y <= $yearRangeEnd; $y++)
                                        <option value="{{ $y }}"
                                            {{ $y == $editStartYear ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                                <span class="text-muted">—</span>
                                <select class="form-select edit-end-year" style="width: auto;" disabled
                                    data-year-id="{{ $year->id }}">
                                    @for ($y = $yearRangeStart + 1; $y <= $yearRangeEnd + 1; $y++)
                                        <option value="{{ $y }}"
                                            {{ $y == $editEndYear ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-primary fs-6 edit-school-year-preview">S.Y.
                                    {{ $editStartYear }}-{{ $editEndYear }}</span>
                            </div>
                        </div>

                        {{-- School Year Period --}}
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">School Year Period</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input edit-enable-custom-dates" type="checkbox"
                                        id="editEnableCustomDates{{ $year->id }}" role="switch"
                                        data-year-id="{{ $year->id }}">
                                    <label class="form-check-label small text-muted"
                                        for="editEnableCustomDates{{ $year->id }}">Customize dates</label>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small text-muted">Start Month</label>
                                    <select class="form-select edit-start-month" disabled
                                        data-year-id="{{ $year->id }}">
                                        <option value="1" {{ $editStartMonth == 1 ? 'selected' : '' }}>January
                                        </option>
                                        <option value="2" {{ $editStartMonth == 2 ? 'selected' : '' }}>February
                                        </option>
                                        <option value="3" {{ $editStartMonth == 3 ? 'selected' : '' }}>March
                                        </option>
                                        <option value="4" {{ $editStartMonth == 4 ? 'selected' : '' }}>April
                                        </option>
                                        <option value="5" {{ $editStartMonth == 5 ? 'selected' : '' }}>May
                                        </option>
                                        <option value="6" {{ $editStartMonth == 6 ? 'selected' : '' }}>June
                                        </option>
                                        <option value="7" {{ $editStartMonth == 7 ? 'selected' : '' }}>July
                                        </option>
                                        <option value="8" {{ $editStartMonth == 8 ? 'selected' : '' }}>August
                                        </option>
                                        <option value="9" {{ $editStartMonth == 9 ? 'selected' : '' }}>September
                                        </option>
                                        <option value="10" {{ $editStartMonth == 10 ? 'selected' : '' }}>October
                                        </option>
                                        <option value="11" {{ $editStartMonth == 11 ? 'selected' : '' }}>November
                                        </option>
                                        <option value="12" {{ $editStartMonth == 12 ? 'selected' : '' }}>December
                                        </option>
                                    </select>
                                    <small class="text-muted">Defaults to June 1</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small text-muted">End Month</label>
                                    <select class="form-select edit-end-month" disabled
                                        data-year-id="{{ $year->id }}">
                                        <option value="1" {{ $editEndMonth == 1 ? 'selected' : '' }}>January
                                        </option>
                                        <option value="2" {{ $editEndMonth == 2 ? 'selected' : '' }}>February
                                        </option>
                                        <option value="3" {{ $editEndMonth == 3 ? 'selected' : '' }}>March
                                        </option>
                                        <option value="4" {{ $editEndMonth == 4 ? 'selected' : '' }}>April
                                        </option>
                                        <option value="5" {{ $editEndMonth == 5 ? 'selected' : '' }}>May
                                        </option>
                                        <option value="6" {{ $editEndMonth == 6 ? 'selected' : '' }}>June
                                        </option>
                                        <option value="7" {{ $editEndMonth == 7 ? 'selected' : '' }}>July
                                        </option>
                                        <option value="8" {{ $editEndMonth == 8 ? 'selected' : '' }}>August
                                        </option>
                                        <option value="9" {{ $editEndMonth == 9 ? 'selected' : '' }}>September
                                        </option>
                                        <option value="10" {{ $editEndMonth == 10 ? 'selected' : '' }}>October
                                        </option>
                                        <option value="11" {{ $editEndMonth == 11 ? 'selected' : '' }}>November
                                        </option>
                                        <option value="12" {{ $editEndMonth == 12 ? 'selected' : '' }}>December
                                        </option>
                                    </select>
                                    <small class="text-muted">Defaults to March 31</small>
                                </div>
                            </div>
                            <div class="alert alert-light border mt-3 py-2 px-3">
                                <small>
                                    <i data-feather="calendar" class="feather-sm me-1"></i>
                                    <strong>Period:</strong> <span
                                        class="edit-date-range-preview">{{ $yearStartDate->format('F j, Y') }} —
                                        {{ $yearEndDate->format('F j, Y') }}</span>
                                </small>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input edit-set-active-checkbox" type="checkbox"
                                id="editIsCurrentYear{{ $year->id }}" name="is_active"
                                data-year-id="{{ $year->id }}" data-year-name="{{ $year->name }}"
                                {{ $year->is_active ? 'checked' : '' }}>
                            <label class="form-check-label" for="editIsCurrentYear{{ $year->id }}">
                                Set as current school year
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Quarters Modal for this school year --}}
    <div class="modal fade" id="quartersModal{{ $year->id }}" tabindex="-1"
        aria-labelledby="quartersModalLabel{{ $year->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="quartersModalLabel{{ $year->id }}">Manage Quarters</h5>
                        <small class="text-muted">{{ $year->name }}
                            ({{ \Carbon\Carbon::parse($year->start_date)->format('M d, Y') }} -
                            {{ \Carbon\Carbon::parse($year->end_date)->format('M d, Y') }})</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @php
                        $quarters = $year->quarters()->orderBy('quarter')->get();
                        $quarterNames = \App\Models\SchoolYearQuarter::QUARTER_NAMES;
                    @endphp

                    {{-- Current Quarter Info --}}
                    @php $activeQuarter = $quarters->first(fn($q) => $q->isCurrent()); @endphp
                    @if ($activeQuarter)
                        <div
                            class="alert {{ $activeQuarter->is_manually_set_active ? 'alert-warning' : 'alert-info' }} py-2 d-flex align-items-center mb-3">
                            <i data-feather="{{ $activeQuarter->is_manually_set_active ? 'alert-triangle' : 'info' }}"
                                class="feather-sm me-2"></i>
                            <small>
                                <strong>Current:</strong> {{ $activeQuarter->name }}
                                @if ($activeQuarter->is_manually_set_active)
                                    <span class="badge bg-warning text-dark ms-1">Manual Override</span>
                                @endif
                                @if ($activeQuarter->daysRemaining() >= 0)
                                    ({{ $activeQuarter->daysRemaining() }} days left)
                                @endif
                            </small>
                        </div>
                    @endif

                    {{-- Quarter Cards --}}
                    @if ($quarters->count() > 0)
                        <div class="row g-3">
                            @foreach ($quarters as $quarter)
                                <div class="col-md-6">
                                    <div
                                        class="card h-100 {{ $quarter->isCurrent() ? 'border-primary border-2' : '' }}">
                                        <div
                                            class="card-header py-2 d-flex justify-content-between align-items-center {{ $quarter->isCurrent() ? ($quarter->is_manually_set_active ? 'bg-primary text-white' : 'bg-success text-white') : 'bg-light' }}">
                                            <strong>{{ $quarter->name }}</strong>
                                            <span
                                                class="badge {{ $quarter->status_badge_class }}">{{ $quarter->status }}</span>
                                        </div>
                                        <div class="card-body py-2">
                                            <div class="row small">
                                                <div class="col-6">
                                                    <span class="text-muted">Start:</span><br>
                                                    {{ \Carbon\Carbon::parse($quarter->start_date)->format('M d, Y') }}
                                                </div>
                                                <div class="col-6">
                                                    <span class="text-muted">End:</span><br>
                                                    {{ \Carbon\Carbon::parse($quarter->end_date)->format('M d, Y') }}
                                                </div>
                                            </div>
                                            @if ($quarter->grade_submission_deadline)
                                                <div class="small mt-2">
                                                    <span class="text-muted">Grade Deadline:</span>
                                                    <span
                                                        class="{{ $quarter->isSubmissionDeadlinePassed() ? 'text-danger' : '' }}">
                                                        {{ \Carbon\Carbon::parse($quarter->grade_submission_deadline)->format('M d, Y') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="card-footer bg-transparent py-2 d-flex gap-1">
                                            @if ($quarter->is_manually_set_active)
                                                <form
                                                    action="{{ route('admin.school-year.quarters.unset-active', [$year, $quarter]) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm('Remove manual override for {{ $quarter->name }}? The system will revert to date-based quarter detection.')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary"
                                                        title="Remove Manual Override (revert to date-based)">
                                                        <i data-feather="rotate-ccw" class="feather-sm"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    action="{{ route('admin.school-year.quarters.set-active', [$year, $quarter]) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm('WARNING: Setting {{ $quarter->name }} as the active quarter will:\n\n• Override automatic date-based detection\n• Work only when {{ $year->name }} is the current active school year\n• Affect grades, attendance, and enrollment system-wide\n\nAre you sure you want to proceed?')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success"
                                                        title="Set Active Quarter">
                                                        <i data-feather="check-circle" class="feather-sm"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary flex-grow-1 edit-quarter-btn"
                                                data-quarter-id="{{ $quarter->id }}"
                                                data-school-year-id="{{ $year->id }}"
                                                data-quarter-name="{{ $quarter->name }}"
                                                data-start-date="{{ \Carbon\Carbon::parse($quarter->start_date)->format('Y-m-d') }}"
                                                data-end-date="{{ \Carbon\Carbon::parse($quarter->end_date)->format('Y-m-d') }}"
                                                data-deadline="{{ $quarter->grade_submission_deadline ? \Carbon\Carbon::parse($quarter->grade_submission_deadline)->format('Y-m-d') : '' }}"
                                                data-is-locked="{{ $quarter->is_locked ? '1' : '0' }}"
                                                data-school-year-active="{{ $year->is_active ? '1' : '0' }}">
                                                <i data-feather="edit-2" class="feather-sm"></i>
                                            </button>
                                            @php
                                                $quarterLockContext = $quarterLockContexts[$year->id] ?? null;
                                                $quarterLockInfo = $quarterLockContext['quarterLocks'][(int) $quarter->quarter] ?? null;
                                                $isExplicitlyLocked = $quarterLockInfo['is_explicitly_locked'] ?? ($quarter->is_locked === true);
                                                $isExplicitlyUnlocked = $quarterLockInfo['is_explicitly_unlocked'] ?? ($quarter->is_locked === false);
                                                $isEffectivelyLocked = $quarterLockInfo['is_locked'] ?? ($quarter->is_locked === true || ($quarter->hasEnded() && $quarter->is_locked !== false));
                                                $lockReasonLabel = $quarterLockInfo['lock_reason_label'] ?? null;

                                                if ($isExplicitlyLocked) {
                                                    $toggleTooltip = 'Click to unlock (Locked by Admin)';
                                                } elseif ($isExplicitlyUnlocked) {
                                                    $toggleTooltip = 'Click to lock (Explicitly unlocked, overrides auto-lock)';
                                                } elseif ($isEffectivelyLocked) {
                                                    $toggleTooltip = 'Click to unlock (' . ($lockReasonLabel ?? 'Quarter Ended') . ')';
                                                } else {
                                                    $toggleTooltip = 'Click to lock';
                                                }
                                            @endphp
                                            @if ($year->is_active)
                                                <form
                                                    action="{{ route('admin.school-year.quarters.toggle-lock', [$year, $quarter]) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit"
                                                        class="btn btn-sm {{ $isExplicitlyLocked ? 'btn-warning' : ($isExplicitlyUnlocked ? 'btn-outline-success' : ($isEffectivelyLocked ? 'btn-secondary' : 'btn-outline-secondary')) }}"
                                                        title="{{ $toggleTooltip }}">
                                                        <i data-feather="{{ $isEffectivelyLocked ? 'lock' : 'unlock' }}"
                                                            class="feather-sm"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                    title="Locking is only available for the active school year.">
                                                    <i data-feather="{{ $isEffectivelyLocked ? 'lock' : 'unlock' }}" class="feather-sm"></i>
                                                </button>
                                            @endif
                                            <form
                                                action="{{ route('admin.school-year.quarters.destroy', [$year, $quarter]) }}"
                                                method="POST" class="d-inline"
                                                onsubmit="return confirm('Delete this quarter?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i data-feather="trash-2" class="feather-sm"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i data-feather="calendar" style="width: 40px; height: 40px;"
                                class="text-muted mb-2"></i>
                            <p class="text-muted mb-0">No quarters configured yet.</p>
                        </div>
                    @endif

                    {{-- Add Quarter Form (collapsible) --}}
                    @if ($quarters->count() < 4)
                        <hr class="my-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="small">Add Quarter</strong>
                            @if ($quarters->count() === 0)
                                <form action="{{ route('admin.school-year.quarters.auto-generate', $year) }}"
                                    method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                        onclick="return confirm('Auto-generate all 4 quarters with equal duration?')">
                                        <i data-feather="zap" class="feather-sm me-1"></i> Auto-Generate
                                    </button>
                                </form>
                            @endif
                        </div>
                        <form action="{{ route('admin.school-year.quarters.store', $year) }}" method="POST">
                            @csrf
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <select class="form-select form-select-sm" name="quarter" required>
                                        <option value="">Quarter</option>
                                        @foreach ($quarterNames as $num => $name)
                                            @if (!$quarters->contains('quarter', $num))
                                                <option value="{{ $num }}">Q{{ $num }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <div class="input-group input-group-sm">
                                        <input type="date" class="form-control form-control-sm" name="start_date"
                                            id="quarterStartDate{{ $year->id }}"
                                            min="{{ \Carbon\Carbon::parse($year->start_date)->format('Y-m-d') }}"
                                            max="{{ \Carbon\Carbon::parse($year->end_date)->format('Y-m-d') }}"
                                            placeholder="Start" required>
                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                            onclick="document.getElementById('quarterStartDate{{ $year->id }}').value = new Date().toISOString().split('T')[0]"
                                            title="Set to today">Today</button>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="input-group input-group-sm">
                                        <input type="date" class="form-control form-control-sm" name="end_date"
                                            id="quarterEndDate{{ $year->id }}"
                                            min="{{ \Carbon\Carbon::parse($year->start_date)->format('Y-m-d') }}"
                                            max="{{ \Carbon\Carbon::parse($year->end_date)->format('Y-m-d') }}"
                                            placeholder="End" required>
                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                            onclick="document.getElementById('quarterEndDate{{ $year->id }}').value = new Date().toISOString().split('T')[0]"
                                            title="Set to today">Today</button>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">
                                        <i data-feather="plus" class="feather-sm"></i> Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Edit Quarter Modal (shared) --}}
<div class="modal fade" id="editQuarterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editQuarterForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit <span id="editQuarterName">Quarter</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Start Date</label>
                        <div class="input-group">
                            <input type="date" class="form-control" name="start_date" id="editQuarterStartDate"
                                required>
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="document.getElementById('editQuarterStartDate').value = new Date().toISOString().split('T')[0]"
                                title="Set to today">Today</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">End Date</label>
                        <div class="input-group">
                            <input type="date" class="form-control" name="end_date" id="editQuarterEndDate"
                                required>
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="document.getElementById('editQuarterEndDate').value = new Date().toISOString().split('T')[0]"
                                title="Set to today">Today</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Grade Submission Deadline <small
                                class="text-muted">(optional)</small></label>
                        <div class="input-group">
                            <input type="date" class="form-control" name="grade_submission_deadline"
                                id="editQuarterDeadline">
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="document.getElementById('editQuarterDeadline').value = new Date().toISOString().split('T')[0]"
                                title="Set to today">Today</button>
                            <button class="btn btn-outline-secondary" type="button" id="editQuarterClearDeadline"
                                title="Clear deadline">Clear</button>
                        </div>
                        <small class="text-muted">Teachers must submit grades before this date.</small>
                    </div>
                    <div id="editQuarterLockControls" class="form-check">
                        <input type="hidden" name="is_locked" id="editQuarterLockedHidden" value="0">
                        <input class="form-check-input" type="checkbox" name="is_locked" id="editQuarterLocked" value="1">
                        <label class="form-check-label" for="editQuarterLocked">
                            Lock quarter (prevents grade/attendance modifications)
                        </label>
                    </div>
                    <small id="editQuarterLockHint" class="text-muted d-none">Locking is only available for the active school year.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="schoolYearModeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">School Year Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    You selected <strong id="schoolYearModeName">this school year</strong>.
                </p>
                <div class="alert alert-warning mb-3">
                    Setting a school year as active affects all users (admin, teachers, and guardians).
                </div>
                <p class="mb-3">
                    Use <strong>View</strong> if you only want to browse this school year in your admin session
                    without changing the global active school year.
                </p>
                <div class="border rounded p-3 bg-light">
                    <label for="setActiveConfirmationInput" class="form-label mb-1">
                        Type <strong>CONFIRM</strong> to enable Set Active:
                    </label>
                    <input type="text" class="form-control" id="setActiveConfirmationInput"
                        placeholder="Type CONFIRM">
                    <small class="text-muted">Exact value required: CONFIRM</small>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <form id="viewSchoolYearForm" method="POST" action="" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        View Only (Admin Session)
                    </button>
                </form>
                <form id="setActiveSchoolYearForm" method="POST" action="" class="m-0">
                    @csrf
                    <input type="hidden" name="confirmation" id="setActiveConfirmationHidden" value="">
                    <button type="submit" class="btn btn-danger" id="confirmSetActiveBtn" disabled>
                        Set Active For All Users
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteSchoolYearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this school year? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteSchoolYearForm" method="POST" action="" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
