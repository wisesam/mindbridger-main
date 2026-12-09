<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\ExecutableFinder;

class BookEbookReadController extends Controller
{
    /**
     * Serves only files listed on a book in the current institution.
     * Supports PDF.js inline viewing, byte-range GETs, and optional
     * start/end page subsetting for PDF documents.
     */
    public function show(Request $request)
    {
        $data = $request->validate([
            'rid' => ['required', 'integer', 'min:1'],
            'rf' => ['required', 'string', 'max:255', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'start' => ['nullable', 'integer', 'min:0'],
            'end' => ['nullable', 'integer', 'min:0'],
            'page' => ['nullable', 'integer', 'min:0'],
        ]);

        $inst = session('lib_inst');
        if (!$inst && !config('app.multi_inst', false)) {
            $inst = config('app.inst', 1);
        }
        abort_unless($inst !== null && ctype_digit((string) $inst), 403);

        $book = Book::where('inst', $inst)
            ->where('rid', (int) $data['rid'])
            ->firstOrFail();

        abort_unless($book->canViewBook(), 404);
        abort_unless($book->canReadEresource(), 403);

        // Preserve positional alignment; don't treat a partially corrupt row as valid.
        $names = $this->fileList($book->files);
        $stored = $this->fileList($book->rfiles);
        abort_unless(count($names) > 0 && count($names) === count($stored), 404);
        $index = array_search($data['rf'], $stored, true);
        abort_unless($index !== false && !empty($names[$index]), 404);

        $originalName = basename(str_replace('\\', '/', stripslashes((string) $names[$index])));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeTypes = [
            'pdf' => 'application/pdf',
            'mp4' => 'video/mp4',
            'ogg' => 'video/ogg',
            'webm' => 'video/webm',
        ];
        abort_if(in_array($extension, ['php', 'phtml', 'phar'], true), 415);
        $inline = isset($mimeTypes[$extension]);

        $disk = Storage::disk('local'); // storage/app: same as existing ebook/{inst}/{rid}
        $dir = 'ebook/' . (int) $inst . '/' . (int) $book->rid;
        $dirReal = realpath($disk->path($dir));
        $fileReal = realpath($disk->path($dir . '/' . $data['rf']));
        abort_unless($dirReal && $fileReal &&
            strncmp($fileReal, $dirReal . DIRECTORY_SEPARATOR, strlen($dirReal . DIRECTORY_SEPARATOR)) === 0 &&
            is_file($fileReal) && is_readable($fileReal), 404);

        $fallback = 'ebook.' . $extension;
        $disposition = HeaderUtils::makeDisposition(
            $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
            $originalName !== '' ? $originalName : $fallback,
            $fallback
        );
        $headers = [
            'Content-Type' => $mimeTypes[$extension] ?? 'application/octet-stream',
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $start = $request->exists('start') ? (int) $request->input('start') : (int) $request->input('page', 0);
        $end = $request->exists('end') ? (int) $request->input('end') : $start;

        // Laravel/Symfony BinaryFileResponse handles standard HTTP byte ranges.
        if ($extension !== 'pdf' || $start < 1 || $end < 1) {
            return response()->file($fileReal, $headers);
        }

        // Page selection is expensive: cap it to prevent oversized FPDI work.
        // Calling with no start/end returns the original PDF without parsing it.
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }
        abort_if($end - $start + 1 > 250, 422, 'PDF page selection exceeds 250 pages.');

        $requestedEnd = $end;
        try {
            $pdf = new Fpdi();
            $pageCount = $pdf->setSourceFile($fileReal);
            abort_if($pageCount < 1 || $start > $pageCount, 416, 'Invalid PDF page range.');
            $end = min($pageCount, $end);
            if ($start === 1 && $end === $pageCount) {
                return response()->file($fileReal, $headers);
            }

            $pdf = new Fpdi();
            $pdf->setSourceFile($fileReal);
            for ($page = $start; $page <= $end; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
            }
            $output = $pdf->Output('S');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Unable to generate PDF page subset', [
                'book_id' => $book->id,
                'inst' => $book->inst,
                'error' => $e->getMessage(),
            ]);
            // Preserve the original file and the requested range. QPDF supports
            // compressed cross-reference and object streams unsupported by free FPDI.
            try {
                $end = $requestedEnd;
                $output = $this->extractWithQpdf($fileReal, $start, $end);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $fallbackError) {
                throw $fallbackError;
            } catch (\Throwable $fallbackError) {
                Log::warning('QPDF page subset fallback failed', [
                    'book_id' => $book->id,
                    'inst' => $book->inst,
                    'error' => $fallbackError->getMessage(),
                ]);
                abort(422, 'Unable to generate the requested PDF pages.');
            }
        }

