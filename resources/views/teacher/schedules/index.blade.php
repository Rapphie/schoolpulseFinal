@extends('base')

@section('title', 'My Schedule')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('teacher.schedules.index') }}">Schedules</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Overview</li>
                </ol>
            </nav>

        </div>

        <div id='calendar-container' class="bg-white p-4 rounded shadow-sm">
            <div id='calendar-loader' class="text-center py-5">
                <p>Loading schedules...</p>
            </div>
            <div id='calendar' style="visibility: hidden; min-height: 800px;"></div>
        </div>
    </div>
@endsection

@push('styles')
    <!-- FullCalendar CSS is loaded globally by components/head. -->
    <style>
        .add-schedule-btn {
            background-color: #0d6efd !important;
        }

        .fc .fc-button-primary {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        .fc .fc-button-primary:hover {
            background-color: #0b5ed7 !important;
            border-color: #0a58ca !important;
        }

        .fc .fc-button-primary:not(:disabled).fc-button-active,
        .fc .fc-button-primary:not(:disabled):active {
            background-color: #0a58ca !important;
            border-color: #0a53be !important;
        }

        /* Increase the height of time slots for better visibility */
        .fc .fc-timegrid-slot {
            height: 3em !important;
        }

        /* Improve event styling */
        .fc-event {
            border-radius: 4px;
            border: none;
            padding: 2px;
            margin: 1px 0;
        }

        /* Better readability for event content */
        .fc-event-main {
            padding: 2px 4px;
        }

        /* Add shadow to events for better separation */
        .fc-daygrid-event {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
    </style>
@endpush

@push('scripts')
    <!-- FullCalendar 5.11.3 ships locally (shared with the admin calendar). -->
    <script src="{{ asset('js/calendar/main.min.js') }}"></script>
    @php
        $teacherSchedulesPageData = [
            'events' => json_decode($events, true) ?? [],
        ];
    @endphp
    <script type="application/json" id="teacher-schedules-page-data">@json($teacherSchedulesPageData)</script>
    @vite('resources/js/pages/teacher/schedules-index.js')
@endpush
