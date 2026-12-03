{{-- Absenteeism analytics partial: partials/head-info. --}}
    @php
        $selectedGradeLabel = 'All Grade Levels';
        foreach ($gradeLevels as $gradeOption) {
            if ((int) $selectedGradeLevelId === (int) ($gradeOption['id'] ?? 0)) {
                $selectedGradeLabel = $gradeOption['label'] ?? $selectedGradeLabel;
                break;
            }
        }

        $selectedClassLabel = 'All Handled Classes';
        foreach ($classesForSelect as $classOption) {
            if ((int) $selectedClassId === (int) ($classOption['id'] ?? 0)) {
                $selectedClassLabel = $classOption['label'] ?? $selectedClassLabel;
                break;
            }
        }
    @endphp

    <div class="card shadow-sm analytics-hero mb-4">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>
                <p class="text-muted small mb-1">Teacher Analytics</p>
                <h5 class="analytics-hero-title mb-2">Absenteeism Analytics Overview</h5>
                <p class="text-muted mb-0">
                    Review attendance risk, engagement, and intervention priorities using your current class filters.
                </p>
            </div>
            <div class="d-flex flex-column justify-content-center">
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge rounded-pill text-bg-primary scope-pill">
                        <i class="fas fa-layer-group me-1" aria-hidden="true"></i> {{ $selectedGradeLabel }}
                    </span>
                    <span class="badge rounded-pill text-bg-light border text-dark scope-pill">
                        <i class="fas fa-users me-1" aria-hidden="true"></i> {{ $selectedClassLabel }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm filter-card">
                <div
                    class="card-header bg-white border-0 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="m-0 fw-bold">Filters</h6>
                        <p class="text-muted small mb-0">Apply grade/class scope and search once across all analytics
                            tables.</p>
                    </div>
                    <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-rotate-left me-1" aria-hidden="true"></i> Reset Filters
                    </button>
                </div>
                <div class="card-body pt-3">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label for="gradeSelector" class="form-label">Grade Level</label>
                            <select id="gradeSelector" class="form-select">
                                <option value="">All Grade Levels</option>
                                @foreach ($gradeLevels as $grade)
                                    <option value="{{ $grade['id'] }}"
                                        {{ (int) $selectedGradeLevelId === (int) $grade['id'] ? 'selected' : '' }}>
                                        {{ $grade['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label for="classSelector" class="form-label">Class/Section</label>
                            <select id="classSelector" class="form-select" {{ empty($classesForSelect) ? 'disabled' : '' }}>
                                <option value="">
                                    {{ empty($classesForSelect) ? 'Select grade level first' : 'All Classes in Grade' }}
                                </option>
                                @foreach ($classesForSelect as $class)
                                    <option value="{{ $class['id'] }}"
                                        {{ (int) $selectedClassId === (int) $class['id'] ? 'selected' : '' }}>
                                        {{ $class['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-12">
                            <label for="classSearch" class="form-label">Search Student</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search" aria-hidden="true"></i>
                                </span>
                                <input type="text" id="classSearch" class="form-control"
                                    placeholder="Search by name across visible tables...">
                                <button type="button" class="btn btn-outline-secondary" id="clearSearchBtn">Clear</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (!empty($analyticsServiceWarning))
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-warning mb-0" role="alert">
                    {{ $analyticsServiceWarning }}
                </div>
            </div>
        </div>
    @endif

    @if (!empty($analyticsAccessNotice) && ($analyticsScopeMode ?? null) !== 'none')
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info mb-0" role="alert">
                    {{ $analyticsAccessNotice }}
                </div>
            </div>
        </div>
    @endif

