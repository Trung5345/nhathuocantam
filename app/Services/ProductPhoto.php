<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductPhoto
{
    public const SIZE = 640;

    public static function disk(?string $path): ?string
    {
        if (! $path || ! preg_match('~\A(?:products|product-images)/[A-Za-z0-9_-]+\.(?:webp|png|jpe?g)\z~i', $path)) {
            return null;
        }

        return str_starts_with($path, 'products/') ? 'public' : 'local';
    }

    public function store(UploadedFile $file): string
    {
        $bytes = file_get_contents($file->getRealPath());
        $source = $bytes === false ? false : @imagecreatefromstring($bytes);
        if ($source === false) {
            throw new RuntimeException('Không đọc được tệp ảnh.');
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = self::SIZE / max($width, $height);
        $scaledWidth = max(1, (int) round($width * $scale));
        $scaledHeight = max(1, (int) round($height * $scale));
        $image = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled(
            $image, $source, intdiv(self::SIZE - $scaledWidth, 2), intdiv(self::SIZE - $scaledHeight, 2),
            0, 0, $scaledWidth, $scaledHeight, $width, $height,
        );

        ob_start();
        try {
            $success = imagewebp($image, null, 82);
            $webp = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = 'products/'.Str::uuid().'.webp';
        if (! $success || ! $webp || ! Storage::disk('public')->put($path, $webp)) {
            throw new RuntimeException('Không thể lưu ảnh đã chuẩn hóa.');
        }

        return $path;
    }
}
