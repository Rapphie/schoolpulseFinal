{{--
    Per-page vendor scripts (jQuery / DataTables).

    These used to be loaded on EVERY page from `base.blade.php` — 85 KB of
    jQuery plus ~97 KB of DataTables, render-blocking, for pages that never
    touched either. They are now opt-in per view.

    Usage (place near the top of a view that extends `base`):

        <x-vendor-scripts datatables />   {{-- jQuery + DataTables --}}
        <x-vendor-scripts jquery />       {{-- jQuery only --}}

    `datatables` implies `jquery`.
--}}
@props([
    'jquery' => false,
    'datatables' => false,
])

@push('vendor-scripts')
    @if ($jquery || $datatables)
        <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    @endif
    @if ($datatables)
        <script src="{{ asset('js/dataTables.min.js') }}"></script>
        <script src="{{ asset('js/dataTables.bootstrap5.min.js') }}"></script>
    @endif
@endpush
