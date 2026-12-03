<?php

namespace App\Services;

use App\Mail\WelcomeEmail;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\GeneratedPassword;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Outcome of enrolling a new student: the created records plus the
 * context the caller needs for messaging.
 */
final class EnrollmentOutcome
{
    public function __construct(
        public readonly User $guardianUser,
        public readonly Guardian $guardian,
        public readonly Student $student,
        public readonly bool $guardianUserWasCreated,
        public readonly ?string $connectedStudentName,
    ) {}

    /**
     * Suffix explaining that an existing guardian account was reused.
     */
    public function guardianReuseSuffix(): string
    {
        if (! $this->guardianUserWasCreated) {
            if ($this->connectedStudentName) {
                return " Connected to student {$this->connectedStudentName}; existing credentials were used.";
            }

            return ' Existing guardian credentials were used.';
        }

        return '';
    }
}

/**
 * Creates a student together with their guardian account and runs the
 * caller's enrollment step, all inside one transaction.
 *
 * This flow previously lived as three near-identical copies in the
 * teacher and admin enrollment controllers.
 */
class StudentEnrollmentService
{
    /**
     * Create (or reuse) the guardian, create the student, run the
     * caller-supplied enrollment step, then queue the welcome mail.
     *
     * The closure runs inside the same transaction as the record creation
     * and receives the resolved guardian and the freshly created student.
     *
     * @param  array  $validated  Student/guardian attributes (see the
     *                            controllers' validation rules).
     * @param  callable(Guardian, Student): void  $enroll
     *
     * @throws ValidationException When an existing guardian is requested
     *                             without a selection, or the given
     *                             guardian email already exists.
     * @throws Throwable Whatever the enrollment step throws; the
     *                   transaction rolls back.
     */
    public function enrollNewStudent(array $validated, callable $enroll): EnrollmentOutcome
    {
        $useExistingGuardian = (bool) ($validated['use_existing_guardian'] ?? false);
        $guardianEmail = $validated['guardian_email'] ?? null;

        $this->assertGuardianSelectionIsValid($useExistingGuardian, $validated, $guardianEmail);

        $outcome = null;
        $initialCredentials = null;

        DB::transaction(function () use ($validated, $useExistingGuardian, &$outcome, &$initialCredentials, $enroll) {
            if ($useExistingGuardian) {
                [$guardianUser, $guardian, $connectedStudentName] = $this->attachExistingGuardian($validated);
                $guardianUserWasCreated = false;
            } else {
                [$guardianUser, $guardian, $initialCredentials] = $this->createGuardianAccount($validated);
                $connectedStudentName = null;
                $guardianUserWasCreated = true;
            }

            $student = Student::create([
                'student_id' => Student::generateStudentId(),
                'lrn' => $validated['lrn'] ?? null,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'],
                'birthdate' => $validated['birthdate'],
                'address' => $validated['address'] ?? null,
                'distance_km' => $validated['distance_km'] ?? null,
                'transportation' => $validated['transportation'] ?? null,
                'family_income' => $validated['family_income'] ?? null,
                'guardian_id' => $guardian->id,
            ]);

            $enroll($guardian, $student);

            $outcome = new EnrollmentOutcome(
                guardianUser: $guardianUser,
                guardian: $guardian,
                student: $student,
                guardianUserWasCreated: $guardianUserWasCreated,
                connectedStudentName: $connectedStudentName,
            );
        });

        // Send the welcome mail only after the transaction committed, so a
        // rolled-back enrollment never sends credentials. It is sent
        // synchronously: queuing would persist the plaintext password in the
        // jobs table.
        if ($outcome->guardianUserWasCreated
            && $initialCredentials instanceof GeneratedPassword
            && ! empty($outcome->guardianUser->email)) {
            Mail::to($outcome->guardianUser->email)
                ->send(new WelcomeEmail($outcome->guardianUser, $initialCredentials->plain));
        }

        return $outcome;
    }

    /**
     * @throws ValidationException
     */
    private function assertGuardianSelectionIsValid(bool $useExistingGuardian, array $validated, ?string $guardianEmail): void
    {
        if ($useExistingGuardian && empty($validated['guardian_id'])) {
            throw ValidationException::withMessages([
                'guardian_email' => 'Select an existing guardian from the dropdown first.',
            ]);
        }

        if (! $useExistingGuardian && ! empty($guardianEmail)
            && User::query()->where('email', $guardianEmail)->exists()) {
            throw ValidationException::withMessages([
                'guardian_email' => 'Guardian email already exists. Enable "Use Existing Guardian", select from dropdown, then continue.',
            ]);
        }
    }

    /**
     * @return array{0: User, 1: Guardian, 2: ?string}
     */
    private function attachExistingGuardian(array $validated): array
    {
        $guardian = Guardian::query()
            ->with([
                'user',
                'students:id,guardian_id,first_name,last_name',
            ])
            ->findOrFail((int) $validated['guardian_id']);

        $guardianUser = $guardian->user;

        if (! $guardianUser) {
            throw new RuntimeException('Guardian account is incomplete. Missing user profile.');
        }

        $connectedStudent = $guardian->students->first();
        $connectedStudentName = $connectedStudent
            ? trim($connectedStudent->first_name.' '.$connectedStudent->last_name)
            : null;

        $guardianUser->update([
            'first_name' => $validated['guardian_first_name'],
            'last_name' => $validated['guardian_last_name'],
        ]);

        $guardian->update([
            'phone' => $validated['guardian_phone'] ?? $guardian->phone,
            'relationship' => $validated['guardian_relationship'],
        ]);

        return [$guardianUser, $guardian, $connectedStudentName];
    }

    /**
     * Create the guardian user with a unique temporary password.
     *
     * The password column gets an unusable random value; login happens
     * through the hashed temporary password fallback and the user is forced
     * to set a real password on first login.
     *
     * @return array{0: User, 1: Guardian, 2: GeneratedPassword}
     */
    private function createGuardianAccount(array $validated): array
    {
        $credentials = GeneratedPassword::make();

        $guardianUser = User::createWithRole([
            'first_name' => $validated['guardian_first_name'],
            'last_name' => $validated['guardian_last_name'],
            'email' => $validated['guardian_email'] ?? null,
            // Never distributed: the account logs in with the temporary
            // password until the forced change.
            'password' => Hash::make(Str::random(32)),
        ], Roles::GUARDIAN);

        $guardianUser->issueTemporaryPassword($credentials->plain, now()->addDays(7));

        $guardian = Guardian::create([
            'user_id' => $guardianUser->id,
            'phone' => $validated['guardian_phone'] ?? null,
            'relationship' => $validated['guardian_relationship'],
        ]);

        return [$guardianUser, $guardian, $credentials];
    }
}
