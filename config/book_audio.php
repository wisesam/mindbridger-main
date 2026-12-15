<?php
return [
    'enabled' => env('BOOK_AUDIO_ENABLED', false),
    'key' => env('OPENAI_API_KEY'),
    'python' => env('BOOK_AUDIO_PYTHON', 'python3'),
    'ffmpeg' => env('BOOK_AUDIO_FFMPEG', 'ffmpeg'),
    'model' => env('BOOK_AUDIO_MODEL', 'gpt-realtime-2.1-mini'),
    'voice' => env('BOOK_AUDIO_VOICE', 'marin'),
    'daily' => (int) env('BOOK_AUDIO_DAILY_SEGMENTS', 100),
    'languages' => ['10' => 'en', '1040' => 'id'],
];
