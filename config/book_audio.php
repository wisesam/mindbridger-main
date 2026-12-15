<?php
// Use a deployed project environment when the default interpreter is requested.
// Preserve explicit paths from Apache, PHP-FPM or .env, including Windows.
$audioPython = trim((string) env('BOOK_AUDIO_PYTHON', 'python3'));
if (in_array($audioPython, ['python3', 'python'], true)) {
    $suffix = PHP_OS_FAMILY === 'Windows' ? '/Scripts/python.exe' : '/bin/python';
    foreach (['.venv-audio-315', '.venv-audio'] as $directory) {
        $candidate = base_path($directory . $suffix);
        if (@is_file($candidate) && @is_executable($candidate)) {
            $audioPython = $candidate;
            break;
        }
    }
}
return [
    'enabled' => env('BOOK_AUDIO_ENABLED', false),
    'key' => env('OPENAI_API_KEY'),
    'python' => $audioPython,
    'ffmpeg' => env('BOOK_AUDIO_FFMPEG', 'ffmpeg'),
    'model' => env('BOOK_AUDIO_MODEL', 'gpt-realtime-2.1-mini'),
    'voice' => env('BOOK_AUDIO_VOICE', 'marin'),
    'daily' => (int) env('BOOK_AUDIO_DAILY_SEGMENTS', 100),
    'languages' => ['10' => 'en', '1040' => 'id'],
];
