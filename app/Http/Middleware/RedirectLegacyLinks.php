<?php

namespace App\Http\Middleware;

use App\Support\Records\RecordLookup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps printed QR codes working: old WordPress addresses listed in
 * config('cil.records.legacy_links') are sent (301) to the new result page.
 * A matching link whose record is not public goes to the search page, which
 * shows the standard "no matching public record" message.
 */
class RedirectLegacyLinks
{
    public function __construct(private readonly RecordLookup $lookup) {}

    public function handle(Request $request, Closure $next): Response
    {
        $rules = config('cil.records.legacy_links', []);
        if ($rules === [] || ! $request->isMethodSafe() || ! RecordLookup::isLive()) {
            return $next($request);
        }

        $uri = rawurldecode($request->getRequestUri());

        foreach ($rules as $rule) {
            if (! preg_match($rule['pattern'], $uri, $m) || ! isset($m['code'])) {
                continue;
            }

            $code = RecordLookup::normalise($m['code']);
            $url = match ($rule['type'] ?? 'any') {
                'certificate' => ($c = $this->lookup->certificate($code)) ? RecordLookup::certificateUrl($c) : null,
                'video' => ($v = $this->lookup->video($code)) ? RecordLookup::videoUrl($v) : null,
                default => count($found = $this->lookup->find($code)) === 1 ? $found[0]->url : null,
            };

            if ($url !== null && $url !== $request->fullUrl()) {
                return redirect()->to($url, 301);
            }

            return redirect()->to(RecordLookup::searchUrl($code));
        }

        return $next($request);
    }
}
