<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CertificateResource;
use App\Http\Resources\Api\V1\VideographyItemResource;
use App\Support\Records\RecordLookup;
use App\Support\Records\RecordMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public certificate / video lookups. Same rules as the website (RecordLookup). */
class RecordController extends Controller
{
    public function __construct(private readonly RecordLookup $lookup) {}

    public function search(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:191']]);
        $raw = trim($request->string('code')->toString());
        $code = RecordLookup::normalise($raw);

        return $this->cached(response()->json(['data' => [
            'query' => mb_substr($code, 0, RecordLookup::MAX_LENGTH),
            'matches' => array_map(fn (RecordMatch $m) => [
                'type' => $m->type,
                'code' => $m->code,
                'label' => $m->label,
                'api_url' => $m->type === 'certificate'
                    ? route('api.v1.certificates.show', $m->code)
                    : route('api.v1.videography.show', $m->code),
                'web_url' => $m->url,
            ], $this->lookup->find($raw)),
        ]]));
    }

    public function certificate(string $code): JsonResponse
    {
        $certificate = $this->lookup->certificate($code);
        abort_if($certificate === null, 404);

        // An old code (alias) returns the record under its current code.
        return $this->cached((new CertificateResource($certificate->load(['reportMedia', 'imageMedia.derivatives'])))->response());
    }

    public function video(string $code): JsonResponse
    {
        $item = $this->lookup->video($code);
        abort_if($item === null, 404);

        return $this->cached((new VideographyItemResource($item->load(['videoMedia.derivatives', 'posterMedia.derivatives'])))->response());
    }

    private function cached(JsonResponse $response): JsonResponse
    {
        return $response->setPublic()->setMaxAge(60)->header('X-Robots-Tag', 'noindex');
    }
}
