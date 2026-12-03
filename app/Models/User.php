<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Authorizable, HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * `role_id` is deliberately excluded: it is a privilege field and must
     * only be assigned explicitly (see the role helper below), never through
     * mass assignment from request data.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'profile_picture',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'temporary_password',
        'temporary_password_expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'temporary_password_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the user's full name
     */
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Create a user with an explicit role.
     *
     * `role_id` is not mass assignable, so privileged creation goes through
     * this factory-esque entry point instead of User::create().
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithRole(array $attributes, int $roleId): self
    {
        $user = new static($attributes);
        $user->role_id = $roleId;
        $user->save();

        return $user;
    }

    /**
     * Assign a role explicitly (bypasses mass assignment).
     */
    public function assignRoleId(int $roleId): self
    {
        $this->role_id = $roleId;
        $this->save();

        return $this;
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    /**
     * Get the user's initials.
     */
    public function initials(): string
    {
        return Str::of($this->full_name)
            ->explode(' ')
            ->filter()
            ->map(fn (string $name) => Str::of($name)->substr(0, 1)->upper())
            ->implode('');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string $role): bool
    {
        // Support multiple roles separated by pipe (e.g., "teacher|admin")
        $roles = explode('|', $role);

        return in_array($this->role?->name, $roles);
    }

    /**
     * Issue a temporary password.
     *
     * The plaintext is only known to the caller so it can be emailed; the
     * database stores its hash. While set, `auth.password.force-change`
     * redirects the user to the change-password screen after login.
     */
    public function issueTemporaryPassword(string $plainPassword, Carbon $expiresAt): void
    {
        $this->forceFill([
            'temporary_password' => Hash::make($plainPassword),
            'temporary_password_expires_at' => $expiresAt,
        ])->save();
    }

    /**
     * Whether the given plaintext matches a non-expired temporary password.
     */
    public function hasValidTemporaryPassword(?string $plainPassword): bool
    {
        if (! $this->temporary_password || ! $this->temporary_password_expires_at) {
            return false;
        }

        if (now()->greaterThan($this->temporary_password_expires_at)) {
            return false;
        }

        return is_string($plainPassword)
            && $plainPassword !== ''
            && Hash::check($plainPassword, (string) $this->temporary_password);
    }

    public function clearTemporaryPassword(): void
    {
        $this->forceFill([
            'temporary_password' => null,
            'temporary_password_expires_at' => null,
        ])->save();
    }

    /**
     * Replace the password and drop any temporary-password state.
     */
    public function updatePassword(string $newPlainPassword): void
    {
        $this->forceFill([
            'password' => Hash::make($newPlainPassword),
            'temporary_password' => null,
            'temporary_password_expires_at' => null,
        ])->save();
    }
}
