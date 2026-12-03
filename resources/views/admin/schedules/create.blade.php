@extends('base')

@section('title', 'Add New Schedule')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Schedules</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Add New Schedule</li>
                </ol>
            </nav>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Create New Schedule Entry</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.schedules.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="grade_level_id" class="form-label">1. Select Grade Level <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="grade_level_id" name="grade_level_id" required>
                                <option value="">-- Select a grade level --</option>
                                @foreach ($gradeLevels as $grade)
                                    <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="class_id" class="form-label">2. Select Class <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="class_id" name="class_id" required>
                                <option value="">-- Select a grade level first --</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="subject_id" class="form-label">3. Select Subject <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">-- Select a grade level first --</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="teacher_id" class="form-label">4. Assign Teacher <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" name="teacher_id" required>
                                <option value="">-- Select a teacher --</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->user->first_name }}
                                        {{ $teacher->user->last_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">5. Day(s) of the Week <span class="text-danger">*</span></label>
                        <div>
                            @foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="day_of_week[]"
                                        value="{{ $day }}" id="day_{{ $day }}">
                                    <label class="form-check-label"
                                        for="day_{{ $day }}">{{ ucfirst($day) }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                            <select class="form-select" name="start_time" id="start_time" required></select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                            <select class="form-select" name="end_time" id="end_time" required></select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="room" class="form-label">Room (Optional)</label>
                            <input type="text" class="form-control" name="room">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @php
        $schedulesCreatePageData = [
            'oldGradeLevel' => old('grade_level_id'),
            'oldClass' => old('class_id'),
            'oldSubject' => old('subject_id'),
            'classes' => $classes,
            'subjects' => $subjects,
        ];
    @endphp
    <script type="application/json" id="schedules-create-page-data">@json($schedulesCreatePageData)</script>
    @vite('resources/js/pages/admin/schedules-create.js')
@endpush
