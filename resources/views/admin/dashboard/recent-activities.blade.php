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

    @include('admin.dashboard.modals/add-school-year')

    @include('admin.dashboard.modals/school-year-management')

    @include('admin.dashboard.modals/delete-school-year')
