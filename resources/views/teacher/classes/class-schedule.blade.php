{{-- Teacher class view partial: class-schedule. Included from teacher/classes/view.blade.php. --}}
        <!-- Class Schedule Table -->
        <div class="card shadow mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Class Schedule</h6>
                @if ($isAdviser)
                    @if ($isLowerGrade)
                        <span class="badge bg-info text-dark">Adviser Controls</span>
                    @endif
                @endif
            </div>
            <div class="card-body">
                @if ($isAdviser)
                    @if ($subjects->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-bordered schedule-table" width="100%">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Day(s)</th>
                                        <th>Time</th>
                                        <th>Teacher</th>
                                        <th class="text-center no-sort">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($subjects as $subject)
                                        @php
                                            $schedule = $class->schedules->firstWhere('subject_id', $subject->id);
                                            $assignedTeacher = $schedule?->teacher?->user;
                                            $dayNames = $schedule?->day_names ?? [];
                                            $sortTime = $schedule && $schedule->start_time && $schedule->start_time->format('H:i') !== '00:00'
                                                ? $schedule->start_time->format('H:i')
                                                : '24:00';
                                        @endphp
                                        <tr>
                                            <td>{{ $subject->name }}</td>
                                            <td>{{ $schedule?->day_names_label ?? 'Not Set' }}</td>
                                            <td data-order="{{ $sortTime }}">
                                                @if ($schedule)
                                                    @php
                                                        $startTimeDisplay =
                                                            $schedule->start_time &&
                                                            $schedule->start_time->format('H:i') !== '00:00'
                                                                ? $schedule->start_time->format('g:i A')
                                                                : null;
                                                        $endTimeDisplay =
                                                            $schedule->end_time &&
                                                            $schedule->end_time->format('H:i') !== '00:00'
                                                                ? $schedule->end_time->format('g:i A')
                                                                : null;
                                                    @endphp
                                                    @if ($startTimeDisplay && $endTimeDisplay)
                                                        {{ $startTimeDisplay }} - {{ $endTimeDisplay }}
                                                    @else
                                                        <span class="text-muted">Not Set</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($assignedTeacher)
                                                    {{ $assignedTeacher->first_name }} {{ $assignedTeacher->last_name }}
                                                    @if ($schedule?->teacher_id === $teacher->id)
                                                        <span class="badge bg-primary ms-2">You</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not Assigned</span>
                                                @endif
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="d-flex justify-content-center gap-2 align-items-center">
                                                    @if ($schedule)
                                                        @if ($class->schoolYear->is_active)
                                                            <button
                                                                class="btn btn-sm btn-outline-secondary edit-schedule-btn"
                                                                data-bs-toggle="modal" data-bs-target="#manageScheduleModal"
                                                                data-subject-id="{{ $subject->id }}"
                                                                data-subject-name="{{ $subject->name }}"
                                                                data-schedule-id="{{ $schedule->id }}"
                                                                data-days="{{ $dayNames ? implode(',', $dayNames) : '' }}"
                                                                data-start-time="{{ $schedule?->start_time?->format('H:i') }}"
                                                                data-end-time="{{ $schedule?->end_time?->format('H:i') }}"
                                                                data-teacher-id="{{ $schedule?->teacher_id ?? '' }}"
                                                                data-room="{{ $schedule?->room ?? '' }}"
                                                                data-is-lower-grade="{{ $isLowerGrade ? 'true' : 'false' }}">
                                                                Edit
                                                            </button>

                                                            @if (!$isLowerGrade)
                                                                <form
                                                                    action="{{ route('teacher.classes.schedule.destroy', ['class' => $class, 'schedule' => $schedule->id]) }}"
                                                                    method="POST" class="m-0"
                                                                    onsubmit="return confirm('This action cannot be undone. Confirm to delete Schedule?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button
                                                                        class="btn btn-sm btn-outline-danger">Remove</button>
                                                                </form>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">Locked</span>
                                                        @endif
                                                    @else
                                                        @if ($class->schoolYear->is_active)
                                                            @if (!$isLowerGrade)
                                                                <button class="btn btn-sm btn-primary assign-schedule-btn"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#manageScheduleModal"
                                                                    data-subject-id="{{ $subject->id }}"
                                                                    data-subject-name="{{ $subject->name }}">
                                                                    Assign Schedule
                                                                </button>
                                                            @else
                                                                <span class="text-muted"><em>Auto-assigned to
                                                                        adviser</em></span>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">No Schedule</span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">No subjects available for this grade level.</p>
                    @endif
                @else
                    @if ($class->schedules->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-bordered schedule-table" width="100%">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Day(s)</th>
                                        <th>Time</th>
                                        <th>Teacher</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($class->schedules as $schedule)
                                        @php
                                            $startTimeDisplay =
                                                $schedule->start_time && $schedule->start_time->format('H:i') !== '00:00'
                                                    ? $schedule->start_time->format('g:i A')
                                                    : null;
                                            $endTimeDisplay =
                                                $schedule->end_time && $schedule->end_time->format('H:i') !== '00:00'
                                                    ? $schedule->end_time->format('g:i A')
                                                    : null;
                                            $sortTime = $schedule->start_time && $schedule->start_time->format('H:i') !== '00:00'
                                                ? $schedule->start_time->format('H:i')
                                                : '24:00';
                                        @endphp
                                        <tr>
                                            <td>{{ $schedule->subject->name }}</td>
                                            <td>{{ $schedule->day_names_label }}</td>
                                            <td data-order="{{ $sortTime }}">
                                                @if ($startTimeDisplay && $endTimeDisplay)
                                                    {{ $startTimeDisplay }} - {{ $endTimeDisplay }}
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $schedule->teacher->user->first_name }}
                                                {{ $schedule->teacher->user->last_name }}
                                                @if ($schedule->teacher_id == $teacher->id)
                                                    <span class="badge bg-primary ms-2">You</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">No schedule has been set for this class.</p>
                    @endif
                @endif
            </div>
        </div>
