<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csrf-token-endpoint" content="{{ route('csrf.token') }}">
    <title>@yield('title', 'SchoolPulse')</title>
    @yield('head')
    @include('components.head')
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    @livewireStyles

    @stack('styles')
</head>

<body class="bg-light min-vh-100">
    @include('components.topbar')

    <div id="content" class="w-100">
        @include('components.sidebar')
        <div class="sidebar-overlay"></div>

        <main>
            {{-- Toast notification container (fixed, top-right) --}}
            <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show session-alert" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center session-alert"
                    role="alert">
                    <i data-feather="alert-circle" class="icon-sm me-2"></i>
                    <span>{{ session('warning') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center session-alert"
                    role="alert" style="border-left: 4px solid #dc3545; font-weight: 500;">
                    <i data-feather="alert-triangle" class="icon-sm me-2"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show session-alert" role="alert"
                    style="border-left: 4px solid #dc3545; font-weight: 500;">
                    <div class="d-flex align-items-start">
                        <i data-feather="alert-triangle" class="icon-sm me-2 mt-1"></i>
                        <div>
                            <strong>Please fix the following errors:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        @include('components.modals.logout-modal')
    </div>
    {{-- Server-rendered form state consumed by resources/js/layout/modal-state.js --}}
    <script type="application/json" id="app-old-input">@json(session()->getOldInput() ?? [])</script>
    <script type="application/json" id="app-validation-errors">@json($errors->messages())</script>

    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/dataTables.min.js') }}"></script>
    <script src="{{ asset('js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('css/feather.min.js') }}"></script>

    @livewireScripts

    @stack('scripts')

</body>

</html>
