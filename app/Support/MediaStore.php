<?php

namespace App\Support;

use App\Models\MediaAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/**
 * Decodes base64 data-URI payloads, compresses raster images via
 * Intervention Image, and returns attributes ready for media_attachments.
 */
class MediaStore
{
    /**
     * Process a single base64 data-URI payload.
     *
     * @return array{filename: string, mime_type: string, media_type: string, size_bytes: int, data: string}|null
     */
    public static function process(string $dataUri, string $declaredType, ?string $filename = null, int $maxDimension = 1600): ?array
    {
        if (! preg_match('/^data:([a-zA-Z0-9!#$&^_.+-]+\/[a-zA-Z0-9!#$&^_.+-]+);base64,(.+)$/s', $dataUri, $matches)) {
            return null;
        }

        $mime = strtolower($matches[1]);
        $payload = $matches[2];

        $mediaType = match (true) {
            str_starts_with($mime, 'image/') => 'photo',
            str_starts_with($mime, 'video/') => 'video',
            $mime === 'application/pdf' => 'pdf',
            default => $declaredType,
        };

        // Only serve/accept mimes we whitelist — anything else (e.g. text/html
        // smuggled in via a forged declared type) must be rejected outright,
        // since attachments are streamed back inline on this origin.
        $mimeAllowed = match ($mediaType) {
            'photo' => str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml',
            'video' => in_array($mime, ['video/mp4', 'video/webm', 'video/quicktime'], true),
            'pdf' => $mime === 'application/pdf',
            default => false,
        };

        if (! $mimeAllowed) {
            return null;
        }

        $binary = base64_decode($payload, true);

        if ($binary === false || $binary === '') {
            return null;
        }

        $data = $payload;

        if ($mediaType === 'photo') {
            try {
                [$binary, $mime] = self::compressImage($binary, $mime, $maxDimension);
                $data = base64_encode($binary);
            } catch (\Throwable) {
                return null;
            }
        }

        return [
            'filename' => $filename ?: 'upload-'.now()->format('YmdHis').'.'.self::extensionFor($mime),
            'mime_type' => $mime,
            'media_type' => $mediaType,
            'size_bytes' => strlen($binary),
            'data' => $data,
        ];
    }

    /**
     * Raise per-request limits before writing large base64 media payloads.
     * max_allowed_packet is set at SESSION scope: SET GLOBAL requires SUPER
     * (unavailable on shared/staging hosts) while SET SESSION works for any
     * user and can exceed the global value for this connection only.
     */
    public static function prepareConnection(): void
    {
        // Base64 media payloads can reach tens of MB; raise the limit for this request only.
        ini_set('memory_limit', '512M');

        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        try {
            DB::statement('SET GLOBAL max_allowed_packet = 67108864');
        } catch (\Throwable) {
            // Without privileges the session-level raise below still applies.
        }

        try {
            DB::statement('SET SESSION max_allowed_packet = 67108864');
        } catch (\Throwable) {
            // Without privileges the insert will fail cleanly instead of corrupting the session.
        }
    }

    /**
     * Persist all validated media_base64 payloads from the request.
     *
     * @param  array<string, mixed>  $context
     */
    public static function persistUploads(Request $request, array $context): int
    {
        self::prepareConnection();

        $stored = 0;

        foreach ((array) $request->input('media_base64', []) as $item) {
            $payload = self::process(
                (string) ($item['data'] ?? ''),
                (string) ($item['type'] ?? 'photo'),
                isset($item['name']) ? (string) $item['name'] : null,
            );

            if ($payload === null) {
                continue;
            }

            MediaAttachment::create([...$context, ...$payload]);
            $stored++;
        }

        return $stored;
    }

    /**
     * Compress an uploaded avatar image into a base64 data URI.
     */
    public static function avatarDataUri(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        try {
            [$binary, $mime] = self::compressImage(
                (string) file_get_contents($file->getRealPath()),
                $file->getMimeType() ?: 'image/jpeg',
                512,
            );
        } catch (\Throwable) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }

    /**
     * Compress a raster image, downscaling to the given max dimension.
     *
     * @return array{0: string, 1: string}
     */
    public static function compressImage(string $binary, string $mime, int $maxDimension = 1600): array
    {
        $image = ImageManager::gd()->read($binary)->scaleDown(width: $maxDimension, height: $maxDimension);

        $encoded = match ($mime) {
            'image/png' => $image->encode(new PngEncoder),
            'image/webp' => $image->encode(new WebpEncoder(quality: 75)),
            default => $image->encode(new JpegEncoder(quality: 75)),
        };

        return [(string) $encoded, $encoded->mediaType()];
    }

    private static function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            'application/pdf' => 'pdf',
            'application/octet-stream' => 'bin',
            default => 'jpg',
        };
    }
}
