<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\SchoolYear;
use App\Models\User;
use Tests\TestCase;

class AdminEnrollmentExportRoutesTest extends TestCase
{
    private User $admin;

    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'Administrator role']
        );

        $this->admin = User::factory()->create([
            'role_id' => $adminRole->id,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name' => 'SY-EXPORT-TEST',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_active' => true,
            'is_promotion_open' => false,
        ]);
    }

    public function test_admin_export_all_enrollees_route_queues_an_export_and_downloads_it(): void
    {
        $queued = $this->actingAs($this->admin)->post(
            route('admin.enrollment.exportAll', [
                'school_year_id' => $this->schoolYear->id,
            ]),
            [],
            ['Accept' => 'application/json']
        );

        $queued->assertStatus(202);
        $export = $queued->json('export');
        $this->assertSame('completed', $export['status'] ?? null, (string) ($export['error'] ?? ''));

        $download = $this->actingAs($this->admin)->get($export['download_url']);
        $download->assertOk();
        $this->assertNotNull($download->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $download->headers->get('content-disposition'));
    }

    public function test_admin_export_mine_enrollees_route_queues_an_export_and_downloads_it(): void
    {
        $queued = $this->actingAs($this->admin)->post(
            route('admin.enrollment.exportMine'),
            [],
            ['Accept' => 'application/json']
        );

        $queued->assertStatus(202);
        $export = $queued->json('export');
        $this->assertSame('completed', $export['status'] ?? null, (string) ($export['error'] ?? ''));

        $download = $this->actingAs($this->admin)->get($export['download_url']);
        $download->assertOk();
        $this->assertNotNull($download->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $download->headers->get('content-disposition'));
    }
}
