<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class GlobalModalValidationStateTest extends TestCase
{
    public function test_base_layout_exposes_global_modal_validation_state_after_validation_failure(): void
    {
        $adminUser = User::where('role_id', 1)->firstOrFail();

        $response = $this->actingAs($adminUser)
            ->from(route('admin.dashboard'))
            ->followingRedirects()
            ->post(route('admin.school-year.store'), [
                'start_date' => 'invalid-date',
                'end_date' => '',
            ]);

        $response->assertStatus(200);

        // The layout renders the server-side state as JSON blobs; the
        // modal-state module (resources/js/layout/modal-state.js) reads
        // them on DOMContentLoaded.
        $response->assertSee('id="app-old-input"', false);
        $response->assertSee('id="app-validation-errors"', false);

        // Old input is rehydrated for the failed form...
        $response->assertSee('invalid-date', false);

        // ...and per-field validation messages are exposed.
        $response->assertSee('start_date', false);
    }
}
