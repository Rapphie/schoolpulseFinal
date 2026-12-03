@extends('base')

@section('title', 'Edit Schedule')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Schedules</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit Schedule</li>
                </ol>
            </nav>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Update Schedule Entry</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.schedules.update', $schedule) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="grade_level_id" class="form-label">1. Select Grade Level <span class="text-danger">*</span></label>
                            <select class="form-select" id="grade_level_id" required>
                                <option value="">-- Select a grade level --</option>
                                @foreach ($gradeLevels as $grade)
                                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="class_id" class="form-label">2. Select Class <span class="text-danger">*</span></label>
                            <select class="form-select" id="class_id" name="class_id" required disabled>
                                <option value="">-- Select a grade level first --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="subject_id" class="form-label">3. Select Subject <span class="text-danger">*</span></label>
                            <select class="form-select" id="subject_id" name="subject_id" required disabled>
                                <option value="">-- Select a grade level first --</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="teacher_id" class="form-label">4. Assign Teacher <span class="text-danger">*</span></label>
                            <select class="form-select" id="teacher_id" name="teacher_id">
                                <option value="">-- Select a teacher --</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" {{ $schedule->teacher_id == $teacher->id ? 'selected' : '' }}>
                                        {{ optional($teacher->user)->first_name ? optional($teacher->user)->first_name . ' ' . optional($teacher->user)->last_name : 'Teacher #' . $teacher->id }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @php
                        $selectedDays = collect($schedule->day_of_week ?? [])->map(fn($day) => strtolower((string) $day))->all();
                    @endphp

                    <div class="mb-3">
                        <label class="form-label">5. Day(s) of the Week <span class="text-danger">*</span></label>
                        <div>
                            @foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="day_of_week[]" value="{{ $day }}"
                                        id="day_{{ $day }}" {{ in_array($day, $selectedDays, true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="day_{{ $day }}">{{ ucfirst($day) }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                            <select class="form-select" id="start_time" name="start_time" required></select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                            <select class="form-select" id="end_time" name="end_time" required></select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="room" class="form-label">Room (Optional)</label>
                            <input type="text" class="form-control" id="room" name="room" value="{{ $schedule->room }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $schedulesEditPageData = [
            'classes' => $classes->values(),
            'subjects' => $subjects->values(),
            'schedule' => [
                'class_id' => $schedule->class_id,
                'subject_id' => $schedule->subject_id,
                'start_time' => optional($schedule->start_time)->format('H:i:s'),
                'end_time' => optional($schedule->end_time)->format('H:i:s'),
            ],
        ];
    @endphp
    <script type="application/json" id="schedules-edit-page-data">@json($schedulesEditPageData)</script>
    @vite('resources/js/pages/admin/schedules-edit.js')
@endpush