        $pdfName = 'ebook_pages_' . $start . '-' . $end . '.pdf';
        $headers['Content-Disposition'] = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_INLINE,
            $pdfName,
            $pdfName
        );
        return response($output, 200, $headers);
    }

    /** Extract only the requested pages; never overwrite the source PDF. */
    private function extractWithQpdf(string $fileReal, int $start, int &$end): string
    {
        $binary = $this->resolveQpdfBinary();

        $count = $this->qpdfPageCount($binary, $fileReal);
        abort_if($count < 1 || $start > $count, 416, 'Invalid PDF page range.');
        $end = min($count, $end);

        // tempnam creates a unique private file, including for concurrent readers.
        $temp = tempnam(sys_get_temp_dir(), 'mb_pdf_');
        if ($temp === false) {
            throw new \RuntimeException('Unable to create a temporary PDF file.');
        }

        try {
            // Argument array (no shell): filenames cannot inject commands.
            $this->runQpdf([
                $binary, '--empty', '--pages', $fileReal,
                $start . '-' . $end, '--', $temp,
            ]);

            if ($this->qpdfPageCount($binary, $temp) !== $end - $start + 1) {
                throw new \RuntimeException('QPDF returned an unexpected page count.');
            }

            $output = file_get_contents($temp);
            if ($output === false || strncmp($output, '%PDF-', 5) !== 0) {
                throw new \RuntimeException('QPDF did not produce a valid PDF header.');
            }
            return $output;
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    /** Resolve QPDF on Linux and Windows, without invoking a shell. */
    private function resolveQpdfBinary(): string
    {
        $configured = config('app.qpdf_binary');
        if (is_string($configured) && trim($configured) !== '') {
            if (is_file($configured) && is_executable($configured)) {
                return $configured;
            }
            // An old Linux default may remain in a Windows configuration.
            Log::warning('Configured QPDF executable is unavailable', [
                'binary' => $configured,
                'os' => PHP_OS_FAMILY,
            ]);
        }

        $finder = new ExecutableFinder();
        $binary = $finder->find('qpdf', null, PHP_OS_FAMILY === 'Windows'
            ? ['C:/qpdf/bin'] : ['/usr/bin', '/usr/local/bin']);
        if ($binary === null || !is_file($binary) || !is_executable($binary)) {
            throw new \RuntimeException(
                'QPDF executable is unavailable on ' . PHP_OS_FAMILY
                . '. Install QPDF and configure app.qpdf_binary or the PHP process PATH.'
            );
        }
        return $binary;
    }

    private function qpdfPageCount(string $binary, string $path): int
    {
        $output = trim($this->runQpdf([$binary, '--show-npages', $path]));
        if (!ctype_digit($output)) {
            throw new \RuntimeException('QPDF did not return a valid page count.');
        }
        return (int) $output;
    }

    private function runQpdf(array $arguments): string
    {
        $process = new Process($arguments);
        $process->setTimeout(60);
        $process->run();

        // QPDF exit code 3 means warnings, not a fatal error.
        if (!in_array($process->getExitCode(), [0, 3], true)) {
            throw new \RuntimeException('QPDF failed: ' . substr($process->getErrorOutput(), 0, 2000));
        }
        return $process->getOutput();
    }

    private function fileList($input): array
    {
        $parts = explode(';', (string) $input);
        while ($parts && end($parts) === '') {
            array_pop($parts);
        }
        return $parts;
    }
}
