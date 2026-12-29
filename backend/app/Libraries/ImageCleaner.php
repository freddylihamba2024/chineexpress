<?php

namespace App\Libraries;

use App\Exceptions\ApiException;
use GdImage;

/** Réécrit une image : supprime les métadonnées (position GPS, appareil) et tout contenu caché, limite la taille. */
final class ImageCleaner
{
    private const MAX_PIXELS = 24_000_000;

    /** @return string Contenu de l'image, au même format */
    public static function clean(string $path, string $mime, int $maxSide): string
    {
        $size = @getimagesize($path);

        if ($size === false) {
            throw ApiException::validation(['file' => 'Image illisible.']);
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw ApiException::validation(['file' => 'Image trop grande : 24 mégapixels au plus.']);
        }

        // Une photo de 24 mégapixels occupe environ 100 Mo une fois décodée.
        @ini_set('memory_limit', '384M');

        $image = @imagecreatefromstring((string) file_get_contents($path));

        if ($image === false) {
            throw ApiException::validation(['file' => 'Image illisible.']);
        }

        $image = self::fit(self::upright($image, $path, $mime), $maxSide);
        imagesavealpha($image, true);

        ob_start();

        match ($mime) {
            'image/png'  => imagepng($image, null, 7),
            'image/webp' => imagewebp($image, null, 85),
            default      => imagejpeg($image, null, 85),
        };

        return (string) ob_get_clean();
    }

    /** @return string|null Vignette carrée sur fond blanc, en JPEG : le WebP ne s'affiche pas dans toutes les messageries */
    public static function thumbnail(string $path, int $side): ?string
    {
        $image = is_file($path) ? @imagecreatefromstring((string) file_get_contents($path)) : false;

        if ($image === false) {
            return null;
        }

        $image  = self::fit($image, $side);
        $canvas = imagecreatetruecolor($side, $side);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, intdiv($side - imagesx($image), 2), intdiv($side - imagesy($image), 2), 0, 0, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($canvas, null, 82);

        return (string) ob_get_clean();
    }

    /** L'orientation est une métadonnée : il faut l'appliquer avant de la perdre. */
    private static function upright(GdImage $image, string $path, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((int) ((@exif_read_data($path) ?: [])['Orientation'] ?? 1)) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private static function fit(GdImage $image, int $maxSide): GdImage
    {
        imagepalettetotruecolor($image);
        $ratio = $maxSide / max(imagesx($image), imagesy($image));

        if ($ratio >= 1) {
            return $image;
        }

        return imagescale($image, max(1, (int) round(imagesx($image) * $ratio)), max(1, (int) round(imagesy($image) * $ratio))) ?: $image;
    }
}
