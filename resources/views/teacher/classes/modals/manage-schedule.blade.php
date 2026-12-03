{{-- Teacher class view partial: modals/manage-schedule. Included from teacher/classes/view.blade.php. --}}
        @if ($isAdviser)
            <div class="modal fade" id="manageScheduleModal" tabindex="-1" aria-labelledby="manageScheduleModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="manageScheduleModalLabel">Assign Schedule</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form id="manageScheduleForm" action="{{ route('teacher.classes.schedule.store', $class) }}"
                            method="POST">
                            @csrf
                            <input type="hidden" name="schedule_id" id="schedule_id">
                            <input type="hidden" name="subject_id" id="schedule_subject_id">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="schedule_subject_name" class="form-label">Subject</label>
                                        <input type="text" class="form-control" id="schedule_subject_name" disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="schedule_teacher_id" class="form-label">Teacher <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" name="teacher_id" id="schedule_teacher_id" required>
                                            <option value="">-- Select a teacher --</option>
                                            @foreach ($assignableTeachers as $assignableTeacher)
                                                <option value="{{ $assignableTeacher->id }}">
                                                    @if ($assignableTeacher->user)
                                                        {{ $assignableTeacher->user->first_name }}
                                                        {{ $assignableTeacher->user->last_name }}
                                                    @else
                                                        Teacher #{{ $assignableTeacher->id }}
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label class="form-label mb-0">Day(s) of the Week <span
                                                class="text-danger">*</span></label>
                                        <button class="btn btn-link btn-sm p-0" type="button"
                                            data-day-toggle="#manageDaySelector" aria-expanded="false"
                                            aria-controls="manageDaySelector" data-hide-label="Hide days">
                                            Change days
                                        </button>
                                    </div>
                                    <p class="small text-muted mb-2">Defaults to Monday through Friday. Expand if you need
                                        to
                                        adjust.</p>
                                    <div id="manageDaySelector" class="day-selector d-none">
                                        <div class="d-flex flex-wrap gap-3">
                                            @foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day)
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input schedule-day-checkbox" type="checkbox"
                                                        name="day_of_week[]" value="{{ $day }}"
                                                        id="schedule_day_{{ $day }}">
                                                    <label class="form-check-label text-capitalize"
                                                        for="schedule_day_{{ $day }}">{{ $day }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="schedule_start_time" class="form-label">Start Time <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" name="start_time" id="schedule_start_time"
                                            required></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="schedule_end_time" class="form-label">End Time <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" name="end_time" id="schedule_end_time"
                                            required></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="schedule_room" class="form-label">Room (Optional)</label>
                                        <input type="text" class="form-control" name="room" id="schedule_room">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save Schedule</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
