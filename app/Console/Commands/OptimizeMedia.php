<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\WebsiteSetting;
use App\Services\MediaOptimizer;
use Illuminate\Console\Command;

class OptimizeMedia extends Command
{
    protected $signature = 'media:optimize
        {--images-only : Only convert stored JPG/PNG images to WebP}
        {--videos-only : Only compress stored product videos}';

    protected $description = 'Convert stored catalogue images to WebP and compress stored product videos.';

    public function handle(MediaOptimizer $optimizer): int
    {
        $imagesOnly = (bool) $this->option('images-only');
        $videosOnly = (bool) $this->option('videos-only');
        $runImages = ! $videosOnly;
        $runVideos = ! $imagesOnly;

        if ($runImages) {
            if (! $optimizer->canConvertImages()) {
                $this->warn('PHP GD (with WebP) or Imagick is not available in this PHP runtime.');
            } else {
                $converted = 0;

                foreach (ProductImage::query()->cursor() as $image) {
                    $newPath = $optimizer->convertStoredImageToWebp(
                        $image->path,
                        'public',
                        (int) config('media.image.max_dimension', 1600),
                    );
                    if ($newPath !== null) {
                        $image->update(['path' => $newPath]);
                        $converted++;
                    }
                }

                foreach (Category::query()->whereNotNull('image_path')->cursor() as $category) {
                    $newPath = $optimizer->convertStoredImageToWebp(
                        $category->image_path,
                        'public',
                        (int) config('media.image.max_dimension', 1600),
                    );
                    if ($newPath !== null) {
                        $category->update(['image_path' => $newPath]);
                        $converted++;
                    }
                }

                $setting = WebsiteSetting::query()->first();
                if ($setting?->logo_path) {
                    $newLogoPath = $optimizer->convertStoredImageToWebp(
                        $setting->logo_path,
                        'public',
                        (int) config('media.image.logo_max_dimension', 800),
                    );
                    if ($newLogoPath !== null) {
                        $setting->update(['logo_path' => $newLogoPath]);
                        $converted++;
                    }
                }

                $this->info("Images converted to WebP: {$converted}");
            }
        }

        if ($runVideos) {
            if ($optimizer->resolveFfmpegBinary() === null) {
                $this->warn('FFmpeg binary not found in PATH or MEDIA_FFMPEG_PATH; skipping video compression.');
            } else {
                $optimized = 0;

                foreach (Product::query()->whereNotNull('video_path')->cursor() as $product) {
                    $newVideoPath = $optimizer->optimizeStoredVideo((string) $product->video_path, 'public');
                    if ($newVideoPath !== $product->video_path) {
                        $product->update(['video_path' => $newVideoPath]);
                        $optimized++;
                    }
                }

                $this->info("Videos compressed: {$optimized}");
            }
        }

        return self::SUCCESS;
    }
}
