<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Site settings (school name, campus, logo override) kept in a small JSON file
 * on the private local disk, so no extra table is needed.
 */
class Settings
{
    private const FILE = 'settings.json';

    private const DEFAULTS = [
        'school_name' => 'STI College',
        'campus' => 'STI College Legazpi',
        'logo_path' => null,
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $stored = Storage::disk('local')->exists(self::FILE)
                ? json_decode(Storage::disk('local')->get(self::FILE), true) ?: []
                : [];
            self::$cache = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
        }

        return self::$cache;
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    public static function set(array $values): void
    {
        $merged = array_merge(self::all(), array_intersect_key($values, self::DEFAULTS));
        Storage::disk('local')->put(self::FILE, json_encode($merged, JSON_PRETTY_PRINT));
        self::$cache = $merged;
    }

    /** Uploaded override → public/images/sti-logo.png → null (caller shows the text fallback). */
    public static function logoUrl(): ?string
    {
        $override = self::get('logo_path');
        if ($override && Storage::disk('public')->exists($override)) {
            return Storage::disk('public')->url($override);
        }

        return file_exists(public_path('images/sti-logo.png')) ? asset('images/sti-logo.png') : null;
    }

    /** Absolute filesystem path for DomPDF, which cannot fetch URLs. */
    public static function logoPath(): ?string
    {
        $override = self::get('logo_path');
        if ($override && Storage::disk('public')->exists($override)) {
            return Storage::disk('public')->path($override);
        }

        return file_exists(public_path('images/sti-logo.png')) ? public_path('images/sti-logo.png') : null;
    }
}
