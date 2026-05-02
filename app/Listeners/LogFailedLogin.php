<?php

namespace App\Listeners;

use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    public function handle(Failed $event): void
    {
        ActivityLogger::log(
            request(),
            'failed_login',
            'auth',
            'Percobaan login gagal.',
            $event->user ? 'users' : null,
            $event->user?->id,
            [
                'email' => $event->credentials['email'] ?? null,
                'guard' => $event->guard,
            ],
        );
    }
}
