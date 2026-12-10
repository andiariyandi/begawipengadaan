<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Shared HTTP file streaming helper supporting RFC 9110 single-byte Range requests (206 Partial Content)
 * for PDF.js incremental loading and zero-memory-buffering full-file downloads.
 */
class HttpFileStreamer
{
    public static function stream(
        RequestInterface $request,
        ResponseInterface $response,
        string $fullPath,
        string $mime,
        string $filename,
        bool $isDownload = false,
        ?string $etag = null,
        int $cacheMaxAge = 0
    ): ResponseInterface {
        if (! is_file($fullPath)) {
            return $response->setStatusCode(404)->setBody('File not found.');
        }

        $size = (int) (@filesize($fullPath) ?: 0);
        if ($mime === '') {
            $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        }
        $safeName    = str_replace(['"', "'", "\r", "\n", "\t", '/', '\\'], '_', $filename ?: basename($fullPath));
        $disposition = ($isDownload ? 'attachment' : 'inline') . '; filename="' . $safeName . '"';

        if (! $isDownload && $etag !== null && $etag !== '') {
            $ifNoneMatch = trim((string) $request->getHeaderLine('If-None-Match'));
            if ($ifNoneMatch === $etag) {
                $res = $response->setStatusCode(304)->setHeader('ETag', $etag);
                if ($cacheMaxAge > 0) {
                    $res->setHeader('Cache-Control', 'public, max-age=' . $cacheMaxAge);
                }

                return $res;
            }
        }

        $rangeHeader = trim((string) $request->getHeaderLine('Range'));
        if (! $isDownload && $rangeHeader !== '' && $size > 0 && preg_match('/^bytes=(\d*)-(\d*)$/i', $rangeHeader, $m)) {
            $startRaw = $m[1];
            $endRaw   = $m[2];

            if ($startRaw === '' && $endRaw === '') {
                return $response->setStatusCode(416)
                    ->setHeader('Content-Range', 'bytes */' . $size)
                    ->setHeader('Accept-Ranges', 'bytes');
            }

            if ($startRaw === '') {
                $suffix = (int) $endRaw;
                if ($suffix <= 0) {
                    return $response->setStatusCode(416)
                        ->setHeader('Content-Range', 'bytes */' . $size)
                        ->setHeader('Accept-Ranges', 'bytes');
                }
                $start = max(0, $size - $suffix);
                $end   = $size - 1;
            } else {
                $start = (int) $startRaw;
                $end   = ($endRaw !== '') ? min((int) $endRaw, $size - 1) : ($size - 1);
            }

            if ($start >= $size || $end < $start) {
                return $response->setStatusCode(416)
                    ->setHeader('Content-Range', 'bytes */' . $size)
                    ->setHeader('Accept-Ranges', 'bytes');
            }

            $length = ($end - $start) + 1;
            // Cap single-response buffer read safely; PDF.js typically asks for 64KB-1MB chunks.
            $fp = @fopen($fullPath, 'rb');
            if ($fp === false) {
                return $response->setStatusCode(500)->setBody('Unable to open file stream.');
            }
            @fseek($fp, $start);
            $chunk     = '';
            $remaining = $length;
            while ($remaining > 0 && ! feof($fp)) {
                $read = fread($fp, min(65536, $remaining));
                if ($read === false || $read === '') {
                    break;
                }
                $chunk     .= $read;
                $remaining -= strlen($read);
            }
            fclose($fp);

            $res = $response->setStatusCode(206)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', $disposition)
                ->setHeader('Accept-Ranges', 'bytes')
                ->setHeader('Content-Range', 'bytes ' . $start . '-' . $end . '/' . $size)
                ->setHeader('Content-Length', (string) strlen($chunk))
                ->setHeader('X-Content-Type-Options', 'nosniff');

            if ($etag !== null && $etag !== '') {
                $res->setHeader('ETag', $etag);
            }
            if ($cacheMaxAge > 0) {
                $res->setHeader('Cache-Control', 'public, max-age=' . $cacheMaxAge);
            }

            return $res->setBody($chunk);
        }

        // Non-Range 200 OK: stream directly via DownloadResponse (readfile chunking) without full RAM buffering.
        $dl = $response->download($fullPath, null)
            ->setFileName($safeName)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', $disposition)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setHeader('X-Content-Type-Options', 'nosniff');

        if (! $isDownload && $etag !== null && $etag !== '') {
            $dl->setHeader('ETag', $etag);
        }
        if (! $isDownload && $cacheMaxAge > 0) {
            $dl->setHeader('Cache-Control', 'public, max-age=' . $cacheMaxAge);
        }

        return $dl;
    }
}
