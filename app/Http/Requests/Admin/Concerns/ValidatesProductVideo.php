<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Validator;

trait ValidatesProductVideo
{
    /** @return array<string, mixed> */
    protected function videoRules(bool $allowRemoval = false): array
    {
        $rules = [
            'uploaded_video_path' => ['nullable', 'string', 'max:255'],
        ];

        if ($allowRemoval) {
            $rules['remove_video'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    protected function validateUploadedVideo(Validator $validator): void
    {
        if ($validator->errors()->has('uploaded_video_path')) {
            return;
        }

        $uploadedVideoPath = trim((string) $this->input('uploaded_video_path', ''));
        if ($uploadedVideoPath === '') {
            return;
        }

        if (
            ! preg_match('#^products/videos/tmp/[a-f0-9-]{16,64}\.(mp4|webm|mov)$#i', $uploadedVideoPath)
            || ! Storage::disk('public')->exists($uploadedVideoPath)
        ) {
            $validator->errors()->add('uploaded_video_path', 'The uploaded video expired or could not be found. Please upload it again.');
        }
    }
}
