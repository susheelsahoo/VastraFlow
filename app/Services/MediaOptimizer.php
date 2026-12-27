<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class MediaOptimizer
{
    public function storeOptimizedImage(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        ?int $maxDimension = null,
        ?int $quality = null,
    ): string {
        $directory = trim($directory, '/');
        $maxDimension ??= (int) config('media.image.max_dimension', 1600);
        $quality ??= (int) config('media.image.webp_quality', 82);

        $realPath = $file->getRealPath();
        $mimeType = strtolower((string) $file->getMimeType());
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (is_string($realPath) && is_file($realPath) && $mimeType !== 'image/svg+xml' && $extension !== 'svg') {
            $webpBinary = $this->encodeFileToWebp($realPath, $maxDimension, $quality);

            if ($webpBinary !== null) {
                $targetPath = $directory.'/'.Str::random(40).'.webp';
                Storage::disk($disk)->makeDirectory($directory);
                Storage::disk($disk)->put($targetPath, $webpBinary);

                return $targetPath;
            }
        }

        $fallback = $file->store($directory, $disk);
        if (! is_string($fallback)) {
            throw new \RuntimeException('The uploaded image could not be stored.');
        }

        return $fallback;
    }

    public function convertStoredImageToWebp(
        string $relativePath,
        string $disk = 'public',
        ?int $maxDimension = null,
        ?int $quality = null,
    ): ?string {
        $extension = strtolower((string) pathinfo($relativePath, PATHINFO_EXTENSION));
        if (in_array($extension, ['webp', 'svg'], true)) {
            return null;
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($relativePath)) {
            return null;
        }

        $fullPath = $storage->path($relativePath);
        if (! is_file($fullPath)) {
            return null;
        }

        $maxDimension ??= (int) config('media.image.max_dimension', 1600);
        $quality ??= (int) config('media.image.webp_quality', 82);

        $webpBinary = $this->encodeFileToWebp($fullPath, $maxDimension, $quality);
        if ($webpBinary === null) {
            return null;
        }

        $directory = trim((string) pathinfo($relativePath, PATHINFO_DIRNAME), '/.');
        $filename = pathinfo($relativePath, PATHINFO_FILENAME);
        $targetPath = ($directory !== '' ? $directory.'/' : '').$filename.'.webp';

        if ($targetPath === $relativePath) {
            return null;
        }

        $storage->put($targetPath, $webpBinary);
        $storage->delete($relativePath);

        return $targetPath;
    }

    public function optimizeStoredVideo(string $relativePath, string $disk = 'public'): string
    {
        $ffmpeg = $this->resolveFfmpegBinary();
        if ($ffmpeg === null) {
            return $relativePath;
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($relativePath)) {
            return $relativePath;
        }

        $sourceFullPath = $storage->path($relativePath);
        if (! is_file($sourceFullPath)) {
            return $relativePath;
        }

        $originalSize = filesize($sourceFullPath);
        if ($originalSize === false || $originalSize < 1024) {
            return $relativePath;
        }

        $format = strtolower((string) config('media.video.format', 'mp4')) === 'webm' ? 'webm' : 'mp4';
        $directory = trim((string) pathinfo($relativePath, PATHINFO_DIRNAME), '/.');
        $filename = pathinfo($relativePath, PATHINFO_FILENAME);
        $targetRelativePath = ($directory !== '' ? $directory.'/' : '').$filename.'.'.$format;

        $tempOutputPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'vf_opt_'.Str::random(12).'.'.$format;
        $maxLandscapeWidth = max(320, (int) config('media.video.max_landscape_width', 1280));
        $maxPortraitWidth = max(320, (int) config('media.video.max_width', 720));
        $scaleFilter = sprintf(
            "scale='if(gt(iw,ih),min(%d,iw),min(%d,iw))':-2,scale=trunc(iw/2)*2:trunc(ih/2)*2",
            $maxLandscapeWidth,
            $maxPortraitWidth,
        );

        $command = [$ffmpeg, '-y', '-i', $sourceFullPath, '-vf', $scaleFilter];

        if ($format === 'webm') {
            $command = array_merge($command, [
                '-c:v', 'libvpx-vp9',
                '-crf', (string) config('media.video.webm_crf', 34),
                '-b:v', '0',
                '-row-mt', '1',
                '-c:a', 'libopus',
                '-b:a', '64k',
                $tempOutputPath,
            ]);
        } else {
            $command = array_merge($command, [
                '-c:v', 'libx264',
                '-crf', (string) config('media.video.crf', 28),
                '-preset', (string) config('media.video.preset', 'medium'),
                '-pix_fmt', 'yuv420p',
                '-movflags', '+faststart',
                '-c:a', 'aac',
                '-b:a', (string) config('media.video.audio_bitrate', '96k'),
                $tempOutputPath,
            ]);
        }

        try {
            $process = new Process($command);
            $process->setTimeout(max(30, (int) config('media.video.timeout_seconds', 180)));
            $process->run();

            if (! $process->isSuccessful() || ! is_file($tempOutputPath)) {
                return $relativePath;
            }

            $compressedSize = filesize($tempOutputPath);
            if ($compressedSize === false || $compressedSize === 0 || $compressedSize >= $originalSize) {
                return $relativePath;
            }

            $targetFullPath = $storage->path($targetRelativePath);
            $storage->makeDirectory($directory);
            if (! @rename($tempOutputPath, $targetFullPath)) {
                if (! @copy($tempOutputPath, $targetFullPath)) {
                    return $relativePath;
                }
            }

            if ($targetRelativePath !== $relativePath) {
                $storage->delete($relativePath);
            }

            return $targetRelativePath;
        } catch (Throwable) {
            return $relativePath;
        } finally {
            if (is_file($tempOutputPath)) {
                @unlink($tempOutputPath);
            }
        }
    }

    public function canConvertImages(): bool
    {
        return $this->hasImagickWebp() || $this->hasGdWebp();
    }

    public function resolveFfmpegBinary(): ?string
    {
        $configured = config('media.video.ffmpeg_path');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $finder = new ExecutableFinder;
        $discovered = $finder->find('ffmpeg');

        return is_string($discovered) && $discovered !== '' ? $discovered : null;
    }

    private function encodeFileToWebp(string $filePath, int $maxDimension, int $quality): ?string
    {
        if ($this->hasImagickWebp()) {
            $binary = $this->encodeWithImagick($filePath, $maxDimension, $quality);
            if ($binary !== null) {
                return $binary;
            }
        }

        if ($this->hasGdWebp()) {
            return $this->encodeWithGd($filePath, $maxDimension, $quality);
        }

        return null;
    }

    private function hasImagickWebp(): bool
    {
        if (! class_exists(\Imagick::class)) {
            return false;
        }

        try {
            return in_array('WEBP', \Imagick::queryFormats('WEBP'), true);
        } catch (Throwable) {
            return false;
        }
    }

    private function hasGdWebp(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    private function encodeWithImagick(string $filePath, int $maxDimension, int $quality): ?string
    {
        try {
            $imagick = new \Imagick($filePath);
            $imagick->autoOrient();
            $width = $imagick->getImageWidth();
            $height = $imagick->getImageHeight();

            if ($maxDimension > 0 && ($width > $maxDimension || $height > $maxDimension)) {
                $imagick->resizeImage($maxDimension, $maxDimension, \Imagick::FILTER_LANCZOS, 1, true);
            }

            $imagick->stripImage();
            $imagick->setImageFormat('webp');
            $imagick->setImageCompressionQuality(max(1, min(100, $quality)));
            $blob = $imagick->getImageBlob();
            $imagick->clear();
            $imagick->destroy();

            return $blob !== '' ? $blob : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function encodeWithGd(string $filePath, int $maxDimension, int $quality): ?string
    {
        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        try {
            $image = $this->applyExifOrientationGd($image, $filePath);

            if (! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }
            imagealphablending($image, false);
            imagesavealpha($image, true);

            $width = imagesx($image);
            $height = imagesy($image);

            if ($maxDimension > 0 && ($width > $maxDimension || $height > $maxDimension)) {
                $scale = min($maxDimension / $width, $maxDimension / $height);
                $targetWidth = max(1, (int) round($width * $scale));
                $targetHeight = max(1, (int) round($height * $scale));
                $resized = imagecreatetruecolor($targetWidth, $targetHeight);

                if ($resized !== false) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                    imagefilledrectangle($resized, 0, 0, $targetWidth, $targetHeight, $transparent);
                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
                    imagedestroy($image);
                    $image = $resized;
                }
            }

            ob_start();
            $encoded = @imagewebp($image, null, max(1, min(100, $quality)));
            $binary = ob_get_clean();

            return $encoded && is_string($binary) && $binary !== '' ? $binary : null;
        } catch (Throwable) {
            return null;
        } finally {
            imagedestroy($image);
        }
    }

    private function applyExifOrientationGd(\GdImage $image, string $filePath): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($filePath);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };

        if ($angle === null) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }
}
