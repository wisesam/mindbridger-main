<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;

final class BookAudioAvailability
{
    public static function process(array $command): Process
    {
        return new Process($command, base_path(), [
            'BOOK_AUDIO_FFMPEG' => (string) config('book_audio.ffmpeg', 'ffmpeg'),
            'PYTHONIOENCODING' => 'utf-8',
        ]);
    }

    public static function diagnosticsVisible(): bool
    {
        if (request()->query('audio_debug') === '1' && auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }
        // Preserve the existing local developer check.
        return (bool) config('app.debug') && app()->environment('local')
            && in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
    }

    public static function ready(): bool
    {
        try {
            if (PHP_SAPI !== 'cli' && self::diagnosticsVisible()) {
                return self::diagnostics()['ready'];
            }
            $python = trim((string) config('book_audio.python'));
            $script = base_path('scripts/book_audio.py');
            if (!config('book_audio.enabled') || !trim((string) config('book_audio.key'))
                || $python === '' || !is_file($script) || !is_readable($script)
                || !function_exists('proc_open') || !class_exists(Process::class)) {
                return false;
            }
            $id = hash('sha256', serialize([
                php_uname('n'), PHP_SAPI, config('book_audio.ffmpeg'), $python, $script, filemtime($script), getenv('PATH')
            ]));
            return (bool) Cache::remember('mb-audio-probe-v3:' . $id, 60, function () use ($python, $script) {
                $probe = self::process([$python, $script, '--check']);
                $probe->setTimeout(8);
                $probe->run();
                return $probe->isSuccessful() && trim($probe->getOutput()) === 'audio-ready';
            });
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function diagnostics(): array
    {
        if (PHP_SAPI !== 'cli' && !self::diagnosticsVisible() && !(auth()->check() && auth()->user()->isAdmin())) return ['ready' => false, 'checks' => []];
        // Request-local memoization; never cache the diagnostic across requests.
        $request = request();
        $attribute = 'mb_audio_diagnostics_v1';
        if ($request->attributes->has($attribute)) return $request->attributes->get($attribute);
        $checks = [];
        $add = static function ($name, $ok, $detail = '') use (&$checks) {
            $checks[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
        };
        $safe = static function ($value) {
            $value = (string) $value;
            $key = (string) config('book_audio.key');
            if ($key !== '') $value = str_replace($key, '[redacted]', $value);
            $value = preg_replace('/sk-[A-Za-z0-9_-]+/', '[redacted]', $value);
            return substr(trim($value), 0, 1200);
        };
        $python = trim((string) config('book_audio.python'));
        $script = base_path('scripts/book_audio.py');
        $enabled = (bool) config('book_audio.enabled');
        $keyPresent = trim((string) config('book_audio.key')) !== '';
        $scriptOk = is_file($script) && is_readable($script);
        $proc = function_exists('proc_open');
        $symfony = class_exists(Process::class);
        $add('Laravel configuration cache', null, app()->configurationIsCached()
            ? 'Cached. Run php artisan config:clear after changing interpreter settings.'
            : 'Not cached');
        $candidate = base_path('.venv-audio-315/' . (PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'));
        $found = @is_file($candidate) && @is_executable($candidate);
        $add('Project Python 3.15 environment (optional)', $found ? true : null,
            $safe($candidate) . ($found ? ' (executable)' : ' (missing or inaccessible to PHP)'));
        $add('BOOK_AUDIO_ENABLED', $enabled, $enabled ? 'Enabled' : 'Set BOOK_AUDIO_ENABLED=true');
        $add('OpenAI API key', $keyPresent, $keyPresent ? 'Configured (hidden)' : 'Missing');
        $add('Configured Python command', $python !== '', $safe($python));
        $add('Audio script', $scriptOk, $safe($script));
        $add('PHP proc_open', $proc, PHP_SAPI);
        $add('Symfony Process', $symfony);
        $run = static function (array $command, bool $exact = false) use ($safe) {
            try {
                $p = self::process($command);
                $p->setTimeout(8);
                $p->run();
                $out = trim($p->getOutput());
                $ok = $p->isSuccessful() && (!$exact || $out === 'audio-ready');
                return [$ok, $safe('Exit: ' . $p->getExitCode() . "\nstdout: " . $out . "\nstderr: " . $p->getErrorOutput())];
            } catch (\Throwable $e) {
                return [false, $safe(get_class($e) . ': ' . $e->getMessage())];
            }
        };
        $probeOk = false;
        if ($proc && $symfony) {
            if ($python !== '') {
                [$ok, $detail] = $run([$python, '--version']);
                $add('Python execution', $ok, $detail);
                [$ok, $detail] = $run([$python, '-c', 'import sys; print(sys.executable); print(sys.version); sys.exit(0 if sys.version_info >= (3,10) else 1)']);
                $add('Python version >= 3.10', $ok, $detail);
                [$ok, $detail] = $run([$python, '-c', 'import websockets; from websockets.sync.client import connect; print(websockets.__version__)']);
                $add('Python websockets import', $ok, $detail);
            }
            if ($python !== '' && $scriptOk) {
                [$probeOk, $detail] = $run([$python, $script, '--check'], true);
                $add('Audio encoder --check (MP3 or WAV)', $probeOk, $detail);
            } else {
                $add('Audio encoder --check (MP3 or WAV)', null, 'Skipped: missing Python command or script');
            }
        } else {
            $add('Audio encoder --check (MP3 or WAV)', null, 'Skipped: process execution unavailable');
        }
        $result = ['ready' => $enabled && $keyPresent && $python !== '' && $scriptOk && $proc && $symfony && $probeOk, 'checks' => $checks];
        $request->attributes->set($attribute, $result);
        return $result;
    }
}
