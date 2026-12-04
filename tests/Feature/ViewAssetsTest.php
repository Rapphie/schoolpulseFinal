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
