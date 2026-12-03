<?php

namespace App\Support;

/**
 * Role identifiers seeded by DatabaseSeeder and used throughout the app.
 *
 * The database schema is keyed on these ids (users.role_id, factories,
 * middleware and tests all rely on the convention), so centralising them
 * keeps the magic numbers out of business logic.
 */
final class Roles
{
    public const ADMIN = 1;

    public const TEACHER = 2;

    public const GUARDIAN = 3;

    /** @return array<int, string> */
    public static function labels(): array
    {
        return [
            self::ADMIN => 'admin',
            self::TEACHER => 'teacher',
            self::GUARDIAN => 'guardian',
        ];
    }
}
