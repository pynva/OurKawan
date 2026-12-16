<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicMediaController extends Controller
{
    public function show(string $path): BinaryFileResponse
    {
        abort_unless(
            preg_match('#\A(?:reports|report-evidence)/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpg|jpeg|png|webp)\z#i', $path) === 1,
            404,
        );

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
