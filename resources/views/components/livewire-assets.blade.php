{{--
    Livewire runtime assets (JS + CSS).

    Livewire is opt-in per page: only views that actually render a Livewire
    component may include this partial. The base layout used to load
    @livewireStyles / @livewireScripts on EVERY page, which shipped the
    ~149 KB Livewire runtime to ~97% of pages that never used it.

    Include this at the top level of a view that extends `base`. The child
    view renders before the layout, so the pushes below are registered by the
    time `@stack('styles')` (head) and `@stack('scripts')` (end of body) are
    echoed.

    ViewAssetsTest::test_livewire_views_declare_livewire_assets() fails if a
    view renders a Livewire component without including this partial.
--}}
@push('styles')
    @livewireStyles
@endpush

@push('scripts')
    @livewireScripts
@endpush
