<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Audits sign-in activity. Only the email address and IP are recorded;
 * passwords and tokens are never written to the log.
 */
class RecordStaffSignIns
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

        activity('auth')->causedBy($event->user)->performedOn($event->user)->event('login')
            ->withProperties(['ip' => request()->ip()])
            ->log('Signed in');
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            activity('auth')->causedBy($event->user)->performedOn($event->user)->event('logout')->log('Signed out');
        }
    }

    public function handleFailed(Failed $event): void
    {
        activity('auth')->event('login_failed')
            ->withProperties([
                'email' => strtolower((string) ($event->credentials['email'] ?? '')),
                'ip' => request()->ip(),
            ])
            ->log('Failed sign-in attempt');
    }

    public function handleLockout(Lockout $event): void
    {
        activity('auth')->event('lockout')
            ->withProperties(['email' => strtolower((string) $event->request->input('email', '')), 'ip' => $event->request->ip()])
            ->log('Sign-in temporarily locked after repeated failures');
    }
}
