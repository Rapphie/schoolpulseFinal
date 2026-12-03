{{-- Admin dashboard: charts-and-actions section. Included from admin/dashboard.blade.php. --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Student Enrollment Trends</h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-soft-primary text-primary">Total: <span
                            id="totalEnrollment">{{ number_format($enrolledStudents) }}</span></span>
                </div>
            </div>
            <div class="card-body">
                <div id="enrollmentChart" style="height: 300px;">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-3 flex-wrap">
                    <div class="small text-muted">Enrollment trends across school years</div>
                    <div class="d-flex gap-3 flex-wrap" id="enrollmentLegend">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                            <span class="small">Active</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <div class="bg-warning rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                            <span class="small">Transferee</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <div class="bg-success rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                            <span class="small">Graduated</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <div class="bg-danger rounded-circle me-1" style="width: 10px; height: 10px;"></div>
                            <span class="small">Dropped</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0 fw-bold">Grade-Level Distribution</h5>
            </div>
            <div class="card-body">
                <div id="classDistributionChart" style="height: 300px;">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0 fw-bold">Attendance Trend (Last 14 Days)</h5>
            </div>
            <div class="card-body">
                <div id="attendanceTrendChart" style="height: 250px;">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0 fw-bold">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('admin.sections.index') }}"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-between">
                        <span><i data-feather="users" class="feather-sm me-2"></i>Manage Classes</span>
                        <i data-feather="chevron-right" class="feather-sm"></i>
                    </a>
                    <a href="{{ route('admin.teachers.index') }}"
                        class="btn btn-outline-success btn-sm d-flex align-items-center justify-content-between">
                        <span><i data-feather="user-check" class="feather-sm me-2"></i>Manage Teachers</span>
                        <i data-feather="chevron-right" class="feather-sm"></i>
                    </a>
                    <a href="{{ route('admin.subjects.index') }}"
                        class="btn btn-outline-warning btn-sm d-flex align-items-center justify-content-between">
                        <span><i data-feather="book-open" class="feather-sm me-2"></i>Manage Subjects</span>
                        <i data-feather="chevron-right" class="feather-sm"></i>
                    </a>
                    <a href="{{ route('admin.reports.attendance') }}"
                        class="btn btn-outline-info btn-sm d-flex align-items-center justify-content-between">
                        <span><i data-feather="calendar" class="feather-sm me-2"></i>Attendance Report</span>
                        <i data-feather="chevron-right" class="feather-sm"></i>
                    </a>
                    <a href="{{ route('admin.reports.enrollees') }}"
                        class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-between">
                        <span><i data-feather="file-text" class="feather-sm me-2"></i>Enrollment Report</span>
                        <i data-feather="chevron-right" class="feather-sm"></i>
                    </a>
                    @if (isset($pendingAdmissions) && $pendingAdmissions > 0)
                        <a href="{{ route('admin.sections.index') }}"
                            class="btn btn-outline-danger btn-sm d-flex align-items-center justify-content-between">
                            <span><i data-feather="alert-circle" class="feather-sm me-2"></i>Pending
                                Enrollments</span>
                            <span class="badge bg-danger">{{ $pendingAdmissions }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
