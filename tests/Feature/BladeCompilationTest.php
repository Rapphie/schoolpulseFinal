<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Compiles every Blade view up front.
 *
 * Multiline Blade directives (notably `@json([...])` spanning lines) fail at
 * runtime — usually on one page a test happens not to render. This guard
 * surfaces such parse errors for the whole view tree in one place.
 */
class BladeCompilationTest extends TestCase
{
    public function test_every_blade_view_compiles(): void
    {
        try {
            Artisan::call('view:cache');
        } finally {
            Artisan::call('view:clear');
        }

        $this->assertTrue(true);
    }
}
