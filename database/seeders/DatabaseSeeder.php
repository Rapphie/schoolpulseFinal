<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\Teacher;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the base reference data and the
     * local development accounts.
     *
     * ⚠️ Local development only: the passwords below are intentionally
     * trivial so developers can sign in without asking anyone. Never run
     * this seeder against a production database.
     */
    public function run(): void
    {
        $this->seedRoles();

        $this->seedAdminAccount();

        $this->seedTeacherAccount();

        $this->seedGuardianAccount();
    }

    /**
     * Create the three roles the application switches on.
     *
     * Ids are inserted explicitly because the codebase relies on the
     * convention defined by App\Support\Roles.
     */
    private function seedRoles(): void
    {
        // Inserted with the query builder because Role::$fillable does not
        // include the id column.
        DB::table('roles')->insertOrIgnore([
            ['id' => Roles::ADMIN, 'name' => 'admin', 'description' => 'Administrator with full access'],
            ['id' => Roles::TEACHER, 'name' => 'teacher', 'description' => 'Teacher with subject and class access'],
            ['id' => Roles::GUARDIAN, 'name' => 'guardian', 'description' => 'Guardian access to view their children\'s progress'],
        ]);
    }

    private function seedAdminAccount(): void
    {
        if (User::query()->where('email', 'admin@gmail.com')->exists()) {
            return;
        }

        User::createWithRole([
            'first_name' => 'Admin',
            'last_name' => 'Account',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('tagurot'),
        ], Roles::ADMIN);
    }

    private function seedTeacherAccount(): void
    {
        $teacherUser = User::query()->where('email', 'tempinnovision@gmail.com')->first()
            ?? User::createWithRole([
                'first_name' => 'Christian',
                'last_name' => 'Plasabas',
                'email' => 'tempinnovision@gmail.com',
                'password' => Hash::make('123'),
            ], Roles::TEACHER);

        Teacher::query()->firstOrCreate(
            ['user_id' => $teacherUser->id],
            [
                'phone' => '09123456789',
                'gender' => 'male',
                'date_of_birth' => '1990-01-01',
                'address' => '123 Teacher St, City, Country',
                'qualification' => 'Bachelor of Education',
                'status' => 'active',
            ],
        );
    }

    private function seedGuardianAccount(): void
    {
        $guardianUser = User::query()->where('email', 'panetmo@gmail.com')->first()
            ?? User::createWithRole([
                'first_name' => 'Kim',
                'last_name' => 'Lee',
                'email' => 'panetmo@gmail.com',
                'password' => Hash::make('12345678'),
            ], Roles::GUARDIAN);

        Guardian::query()->firstOrCreate(
            ['user_id' => $guardianUser->id],
            [
                'phone' => '09123456789',
                'relationship' => 'parent',
            ],
        );
    }
}
