<?php

return [
    'image' => [
        'webp_quality' => (int) env('MEDIA_WEBP_QUALITY', 82),
        'max_dimension' => (int) env('MEDIA_IMAGE_MAX_DIMENSION', 1600),
        'logo_max_dimension' => (int) env('MEDIA_LOGO_MAX_DIMENSION', 800),
    ],
    'video' => [
        'ffmpeg_path' => env('MEDIA_FFMPEG_PATH'),
        'format' => env('MEDIA_VIDEO_FORMAT', 'mp4'),
        'max_width' => (int) env('MEDIA_VIDEO_MAX_WIDTH', 720),
        'max_landscape_width' => (int) env('MEDIA_VIDEO_MAX_LANDSCAPE_WIDTH', 1280),
        'crf' => (int) env('MEDIA_VIDEO_CRF', 28),
        'webm_crf' => (int) env('MEDIA_VIDEO_WEBM_CRF', 34),
        'preset' => env('MEDIA_VIDEO_PRESET', 'medium'),
        'audio_bitrate' => env('MEDIA_VIDEO_AUDIO_BITRATE', '96k'),
        'timeout_seconds' => (int) env('MEDIA_VIDEO_TIMEOUT', 180),
    ],
];
