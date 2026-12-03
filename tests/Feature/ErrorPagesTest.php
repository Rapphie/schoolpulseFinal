<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_unknown_route_renders_the_404_page(): void
    {
        $response = $this->get('/this-route-does-not-exist');

        $response->assertStatus(404);
        $response->assertSee('Page not found');
        $response->assertSee('404');
    }

    public function test_non_admin_renders_the_403_page(): void
    {
        $teacher = User::factory()->create([
            'role_id' => 2,
            'temporary_password' => null,
        ]);

        $response = $this->actingAs($teacher)->get(route('admin.sections.index'));

        $response->assertStatus(403);
        $response->assertSee('Access Denied');
        $response->assertSee('403');
    }
}
