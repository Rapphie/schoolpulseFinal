<?php

namespace App\Services;

use App\Mail\WelcomeEmail;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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
     * Password assigned to newly created guardian accounts. It is emailed
     * to the guardian via the welcome mail and expected to be changed on
     * first login. (Historically '12345678' across every flow.)
     */
    public const GUARDIAN_INITIAL_PASSWORD = '12345678';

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

        DB::transaction(function () use ($validated, $useExistingGuardian, &$outcome, $enroll) {
            if ($useExistingGuardian) {
                [$guardianUser, $guardian, $connectedStudentName] = $this->attachExistingGuardian($validated);
                $guardianUserWasCreated = false;
            } else {
                [$guardianUser, $guardian] = $this->createGuardianAccount($validated);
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

        // Queue the welcome mail only after the transaction committed, so
        // a rolled-back enrollment never sends credentials.
        if ($outcome->guardianUserWasCreated && ! empty($outcome->guardianUser->email)) {
            Mail::to($outcome->guardianUser->email)
                ->queue(new WelcomeEmail($outcome->guardianUser, self::GUARDIAN_INITIAL_PASSWORD));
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
     * @return array{0: User, 1: Guardian}
     */
    private function createGuardianAccount(array $validated): array
    {
        $guardianUser = User::createWithRole([
            'first_name' => $validated['guardian_first_name'],
            'last_name' => $validated['guardian_last_name'],
            'email' => $validated['guardian_email'] ?? null,
            'password' => Hash::make(self::GUARDIAN_INITIAL_PASSWORD),
        ], Roles::GUARDIAN);

        $guardian = Guardian::create([
            'user_id' => $guardianUser->id,
            'phone' => $validated['guardian_phone'] ?? null,
            'relationship' => $validated['guardian_relationship'],
        ]);

        return [$guardianUser, $guardian];
    }
}
