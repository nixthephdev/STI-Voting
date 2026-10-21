<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class StoreUploadedImage
{
    /** jpg/png/webp, max 2 MB. Shared by every image upload form. */
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    /**
     * Crops to a square, resizes and re-encodes to WebP on the public disk.
     * Re-encoding also strips anything smuggled inside the original file.
     */
    public function handle(UploadedFile $file, string $directory, int $size = 400, ?string $replace = null): string
    {
        $image = (new ImageManager(new Driver))->read($file->getRealPath())->cover($size, $size);

        $path = $directory.'/'.Str::uuid().'.webp';
        Storage::disk('public')->put($path, (string) $image->toWebp(85));

        if ($replace) {
            Storage::disk('public')->delete($replace);
        }

        return $path;
    }
}
