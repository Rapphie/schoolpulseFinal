<?php

namespace Tests\Feature;

use App\Mail\TemporaryPasswordMail;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Services\StudentEnrollmentService;
use App\Support\Roles;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Temporary passwords must never be stored or queued in plaintext, and a
 * temporary login must force a password change.
 */
class TemporaryPasswordSecurityTest extends TestCase
{
    public function test_forgot_password_stores_only_a_hash_and_mails_the_plaintext(): void
    {
        Mail::fake();

        $user = $this->makeUser(Roles::TEACHER, 'reset-flow@schoolpulse.test');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->temporary_password);
        $this->assertStringStartsWith('$2y$', (string) $user->temporary_password, 'temporary password must be hashed');
        $this->assertNotNull($user->temporary_password_expires_at);

        Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && Hash::check($mail->temporaryPassword, (string) $user->temporary_password);
        });
    }

    public function test_login_with_temporary_password_is_allowed_and_forces_a_change(): void
    {
        $user = $this->makeUser(Roles::TEACHER, 'temp-login@schoolpulse.test');
        $plain = 'TempPass-'.uniqid();
        $user->issueTemporaryPassword($plain, now()->addMinutes(30));

        $response = $this->post(route('authenticate'), [
            'email' => $user->email,
            'password' => $plain,
            'role' => Roles::TEACHER,
        ]);

        $response->assertRedirect(route('password.change'));
        $this->assertAuthenticatedAs($user);

        // The force-change middleware keeps the user on the change screen.
        $this->get(route('teacher.dashboard'))->assertRedirect(route('password.change'));
    }

    public function test_expired_temporary_password_is_rejected(): void
    {
        $user = $this->makeUser(Roles::TEACHER, 'expired-temp@schoolpulse.test');
        $plain = 'Expired-'.uniqid();
        $user->issueTemporaryPassword($plain, now()->subMinute());

        $this->post(route('authenticate'), [
            'email' => $user->email,
            'password' => $plain,
            'role' => Roles::TEACHER,
        ])->assertSessionHasErrors('error');

        $this->assertGuest();
    }

    public function test_changing_password_with_the_temporary_value_clears_the_marker(): void
    {
        $user = $this->makeUser(Roles::TEACHER, 'change-temp@schoolpulse.test');
        $plain = 'ChangeMe-'.uniqid();
        $user->issueTemporaryPassword($plain, now()->addMinutes(30));

        $this->actingAs($user)
            ->post(route('password.update'), [
                'current_password' => $plain,
                'password' => 'Brand-New-Password-1',
                'password_confirmation' => 'Brand-New-Password-1',
            ])
            ->assertRedirect('/');

        $user->refresh();
        $this->assertNull($user->temporary_password);
        $this->assertNull($user->temporary_password_expires_at);
        $this->assertTrue(Hash::check('Brand-New-Password-1', $user->password));
    }

    public function test_guardian_account_creation_uses_a_unique_hashed_temporary_password(): void
    {
        Mail::fake();

        $outcome = app(StudentEnrollmentService::class)->enrollNewStudent([
            'first_name' => 'Secure',
            'last_name' => 'Learner',
            'gender' => 'male',
            'birthdate' => '2013-05-05',
            'guardian_first_name' => 'Secured',
            'guardian_last_name' => 'Guardian',
            'guardian_email' => 'unique-guardian-'.uniqid().'@schoolpulse.test',
            'guardian_relationship' => 'parent',
            'use_existing_guardian' => false,
        ], fn () => null);

        $guardianUser = $outcome->guardianUser->refresh();

        $this->assertNotNull($guardianUser->temporary_password);
        $this->assertStringStartsWith('$2y$', (string) $guardianUser->temporary_password);
        $this->assertFalse(Hash::check('12345678', $guardianUser->password), 'shared default password must not work');

        Mail::assertSent(WelcomeEmail::class, function (WelcomeEmail $mail) use ($guardianUser): bool {
            return $mail->hasTo($guardianUser->email)
                && Hash::check($mail->password, (string) $guardianUser->temporary_password);
        });
        Mail::assertNotQueued(WelcomeEmail::class);
    }

    private function makeUser(int $roleId, string $email): User
    {
        return User::factory()->create([
            'role_id' => $roleId,
            'email' => $email,
            'password' => Hash::make('some-ordinary-password'),
            'temporary_password' => null,
            'temporary_password_expires_at' => null,
        ]);
    }
}
