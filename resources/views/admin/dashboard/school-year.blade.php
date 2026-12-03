{{-- Admin dashboard: school-year section. Included from admin/dashboard.blade.php. --}}
<div class="row g-4 mb-4">
    <div class="col-12 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">School Year Management</h5>
                <button class="btn btn-sm btn-primary d-flex align-items-center" data-bs-toggle="modal"
                    data-bs-target="#addSchoolYearModal">
                    <i data-feather="plus" class="feather-sm me-1"></i> Add School Year
                </button>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card h-100 border-0 bg-soft-primary">
                            <div class="card-body">
                                @if ($activeSchoolYear)
                                    <h6 class="text-primary fw-bold">
                                        {{ ($viewSchoolYearId ?? null) ? 'Viewed School Year' : 'Current School Year' }}
                                    </h6>
                                    <h3 id="currentSchoolYear">{{ $activeSchoolYear->name }}</h3>
                                    <p class="mb-2">
                                        Status:
                                        @if (($viewSchoolYearId ?? null))
                                            <span class="badge bg-warning text-dark">Viewing (Admin Session)</span>
                                        @else
                                            <span class="badge bg-success">Active</span>
                                        @endif
                                    </p>
                                    <p class="mb-2">Duration:
                                        {{ \Carbon\Carbon::parse($activeSchoolYear->start_date)->format('F j, Y') }}
                                        -
                                        {{ \Carbon\Carbon::parse($activeSchoolYear->end_date)->format('F j, Y') }}
                                    </p>
                                    @php
                                        $currentQuarter = $activeSchoolYear
                                            ->quarters()
                                            ->where('start_date', '<=', now())
                                            ->where('end_date', '>=', now())
                                            ->first();
                                    @endphp
                                    @if ($currentQuarter)
                                        <p class="mb-0">
                                            <span class="badge bg-primary">{{ $currentQuarter->name }}</span>
                                            @if ($currentQuarter->daysRemaining() <= 14 && $currentQuarter->daysRemaining() >= 0)
                                                <small
                                                    class="text-warning ms-1">({{ $currentQuarter->daysRemaining() }}
                                                    days left)</small>
                                            @endif
                                        </p>
                                    @elseif ($activeSchoolYear->quarters()->count() === 0)
                                        <p class="mb-0">
                                            <button type="button" class="btn btn-sm btn-warning text-white"
                                                data-bs-toggle="modal"
                                                data-bs-target="#quartersModal{{ $activeSchoolYear->id }}">
                                                <i data-feather="alert-circle" class="feather-sm me-1"></i> Set Up
                                                Quarters
                                            </button>
                                        </p>
                                    @endif
                                @else
                                    <h6>No Active School Year</h6>
                                @endif

                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h6 class="fw-bold mb-3">School Year Timeline</h6>
                        <div class="position-relative" id="schoolYearTimeline" style="height: 100px;">
                            <div class="text-center py-2 d-none">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="schoolYearsTable">
                        <thead class="table-light">
                            <tr>
                                <th>School Year</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Quarters</th>
                                <th>Status</th>
                                <th>Promotion</th>
                                <th width="250">Action</th>
                            </tr>
                        </thead>
                        <tbody id="schoolYearTableBody">
                            @forelse ($schoolYears as $year)
                                {{-- The loop here ONLY contains the table row <tr> --}}
                                <tr>
                                    <td>{{ $year->name }}</td>
                                    <td>{{ \Carbon\Carbon::parse($year->start_date)->format('F j, Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($year->end_date)->format('F j, Y') }}</td>
                                    <td>
                                        @php
                                            $quartersQuery = $year->quarters();
                                            $quarterCount = $quartersQuery->count();
                                            $currentQuarter = $quartersQuery
                                                ->where('start_date', '<=', now())
                                                ->where('end_date', '>=', now())
                                                ->first();
                                        @endphp
                                        @if ($currentQuarter)
                                            <span class="badge bg-success">{{ $currentQuarter->quarter }}/4</span>
                                        @elseif ($quarterCount === 4)
                                            <span class="badge bg-success">4/4</span>
                                        @elseif ($quarterCount > 0)
                                            <span class="badge bg-warning">{{ $quarterCount }}/4</span>
                                        @else
                                            <span class="badge bg-secondary">Not Set</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($year->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @elseif (($viewSchoolYearId ?? null) === $year->id)
                                            <span class="badge bg-warning text-dark">Viewing (Admin)</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST"
                                            action="{{ route('admin.school-year.toggle-promotion', $year->id) }}"
                                            class="d-inline">
                                            @csrf
@if ($year->is_promotion_open)
<button type="submit" class="btn btn-sm btn-success"
data-bs-toggle="tooltip"
title="Promotion enrollment is OPEN. Teachers can now enroll returning students from this year into the next grade level. Click to close.">
<i data-feather="unlock" class="feather-sm me-1"></i> Open
</button>
@elseif ($year->canOpenPromotion())
<button type="submit" class="btn btn-sm btn-outline-warning"
data-bs-toggle="tooltip" title="Promotion enrollment is CLOSED. Click to open and allow teachers to promote returning students to the next grade level.&#10;&#10;Only available after school year ends ({{ $year->end_date->format('M d, Y') }}).&#10;&#10;Effects:&#10;- Teachers can see returning students from this year&#10;- Enrollment will advance students to next grade level&#10;- Student profiles auto-marked as 'promoted'&#10;&#10;Click to enable promotion enrollment">
<i data-feather="lock" class="feather-sm me-1"></i> Closed
</button>
@else
<span class="badge bg-light text-muted" data-bs-toggle="tooltip"
title="Promotion enrollment unavailable.&#10;&#10;This school year must end ({{ $year->end_date->format('M d, Y') }}) before promotion can be opened.&#10;&#10;Available {{ $year->end_date->diffForHumans() }}">
<i data-feather="clock" class="feather-sm me-1"></i> Not Yet
</span>
@endif
                                        </form>
                                    </td>
                                    <td>

                                        <a href="#" data-bs-toggle="modal"
                                            data-bs-target="#editSchoolYearModal{{ $year->id }}"
                                            class="btn btn-sm btn-primary">
                                            Edit
                                        </a>
                                        <button class="btn btn-sm btn-danger delete-year-btn" data-bs-toggle="modal"
                                            data-bs-target="#deleteSchoolYearModal"
                                            data-year-id="{{ $year->id }}">Delete</button>
                                        <button class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                                            data-bs-target="#quartersModal{{ $year->id }}"
                                            title="Manage Quarters">
                                            Quarters
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No school years found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

