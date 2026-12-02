<?php

namespace App\Support;

class BrandAssets
{
    public const LOGO_PATH = 'images/Logo.png';

    private const FAVICON_PATH = 'images/Favicon.png';

    public static function logoUrl(): string
    {
        return self::versionedUrl(self::LOGO_PATH);
    }

    public static function faviconUrl(): string
    {
        return self::versionedUrl(self::FAVICON_PATH);
    }

    private static function versionedUrl(string $path): string
    {
        return asset($path).'?v='.filemtime(public_path($path));
    }
}
