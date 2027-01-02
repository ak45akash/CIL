<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Certificates\BulkUploadCertificates;
use App\Enums\MediaKind;
use App\Http\Controllers\Controller;
use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One file of a bulk certificate upload. The bulk screen sends files one at
 * a time so it can show a live list: waiting, uploading, done or failed with
 * the reason. A failed file never stops the rest of the batch.
 */
class BulkCertificateUploadController extends Controller
{
    public function store(Request $request, BulkUploadCertificates $bulk): JsonResponse
    {
        $user = $request->user();

        if (! $user?->can('create', Certificate::class) || ! $user->can('create', MediaFile::class)) {
            return response()->json([
                'status' => 'failed',
                'message' => 'You do not have permission to upload certificates.',
            ], 403);
        }

        $maxKb = (int) floor(max(MediaKind::Image->maxBytes(), MediaKind::Pdf->maxBytes()) / 1024);

        $request->validate([
            'file' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $file = $request->file('file');

        $result = $bulk->handleOne($user, [
            'path' => $file->getRealPath(),
            'name' => $file->getClientOriginalName(),
        ]);

        return response()->json([
            'name' => $result['name'],
            'code' => $result['code'],
            'status' => $result['status'],
            'message' => $result['message'],
            'url' => $result['status'] === 'created' ? url('/?s='.rawurlencode($result['code'])) : null,
        ]);
    }
}
