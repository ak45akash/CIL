<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Api\OpenApi;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'name' => config('app.name').' API',
            'version' => OpenApi::VERSION,
            'documentation' => route('api.v1.openapi'),
        ]]);
    }

    public function openapi(): JsonResponse
    {
        return response()->json(app(OpenApi::class)->document(), options: JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            ->setPublic()->setMaxAge(3600);
    }
}
