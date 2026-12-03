<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A freshly generated password pair.
 *
 * Only the hash is ever persisted; the plaintext exists just long enough to be
 * handed to the user (welcome/recovery mail) and must never be stored or
 * queued.
 */
final class GeneratedPassword
{
    private function __construct(
        public readonly string $plain,
        public readonly string $hash,
    ) {}

    public static function make(int $length = 12): self
    {
        $plain = Str::password($length);

        return new self($plain, Hash::make($plain));
    }
}
