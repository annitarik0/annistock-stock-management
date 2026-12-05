<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores validated image uploads on the public disk.
 *
 * The file name is random and its extension comes from the detected MIME type,
 * never from the client, so an upload can only ever be served as an image.
 */
class ImageUpload
{
    /** Validation rules shared by every image upload in the app. */
    public const RULES = ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'];

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * Store the file and return its public path ("storage/<dir>/<name>.<ext>").
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $extension = self::EXTENSIONS[$file->getMimeType()] ?? null;

        if ($extension === null) {
            throw new \InvalidArgumentException('Only JPEG, PNG, GIF and WebP images can be stored.');
        }

        $path = $file->storeAs($directory, Str::random(40).'.'.$extension, 'public');

        return 'storage/'.$path;
    }

    /** Delete a file previously stored with store(). Other paths are ignored. */
    public static function delete(?string $publicPath): void
    {
        if ($publicPath && str_starts_with($publicPath, 'storage/') && ! str_contains($publicPath, '..')) {
            Storage::disk('public')->delete(substr($publicPath, strlen('storage/')));
        }
    }
}
