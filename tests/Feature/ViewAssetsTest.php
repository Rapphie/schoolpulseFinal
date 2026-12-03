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
}
