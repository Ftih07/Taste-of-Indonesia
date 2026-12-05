<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Draws simple branded images for demo data (the repository ships no
 * photos): a warm gradient with the name in white. Saved as WebP on the
 * public disk under demo/.
 */
class PlaceholderImage
{
    private const PALETTES = [
        ['#f0641f', '#b9380b'], // brand orange
        ['#c2410c', '#7c2d12'], // sambal
        ['#d97706', '#92400e'], // turmeric
        ['#15803d', '#14532d'], // pandan
        ['#0f766e', '#134e4a'], // teal
        ['#9f1239', '#4c0519'], // rendang
        ['#1d4ed8', '#1e3a8a'], // batik blue
        ['#0d0d25', '#3f3f5c'], // ink
    ];

    public static function make(string $folder, string $title, ?string $caption = null, int $width = 800, int $height = 600, ?string $file = null, bool $plate = false): string
    {
        [$from, $to] = self::PALETTES[crc32($title) % count(self::PALETTES)];
        $image = imagecreatetruecolor($width, $height);

        // Diagonal gradient.
        [$r1, $g1, $b1] = sscanf($from, '#%02x%02x%02x');
        [$r2, $g2, $b2] = sscanf($to, '#%02x%02x%02x');
        for ($y = 0; $y < $height; $y++) {
            $t = $y / max(1, $height - 1);
            $color = imagecolorallocate($image, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
            imageline($image, 0, $y, $width, $y, $color);
        }

        // Soft "plate" circles.
        $light = imagecolorallocatealpha($image, 255, 255, 255, 110);
        imagefilledellipse($image, (int) ($width * 0.82), (int) ($height * 0.2), (int) ($height * 0.9), (int) ($height * 0.9), $light);
        imagefilledellipse($image, (int) ($width * 0.1), (int) ($height * 0.95), (int) ($height * 0.6), (int) ($height * 0.6), $light);

        if ($plate) {
            // A "plate" in the middle keeps the initials readable however the image is cropped.
            $diameter = (int) (min($width, $height) * 0.62);
            imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), $diameter + 24, $diameter + 24, imagecolorallocatealpha($image, 0, 0, 0, 105));
            imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), $diameter, $diameter, imagecolorallocatealpha($image, 255, 255, 255, 85));
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $muted = imagecolorallocatealpha($image, 255, 255, 255, 40);
        $serif = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Bold.ttf');
        $sans = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        $size = mb_strlen($title) <= 3
            ? (int) (min($width, $height) * 0.22)
            : (int) min($height * 0.11, $width * 0.9 / max(8, mb_strlen($title)) * 1.6);
        $lines = self::wrap($title, $serif, $size, (int) ($width * 0.7));
        $lineHeight = (int) ($size * 1.3);
        $y = (int) (($height - $lineHeight * count($lines)) / 2 + $size);

        foreach ($lines as $line) {
            $box = imagettfbbox($size, 0, $serif, $line);
            imagettftext($image, $size, 0, (int) (($width - ($box[2] - $box[0])) / 2), $y, $white, $serif, $line);
            $y += $lineHeight;
        }

        if ($caption) {
            $captionSize = (int) max(12, $size * 0.32);
            $box = imagettfbbox($captionSize, 0, $sans, $caption);
            imagettftext($image, $captionSize, 0, (int) (($width - ($box[2] - $box[0])) / 2), (int) ($y + $captionSize * 0.6), $muted, $sans, $caption);
        }

        ob_start();
        imagewebp($image, null, 82);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        $path = "demo/{$folder}/".Str::slug($file ?? $title).'.webp';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /**
     * Initials on a coloured background (logos, covers, product photos), so
     * nothing important is lost when a page crops the image.
     */
    public static function initials(string $folder, string $name, int $width = 400, int $height = 400, bool $plate = false): string
    {
        $words = collect(preg_split('/\s+/', (string) preg_replace('/[^\pL\s]/u', '', $name)))->filter();
        $initials = $words->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->join('');

        return self::make($folder, $initials, null, $width, $height, $name, $plate);
    }

    public static function logo(string $name): string
    {
        return self::initials('logos', $name);
    }

    /**
     * @return list<string>
     */
    private static function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';

        foreach (explode(' ', $text) as $word) {
            $candidate = trim("{$line} {$word}");
            $box = imagettfbbox($size, 0, $font, $candidate);

            if ($line !== '' && $maxWidth < $box[2] - $box[0]) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        return [...$lines, $line];
    }
}
