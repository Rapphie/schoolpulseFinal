<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Guards the asset pipeline: third-party libraries must be served from the
 * local bundle (or public/), never from public CDNs. The standalone
 * maintenance page is the only intentional exception — it must render even
 * when the application (and its build manifest) is unavailable.
 */
class ViewAssetsTest extends TestCase
{
    private const CDN_PATTERN = '#https?://(?:cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com|unpkg\.com|cdn\.datatables\.net|fonts\.googleapis\.com|code\.jquery\.com)#';

    public function test_no_view_loads_third_party_assets_from_a_cdn(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            // The maintenance page is intentionally self-contained.
            if ($file->getFilename() === '503.blade.php') {
                continue;
            }

            if (preg_match(self::CDN_PATTERN, (string) file_get_contents($file->getPathname()))) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Views must not load CDN assets: '.implode(', ', $offenders));
    }

    public function test_apexcharts_is_not_part_of_the_global_bundle(): void
    {
        $appJs = (string) file_get_contents(resource_path('js/app.js'));

        $this->assertStringNotContainsString('apexcharts', $appJs);
        $this->assertFileExists(resource_path('js/pages/attendance/records-page.js'));
    }

    /**
     * jQuery and DataTables are opt-in per page. If a view loads a page module
     * that uses `$(...)` or `.DataTable(...)`, that view MUST pull the vendor
     * scripts in — otherwise the page renders and then dies on first use.
     *
     * The base layout must stay clean, otherwise the whole de-globalisation is
     * silently undone.
     */
    public function test_views_using_jquery_declare_vendor_scripts(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            preg_match_all('/@vite\(\s*[\'"](resources\/js\/[^\'"]+)[\'"]\s*\)/', $contents, $matches);

            $needsVendor = false;

            foreach ($matches[1] as $entry) {
                $module = base_path($entry);

                if (! File::exists($module)) {
                    continue;
                }

                $js = (string) file_get_contents($module);

                // Ignore the guarded `installJqueryCsrfRecovery` in layout code;
                // page modules are the ones that hard-require jQuery.
                if (str_contains($js, '$(') || str_contains($js, '.DataTable(')) {
                    $needsVendor = true;

                    break;
                }
            }

            if ($needsVendor && ! str_contains($contents, 'x-vendor-scripts')) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Views whose page module uses jQuery must include <x-vendor-scripts>: '.implode(', ', $offenders)
        );

        $base = (string) file_get_contents(resource_path('views/base.blade.php'));

        $this->assertStringNotContainsString('jquery-3.7.1', $base, 'jQuery must not be loaded globally.');
        $this->assertStringNotContainsString('dataTables.min.js', $base, 'DataTables must not be loaded globally.');
    }

    /**
     * Livewire is opt-in per page. Only views that render a Livewire component
     * may pull the runtime in, and they must do it through the shared
     * `components.livewire-assets` partial so styles and scripts stay paired.
     *
     * The reverse contract matters just as much: the base layout must not
     * reference the directives, otherwise every page pays ~149 KB for a
     * runtime it never uses.
     */
    public function test_livewire_views_declare_livewire_assets(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (! preg_match('/@livewire\s*\(/', $contents)) {
                continue;
            }

            if (! str_contains($contents, 'components.livewire-assets')) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Views rendering Livewire components must @include components.livewire-assets: '.implode(', ', $offenders)
        );

        $base = (string) file_get_contents(resource_path('views/base.blade.php'));

        $this->assertStringNotContainsString('@livewireScripts', $base, 'The base layout must not load Livewire scripts globally.');
        $this->assertStringNotContainsString('@livewireStyles', $base, 'The base layout must not load Livewire styles globally.');
    }

    /**
     * Export links must be wired to the async export handler, otherwise the
     * browser would issue a plain GET to a POST-only route.
     */
    public function test_export_links_use_the_async_export_handler(): void
    {
        $exportViews = [
            'admin/reports/attendance.blade.php',
            'admin/reports/attendance-detail.blade.php',
            'admin/reports/cumulative.blade.php',
            'admin/reports/enrollees.blade.php',
            'admin/reports/grades.blade.php',
            'admin/reports/grades-detail.blade.php',
            'teacher/attendance/pattern.blade.php',
            'teacher/enrollment/index.blade.php',
            'teacher/enrollment/partials/enrollment-table.blade.php',
        ];

        $offenders = [];
        foreach ($exportViews as $view) {
            $path = resource_path('views/'.$view);
            $this->assertFileExists($path);

            if (! str_contains((string) file_get_contents($path), 'data-async-export')) {
                $offenders[] = $view;
            }
        }

        $this->assertSame([], $offenders, 'Export links not wired to async handler: '.implode(', ', $offenders));
        $this->assertStringContainsString(
            'layout/async-export',
            (string) file_get_contents(resource_path('js/app.js'))
        );
    }

    /**
     * Every @vite() entry must resolve: the path must exist in the project
     * and (when a production build manifest is present) be part of the build.
     * This catches doubled path prefixes and page modules added to Blade but
     * never added as Vite inputs.
     */
    public function test_every_vite_entry_resolves_to_a_built_asset(): void
    {
        $entries = [];
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (! preg_match_all('/@vite\(\s*(\[[^\]]*\]|\'[^\']*\'|"[^"]*")\s*\)/', $contents, $matches)) {
                continue;
            }

            foreach ($matches[1] as $argument) {
                preg_match_all('/[\'"]([^\'"]+)[\'"]/', $argument, $entryMatches);

                foreach ($entryMatches[1] as $entry) {
                    $entries[$entry] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }

        $manifestPath = public_path('build/manifest.json');
        $manifest = File::exists($manifestPath)
            ? array_keys(json_decode((string) file_get_contents($manifestPath), true) ?? [])
            : [];

        foreach ($entries as $entry => $view) {
            if (str_contains($entry, 'resources/resources/')) {
                $offenders[] = "{$view}: doubled path prefix ({$entry})";

                continue;
            }

            if (! File::exists(base_path($entry))) {
                $offenders[] = "{$view}: missing file ({$entry})";

                continue;
            }

            if ($manifest !== [] && ! in_array($entry, $manifest, true)) {
                $offenders[] = "{$view}: not in build manifest ({$entry})";
            }
        }

        $this->assertSame([], $offenders, 'Vite entry problems: '.implode(' | ', $offenders));
    }
}
