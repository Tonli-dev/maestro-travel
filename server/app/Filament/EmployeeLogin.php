<?php

namespace App\Filament;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\Login;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Log;

class EmployeeLogin extends Login
{
    protected function getPasswordFormComponent(): Component
    {
        // Keep Filament's password actions available even if its lazy asset is missing.
        return parent::getPasswordFormComponent()->extraAttributes([
            'x-load' => false,
            'x-load-src' => false,
            'x-data' => <<<'JS'
                {
                    isPasswordRevealed: false,
                    setPasswordRevealed(revealed) {
                        const input = this.$root.querySelector('input.fi-input')
                        const { selectionStart, selectionEnd, selectionDirection } = input
                        this.isPasswordRevealed = revealed
                        this.$nextTick(() => requestAnimationFrame(() => {
                            if (!input.isConnected || this.isPasswordRevealed !== revealed) return

                            this.$refs[revealed ? 'hidePasswordAction' : 'showPasswordAction']?.focus()
                            input.setSelectionRange(selectionStart, selectionEnd, selectionDirection)
                        }))
                    },
                }
                JS,
        ], merge: true);
    }

    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        Log::warning('Employee login rate limit reached', ['ip' => request()->ip()]);

        return parent::getRateLimitedNotification($exception);
    }
}
