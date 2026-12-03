<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Admin "view as different school year" session override.
 *
 * Extracted from the SchoolYear model so the Eloquent entity no longer
 * reaches into the request/session/Auth layer. Everything is a no-op outside
 * an authenticated admin web request.
 */
final class AdminViewSchoolYear
{
    public const SESSION_KEY = 'admin_view_school_year_id';

    /** The overridden school year id, or null when not overriding. */
    public static function id(): ?int
    {
        if (! self::hasSession() || ! self::isAdmin()) {
            return null;
        }

        $schoolYearId = request()->session()->get(self::SESSION_KEY);

        return is_numeric($schoolYearId) ? (int) $schoolYearId : null;
    }

    public static function set(int $schoolYearId): void
    {
        if (! self::hasSession()) {
            return;
        }

        request()->session()->put(self::SESSION_KEY, $schoolYearId);
    }

    public static function clear(): void
    {
        if (! self::hasSession()) {
            return;
        }

        request()->session()->forget(self::SESSION_KEY);
    }

    private static function hasSession(): bool
    {
        return app()->bound('request') && request()->hasSession();
    }

    private static function isAdmin(): bool
    {
        return Auth::check() && Auth::user()->hasRole('admin');
    }
}
