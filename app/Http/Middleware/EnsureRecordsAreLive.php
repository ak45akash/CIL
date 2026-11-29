<?php

namespace App\Http\Middleware;

use App\Support\Records\RecordLookup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Search and result pages answer 404 in production until CIL_SEARCH_ENABLED is set. */
class EnsureRecordsAreLive
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(RecordLookup::isLive(), 404);

        return $next($request);
    }
}
