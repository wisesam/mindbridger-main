<?php

namespace App\Support;

use App\Models\Book;
use App\Models\ReadingHistory;
use Illuminate\Support\Facades\Storage;

class ReadingHistorySource
{
    public static function files($value): array
    {
        $items = explode(';', (string) $value);
        while ($items && end($items) === '') array_pop($items);
        return $items;
    }

    public static function firstFile(Book $book): ?string
    {
        $files = self::files($book->rfiles);
        return $files[0] ?? null;
    }

    public static function registeredPdf(Book $book): bool
    {
        $names = self::files($book->files);
        $stored = self::files($book->rfiles);
        if (!$names || count($names) !== count($stored)) return false;
        $rf = $stored[0];
        if (strtolower(pathinfo(stripslashes($names[0]), PATHINFO_EXTENSION)) !== 'pdf'
            || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/', $rf)) return false;
        return true;
    }

    public static function pdfExists(Book $book): bool
    {
        if (!self::registeredPdf($book)) return false;
        $rf = self::firstFile($book);
        $dir = Storage::disk('local')->path('ebook/' . $book->inst . '/' . $book->rid);
        $base = realpath($dir);
        $path = realpath($dir . DIRECTORY_SEPARATOR . $rf);
        return $base && $path && strncmp($path, $base . DIRECTORY_SEPARATOR, strlen($base . DIRECTORY_SEPARATOR)) === 0
            && is_file($path) && is_readable($path);
    }

    private static function structure($data): array
    {
        if (is_string($data)) $data = json_decode($data, true);
        $result = [];
        foreach (is_array($data) ? $data : [] as $section) {
            if (!is_array($section)) continue;
            $start = (int) ($section['start'] ?? $section['page'] ?? 0);
            $result[] = [
                trim((string) ($section['title'] ?? 'Untitled')),
                max(1, (int) ($section['level'] ?? 1)),
                $start,
                (int) ($section['end'] ?? $section['page'] ?? $start),
            ];
        }
        return $result;
    }

    // A history remains browseable even after the reader's source is retired.
    public static function reason(Book $book, ReadingHistory $history): ?string
    {
        if ($history->source_retired_at !== null) return 'removed_or_replaced';
        if (!self::registeredPdf($book)) return 'missing_pdf';
        if (!$book->canReadEresource()) return 'unavailable';
        if (!self::pdfExists($book)) return 'missing_pdf';
        $old = self::structure($history->historyData);
        if ($old && $old !== self::structure($book->auto_toc)) return 'toc_changed';
        return null;
    }

    // Called before a creator deletes the PDF used for the old history.
    // Never overwrite or delete the reader's JSON, status, or summaries.
    public static function retire(Book $book): void
    {
        ReadingHistory::where('inst', $book->inst)
            ->where('book_id', $book->id)
            ->whereNull('source_retired_at')
            ->update(['source_retired_at' => now()]);
    }
}
