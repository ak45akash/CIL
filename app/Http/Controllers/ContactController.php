<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\EnquiryReceived;
use App\Models\Site\Enquiry;
use App\Support\SiteSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Contact form. Spam protection without third-party CAPTCHAs: a hidden
 * honeypot field, a signed timestamp (too fast / expired = bot or stale), and
 * per-IP rate limiting on the route. Bots get the normal success page so they
 * learn nothing.
 */
class ContactController extends Controller
{
    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 60 * 60 * 6;

    public static function formToken(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    public function store(ContactRequest $request)
    {
        if ($this->looksLikeSpam($request)) {
            Log::info('Contact form submission discarded as spam.', ['ip_hash' => $this->ipHash($request->ip())]);

            return $this->thanks();
        }

        $enquiry = new Enquiry($request->safe()->only(['name', 'email', 'phone', 'company', 'topic', 'message']));
        $enquiry->forceFill([
            'ip_hash' => $this->ipHash($request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ])->save();

        $settings = app(SiteSettings::class);

        if ($to = $settings->get('enquiry_notify_email')) {
            try {
                $mail = Mail::to($to);

                if ($cc = $this->emailList($settings->get('enquiry_notify_cc'))) {
                    $mail->cc($cc);
                }

                if ($bcc = $this->emailList($settings->get('enquiry_notify_bcc'))) {
                    $mail->bcc($bcc);
                }

                $mail->send(new EnquiryReceived($enquiry));
            } catch (Throwable $e) {
                report($e); // the enquiry is saved either way
            }
        }

        return $this->thanks();
    }

    /** @return list<string> valid addresses from a comma-separated setting */
    private function emailList(?string $value): array
    {
        return collect(preg_split('/[,\s;]+/', (string) $value) ?: [])
            ->map(fn (string $email) => trim($email))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    private function looksLikeSpam(ContactRequest $request): bool
    {
        if (filled($request->input('website'))) {
            return true;
        }

        try {
            $started = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (DecryptException) {
            return true;
        }

        $elapsed = now()->timestamp - $started;

        return $elapsed < self::MIN_SECONDS || $elapsed > self::MAX_SECONDS;
    }

    private function thanks()
    {
        return redirect()->to(url(config('cil.pages.contact.path')).'#enquiry')->with('enquiry_sent', true);
    }

    private function ipHash(?string $ip): ?string
    {
        return $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null;
    }
}
