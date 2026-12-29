<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\MediaOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductVideoUploadController extends Controller
{
    private const MAX_TOTAL_BYTES = 52_428_800; // 50 MB

    private const TMP_DIRECTORY = 'products/videos/tmp';

    private const CHUNKS_DIRECTORY = 'products/videos/chunks';

    public function __invoke(Request $request, MediaOptimizer $mediaOptimizer): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-f0-9-]{16,64}$/i'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:127'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:128'],
            'extension' => ['required', 'string', Rule::in(['mp4', 'webm', 'mov'])],
            'chunk' => ['required', 'file', 'max:5120'],
        ]);

        $uploadId = strtolower($validated['upload_id']);
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $extension = strtolower($validated['extension']);

        if ($chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Invalid video chunk index.'], 422);
        }

        $disk = Storage::disk('public');
        if ($chunkIndex === 0) {
            $this->cleanupStaleTempUploads($disk->path(self::TMP_DIRECTORY));
            $this->cleanupStaleTempUploads($disk->path(self::CHUNKS_DIRECTORY), directories: true);
        }

        $chunkDirRelative = self::CHUNKS_DIRECTORY.'/'.$uploadId;
        /** @var UploadedFile $chunkFile */
        $chunkFile = $request->file('chunk');
        $disk->putFileAs($chunkDirRelative, $chunkFile, $chunkIndex.'.part');

        $tmpRelativePath = self::TMP_DIRECTORY.'/'.$uploadId.'.'.$extension;
        if ($disk->exists($tmpRelativePath)) {
            $disk->deleteDirectory($chunkDirRelative);

            return response()->json([
                'complete' => true,
                'path' => $tmpRelativePath,
                'url' => $disk->url($tmpRelativePath),
            ]);
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            if (! $disk->exists($chunkDirRelative.'/'.$i.'.part')) {
                return response()->json([
                    'complete' => false,
                    'chunk_index' => $chunkIndex,
                ]);
            }
        }

        $lockRelativePath = self::CHUNKS_DIRECTORY.'/'.$uploadId.'.lock';
        $disk->makeDirectory(self::CHUNKS_DIRECTORY);
        $lockFullPath = $disk->path($lockRelativePath);
        $lockHandle = fopen($lockFullPath, 'c+');

        if ($lockHandle === false) {
            return response()->json(['message' => 'Unable to coordinate video upload.'], 500);
        }

        try {
            if (! flock($lockHandle, LOCK_EX)) {
                return response()->json(['message' => 'Unable to lock video assembly.'], 500);
            }

            if ($disk->exists($tmpRelativePath)) {
                return response()->json([
                    'complete' => true,
                    'path' => $tmpRelativePath,
                    'url' => $disk->url($tmpRelativePath),
                ]);
            }

            $totalBytes = 0;
            for ($i = 0; $i < $totalChunks; $i++) {
                $partPath = $chunkDirRelative.'/'.$i.'.part';
                if (! $disk->exists($partPath)) {
                    return response()->json([
                        'complete' => false,
                        'chunk_index' => $chunkIndex,
                    ]);
                }

                $totalBytes += $disk->size($partPath);
                if ($totalBytes > self::MAX_TOTAL_BYTES) {
                    $disk->deleteDirectory($chunkDirRelative);

                    return response()->json(['message' => 'Product video cannot exceed 50 MB.'], 422);
                }
            }

            $disk->makeDirectory(self::TMP_DIRECTORY);
            $tmpFullPath = $disk->path($tmpRelativePath);
            $targetHandle = fopen($tmpFullPath, 'wb');
            if ($targetHandle === false) {
                return response()->json(['message' => 'Unable to store uploaded video.'], 500);
            }

            try {
                for ($i = 0; $i < $totalChunks; $i++) {
                    $partFullPath = $disk->path($chunkDirRelative.'/'.$i.'.part');
                    $partHandle = fopen($partFullPath, 'rb');
                    if ($partHandle === false) {
                        throw new \RuntimeException('Failed to read uploaded video chunk.');
                    }
                    stream_copy_to_stream($partHandle, $targetHandle);
                    fclose($partHandle);
                }
            } finally {
                fclose($targetHandle);
                $disk->deleteDirectory($chunkDirRelative);
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($tmpFullPath) ?: '';
            $allowedMimes = ['video/mp4', 'video/webm', 'video/quicktime', 'application/mp4', 'video/x-m4v'];

            if (! in_array($detectedMime, $allowedMimes, true)) {
                $disk->delete($tmpRelativePath);

                return response()->json(['message' => 'Unsupported video format. Please upload MP4, WebM, or MOV.'], 422);
            }

            $optimizedTmpPath = $mediaOptimizer->optimizeStoredVideo($tmpRelativePath, 'public');

            return response()->json([
                'complete' => true,
                'path' => $optimizedTmpPath,
                'url' => $disk->url($optimizedTmpPath),
                'mime_type' => $detectedMime,
            ]);
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
            if (! $disk->exists($chunkDirRelative)) {
                $disk->delete($lockRelativePath);
            }
        }
    }

    private function cleanupStaleTempUploads(string $directory, bool $directories = false): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        $cutoffTimestamp = now()->subDay()->getTimestamp();

        if ($directories) {
            foreach (File::directories($directory) as $subDirectory) {
                if (filemtime($subDirectory) < $cutoffTimestamp) {
                    File::deleteDirectory($subDirectory);
                }
            }

            foreach (File::files($directory) as $file) {
                if ($file->getMTime() < $cutoffTimestamp) {
                    File::delete($file->getPathname());
                }
            }

            return;
        }

        foreach (File::files($directory) as $file) {
            if ($file->getMTime() < $cutoffTimestamp) {
                File::delete($file->getPathname());
            }
        }
    }
}
