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
     * Photos: cropped to a $size square, saved as WebP.
     * Re-encoding also strips anything smuggled inside the original file.
     */
    public function handle(UploadedFile $file, string $directory, int $size = 400, ?string $replace = null): string
    {
        $image = (new ImageManager(new Driver))->read($file->getRealPath())->cover($size, $size);

        return $this->put((string) $image->toWebp(85), $directory, 'webp', $replace);
    }

    /** Logos: aspect ratio kept, saved as PNG so DomPDF can embed it too. */
    public function logo(UploadedFile $file, string $directory, ?string $replace = null): string
    {
        $image = (new ImageManager(new Driver))->read($file->getRealPath())->scaleDown(600, 600);

        return $this->put((string) $image->toPng(), $directory, 'png', $replace);
    }

    private function put(string $contents, string $directory, string $extension, ?string $replace): string
    {
        $path = $directory.'/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $contents);

        if ($replace) {
            Storage::disk('public')->delete($replace);
        }

        return $path;
    }
}
