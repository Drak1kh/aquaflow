<?php

namespace App\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentResponse
{
    public static function make(Request $request, string $path, ?string $name = null, bool $inlineByDefault = false): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        $inline = ! $request->boolean('download')
            && ($inlineByDefault || $request->boolean('preview'))
            && in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true);

        return $disk->response($path, $name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }
}
