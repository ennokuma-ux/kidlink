<?php

return [
    'disk' => env('KIDLINK_MEDIA_DISK', 'local'),
    'max_upload_kb' => (int) env('KIDLINK_MEDIA_MAX_UPLOAD_KB', 4096),
    'max_source_dimension' => (int) env('KIDLINK_MEDIA_MAX_SOURCE_DIMENSION', 4096),
    'photo_size' => (int) env('KIDLINK_MEDIA_PHOTO_SIZE', 512),
    'jpeg_quality' => 88,
];
