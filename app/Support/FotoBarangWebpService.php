<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class FotoBarangWebpService
{
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];

    /**
     * Konversi gambar upload menjadi format WebP, perbaiki orientasi EXIF,
     * perkecil dimensi (maks. 1280px), dan kompresi ukuran secara adaptif.
     */
    public static function simpanWebp(UploadedFile $file, ?string $label = null, string $prefix = 'barang'): ?string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath) || !function_exists('imagewebp')) {
            return null;
        }

        $directory = storage_path('app/public/foto_barang');
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $image = null;

        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('imagecreatefromjpeg')) {
            $image = @imagecreatefromjpeg($realPath);
        } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
            $image = @imagecreatefrompng($realPath);
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $image = @imagecreatefromwebp($realPath);
        } elseif ($ext === 'gif' && function_exists('imagecreatefromgif')) {
            $image = @imagecreatefromgif($realPath);
        } elseif ($ext === 'bmp' && function_exists('imagecreatefrombmp')) {
            $image = @imagecreatefrombmp($realPath);
        }

        if (!$image && function_exists('imagecreatefromstring')) {
            $rawBytes = @file_get_contents($realPath);
            if ($rawBytes !== false) {
                $image = @imagecreatefromstring($rawBytes);
            }
        }

        if (!$image) {
            return null;
        }

        // Perbaiki orientasi foto kamera HP (EXIF Orientation)
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($realPath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $rotated = @imagerotate($image, 180, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                } elseif ($orientation === 6) {
                    $rotated = @imagerotate($image, -90, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                } elseif ($orientation === 8) {
                    $rotated = @imagerotate($image, 90, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (!imageistruecolor($image) && function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($image);
        }
        @imagealphablending($image, true);
        @imagesavealpha($image, true);

        // Perkecil dimensi proporsional (maks. 1280px)
        $origW = imagesx($image);
        $origH = imagesy($image);
        $maxDim = 1280;

        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / max($origW, 1), $maxDim / max($origH, 1));
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($image);
            $image = $resized;
        }

        $baseLabel = $label ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $cleanName = substr(preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $baseLabel), 0, 42) ?: 'foto';
        $cleanPrefix = preg_replace('/[^a-z0-9]/', '', strtolower($prefix)) ?: 'barang';
        $filename = $cleanPrefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '_' . $cleanName . '.webp';
        $filepath = $directory . '/' . $filename;

        $saved = @imagewebp($image, $filepath, 78);
        if ($saved && is_file($filepath)) {
            clearstatcache(true, $filepath);
            if (@filesize($filepath) > 250 * 1024) {
                @imagewebp($image, $filepath, 65);
                clearstatcache(true, $filepath);
            }
            if (@filesize($filepath) > 350 * 1024) {
                @imagewebp($image, $filepath, 52);
                clearstatcache(true, $filepath);
            }
        }

        imagedestroy($image);

        if (!$saved || !is_file($filepath)) {
            return null;
        }

        return 'foto_barang/' . $filename;
    }

    public static function hapus(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $cleanName = basename(trim($relativePath));
        if ($cleanName === '' || str_contains($cleanName, '..')) {
            return;
        }
        $baseDir = realpath(storage_path('app/public/foto_barang'));
        $fullPath = storage_path('app/public/foto_barang/' . $cleanName);
        $realFull = realpath($fullPath);
        if ($baseDir !== false && $realFull !== false && str_starts_with($realFull, $baseDir) && is_file($realFull)) {
            @unlink($realFull);
        }
    }
}
