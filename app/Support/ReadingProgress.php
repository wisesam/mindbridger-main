<?php

namespace App\Support;

/**
 * Page-weighted progress over the distinct PDF pages described by a ToC.
 * Parent/child and overlapping ranges must never be counted twice.
 * No database writes or page-by-page arrays are needed.
 */
final class ReadingProgress
{
    public static function calculate($historyData, $fallbackToc = null, string $overallStatus = 'none'): array
    {
        [$totalRanges, $doneRanges, $active] = self::ranges($historyData);
        // A history that has not initialized its snapshot can use the present
        // ToC as a denominator. Never derive completed pages from book metadata.
        if (!$totalRanges) {
            [$totalRanges] = self::ranges($fallbackToc);
        }

        $total = self::uniquePageCount($totalRanges);
        $completed = min($total, self::uniquePageCount($doneRanges));

        // Finish Reading explicitly declares the whole book complete.
        if ($overallStatus === 'completed') {
            $completed = $total;
            $percent = 100;
        } elseif ($total === 0) {
            $percent = null;
        } elseif ($completed === $total) {
            $percent = 100;
        } else {
            $percent = min(99, (int) floor(($completed / $total) * 100));
        }

        return [
            'total_pages' => $total,
            'completed_pages' => $completed,
            'percent' => $percent,
            'has_activity' => $active || $completed > 0,
        ];
    }

    private static function ranges($data): array
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }
        $total = [];
        $done = [];
        $active = false;
        foreach (is_array($data) ? $data : [] as $section) {
            if (!is_array($section)) continue;
            $start = filter_var($section['start'] ?? $section['page'] ?? null, FILTER_VALIDATE_INT);
            $end = filter_var($section['end'] ?? $section['page'] ?? $start, FILTER_VALIDATE_INT);
            if ($start === false || $end === false || $start < 1 || $end < $start) continue;
            $range = [$start, $end];
            $total[] = $range;
            $status = $section['status'] ?? 'none';
            if ($status === 'completed') {
                $done[] = $range;
            } elseif ($status === 'in_progress' || $status === 'suspended') {
                $active = true;
            }
        }
        return [$total, $done, $active];
    }

    private static function uniquePageCount(array $ranges): int
    {
        if (!$ranges) return 0;
        usort($ranges, static function (array $a, array $b): int {
            return ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]);
        });
        [$start, $end] = array_shift($ranges);
        $count = 0;
        foreach ($ranges as [$nextStart, $nextEnd]) {
            // Merging overlapping intervals is sufficient; adjacent disjoint
            // intervals can be counted separately without integer overflow.
            if ($nextStart <= $end) {
                $end = max($end, $nextEnd);
            } else {
                $count += $end - $start + 1;
                $start = $nextStart;
                $end = $nextEnd;
            }
        }
        return $count + ($end - $start + 1);
    }
}
