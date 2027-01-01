<?php

namespace App\Actions\Staff;

use App\Mail\StaffWelcome;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

/**
 * Sends (or resends) the staff invite email: login link plus a signed
 * set-password link. Used when a staff member is added and from the
 * "Resend invite" action when the first link has expired.
 *
 * Creating a fresh password token invalidates any earlier set-password
 * link for that user, so only the newest email's link works.
 */
class SendStaffInvite
{
    public function handle(User $actor, User $staff): bool
    {
        if ($actor->cannot('update', $staff)) {
            throw new AuthorizationException;
        }

        return $this->send($staff);
    }

    /** Sends without an actor check; the caller has already authorised. */
    public function send(User $staff): bool
    {
        try {
            $token = Password::broker()->createToken($staff);

            Mail::to($staff->email)->send(new StaffWelcome(
                staff: $staff->fresh(),
                loginUrl: url('/admin/login'),
                // Filament's reset page only accepts signed URLs (the same
                // signature its own forgot-password email carries); a plain
                // route() link is rejected with 403 Invalid signature.
                setPasswordUrl: URL::signedRoute('filament.admin.auth.password-reset.reset', [
                    'token' => $token,
                    'email' => $staff->email,
                ]),
            ));

            $staff->forceFill(['invited_at' => now()])->saveQuietly();

            activity('staff')->performedOn($staff)->event('welcome_email_sent')
                ->log('Welcome email sent');

            return true;
        } catch (\Throwable $e) {
            // The account exists either way; a mail failure must not undo it.
            Log::error('Staff invite email failed', ['user_id' => $staff->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
