<?php

namespace App\Filament;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\Login;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class EmployeeLogin extends Login
{
    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        Log::warning('Employee login rate limit reached', ['ip' => request()->ip()]);

        return parent::getRateLimitedNotification($exception);
    }
}
