<?php

namespace App\Listeners;

use Livewire\Livewire;
use Stephenjude\FilamentTwoFactorAuthentication\Actions\RecoveryCode;
use Stephenjude\FilamentTwoFactorAuthentication\Events\ValidTwoFactorRecoveryCodeProvided;

/**
 * The two-factor package for Filament 3 leaves a used recovery code valid
 * (GHSA-7xp7-x68w-f477, fixed only for Filament 4): swap it for a new one.
 */
class InvalidateUsedRecoveryCode
{
    public function handle(ValidTwoFactorRecoveryCodeProvided $event): void
    {
        $code = Livewire::current()?->data['recovery_code'] ?? null;

        if (! is_string($code) || $code === '') {
            return;
        }

        // The package's own replaceRecoveryCode() calls a class that doesn't exist.
        $codes = array_values(array_diff($event->user->recoveryCodes(), [$code]));
        $codes[] = RecoveryCode::generate();
        $event->user->forceFill(['two_factor_recovery_codes' => encrypt(json_encode($codes))])->save();
    }
}
