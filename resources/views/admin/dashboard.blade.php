@extends('base')

<x-vendor-scripts datatables />
@section('title', 'Admin - Dashboard')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1 fw-bold text-dark">Welcome back, {{ Auth::user()->first_name }}</h2>
            <p class="text-muted mb-0">Here's what's happening with your school today</p>
        </div>
    </div>

    @include('admin.dashboard.warnings')

    @include('admin.dashboard.school-year')

    @include('admin.dashboard.stats-and-slots')

    @include('admin.dashboard.charts-and-actions')

    @include('admin.dashboard.recent-activities')
@endsection

@push('styles')
    <style>
        .hover-lift {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .bg-soft-primary {
            background-color: rgba(13, 110, 253, 0.1);
        }

        .bg-soft-success {
            background-color: rgba(25, 135, 84, 0.1);
        }

        .bg-soft-warning {
            background-color: rgba(255, 193, 7, 0.1);
        }

        .bg-soft-info {
            background-color: rgba(13, 202, 240, 0.1);
        }

        .feather-sm {
            width: 16px;
            height: 16px;
        }
    </style>
@endpush

@push('scripts')
    @php
        $dashboardTimelineYears = collect($schoolYears)
            ->map(function ($year) use ($viewSchoolYearId) {
                return [
                    'id' => $year->id,
                    'name' => $year->name,
                    'startDate' => \Carbon\Carbon::parse($year->start_date)->format('Y-m-d'),
                    'endDate' => \Carbon\Carbon::parse($year->end_date)->format('Y-m-d'),
                    'isCurrent' => $viewSchoolYearId ? (int) $viewSchoolYearId === (int) $year->id : (bool) $year->is_active,
                    'quarters' => $year
                        ->quarters()
                        ->orderBy('quarter')
                        ->get()
                        ->map(function ($q) {
                            return [
                                'quarter' => $q->quarter,
                                'name' => $q->name,
                                'startDate' => \Carbon\Carbon::parse($q->start_date)->format('Y-m-d'),
                                'endDate' => \Carbon\Carbon::parse($q->end_date)->format('Y-m-d'),
                                'isLocked' => $q->is_locked === true || ($q->hasEnded() && $q->is_locked !== false),
                            ];
                        })
                        ->toArray(),
                ];
            })
            ->toArray();

        $dashboardPageData = [
            'timelineYears' => $dashboardTimelineYears,
            'chartDataUrl' => route('admin.chart-data'),
            'openAddSchoolYearModal' => $errors->any() && old('start_date') && ! old('_method'),
        ];
    @endphp
    <script type="application/json" id="dashboard-page-data">@json($dashboardPageData)</script>
    @vite('resources/js/pages/admin/dashboard.js')
@endpush
