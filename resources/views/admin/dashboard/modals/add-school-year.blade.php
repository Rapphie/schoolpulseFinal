{{-- Admin dashboard partial: modals/add-school-year. --}}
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
