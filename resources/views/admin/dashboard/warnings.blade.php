{{-- Admin dashboard: warnings section. Included from admin/dashboard.blade.php. --}}
{{-- The warning rules live in App\Services\Admin\DashboardWarningService; this
     partial only renders them. --}}
@if (! empty($warnings))
    <div class="row mb-4">
        <div class="col-12">
            @foreach ($warnings as $warning)
                <div class="alert alert-{{ $warning['type'] }} alert-dismissible fade show d-flex align-items-start shadow-sm mb-3"
                    role="alert">
                    <i data-feather="{{ $warning['icon'] }}" class="me-3 flex-shrink-0"
                        style="width: 24px; height: 24px;"></i>
                    <div class="flex-grow-1">
                        <strong>{{ $warning['title'] }}</strong>
                        <p class="mb-0 mt-1">{{ $warning['message'] }}</p>
                    </div>
                    @if ($warning['action'])
                        <button type="button" class="btn btn-sm btn-{{ $warning['type'] }} ms-3 flex-shrink-0"
                            data-bs-toggle="modal" data-bs-target="#{{ $warning['action'] }}">
                            {{ $warning['actionText'] }}
                        </button>
                    @endif
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endforeach
        </div>
    </div>
@endif
