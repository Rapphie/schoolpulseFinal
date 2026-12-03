<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserRoleAssignmentTest extends TestCase
{
    public function test_role_id_is_not_mass_assignable(): void
    {
        $user = new User;

        $user->fill([
            'first_name' => 'Escalation',
            'last_name' => 'Attempt',
            'role_id' => Roles::ADMIN,
        ]);

        $this->assertNull($user->role_id, 'role_id must never be set through mass assignment');
    }

    public function test_create_with_role_assigns_the_role_explicitly(): void
    {
        $user = User::createWithRole([
            'first_name' => 'Explicit',
            'last_name' => 'Teacher',
            'email' => 'explicit.teacher@schoolpulse.test',
            'password' => Hash::make('secret'),
        ], Roles::TEACHER);

        $this->assertSame(Roles::TEACHER, (int) $user->fresh()->role_id);
        $this->assertSame('teacher', $user->role->name);
    }

    public function test_assign_role_id_updates_the_role_explicitly(): void
    {
        $user = User::createWithRole([
            'first_name' => 'Switch',
            'last_name' => 'Role',
            'email' => 'switch.role@schoolpulse.test',
            'password' => Hash::make('secret'),
        ], Roles::GUARDIAN);

        $user->assignRoleId(Roles::TEACHER);

        $this->assertSame(Roles::TEACHER, (int) $user->fresh()->role_id);
    }

    public function test_role_constants_match_the_seeded_convention(): void
    {
        $this->assertSame(1, Roles::ADMIN);
        $this->assertSame(2, Roles::TEACHER);
        $this->assertSame(3, Roles::GUARDIAN);
        $this->assertSame('admin', Roles::labels()[Roles::ADMIN]);
    }
}
