<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime\RuntimeFiles;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Stream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Stateless, bounded file streaming, also on non-rewritten index.php routes. */
final readonly class RuntimeAsset implements RequestHandlerInterface
{
    public function __construct(private RuntimeFiles $files)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $headers = ['Vary' => 'Accept-Encoding', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store'];
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return new Response(405, $headers + ['Allow' => 'GET, HEAD']);
        }
        $query = $request->getQueryParams();
        $file = $query['file'] ?? '';
        if (!is_string($file) || !str_starts_with($file, '/')) {
            return new Response(404, $headers);
        }
        $name = substr($file, 1);
        $manifest = $this->files->manifest();
        $rows = $manifest['files'] ?? [];
        $row = is_array($rows) ? ($rows[$name] ?? null) : null;
        if (!isset(RuntimeFiles::TYPES[$name]) || !is_array($row)
            || ($query['v'] ?? '') !== $this->files->version() || $this->files->version() === '') {
            return new Response(404, $headers);
        }
        $available = ['identity' => ''];
        foreach (['br' => '.br', 'gzip' => '.gz'] as $encoding => $suffix) {
            if (isset($row[$encoding]) && is_file($this->files->directory . '/' . $name . $suffix)) {
                $available[$encoding] = $suffix;
            }
        }
        $encoding = self::encoding($request->getHeaderLine('Accept-Encoding'), array_keys($available));
        if ($encoding === null) {
            return new Response(406, $headers);
        }
        $path = $this->files->directory . '/' . $name . $available[$encoding];
        if (!is_file($path) || !is_readable($path)) {
            return new Response(404, $headers);
        }
        $hash = $encoding === 'identity' ? ($row['sha256'] ?? '') : ($row[$encoding]['sha256'] ?? '');
        $etag = '"' . $this->files->version() . '-' . $encoding . '-' . (is_string($hash) ? $hash : '') . '"';
        $headers['Cache-Control'] = 'public, max-age=31536000, immutable, no-transform';
        $headers['Content-Type'] = RuntimeFiles::TYPES[$name];
        $headers['ETag'] = $etag;
        // Identity is represented by the absence of this header, never by an empty value.
        if ($encoding !== 'identity') {
            $headers['Content-Encoding'] = $encoding;
        }
        if ($name === 'cft-worker.js') {
            $headers['Content-Security-Policy'] = "default-src 'none'; script-src 'self' 'wasm-unsafe-eval'; "
                . "connect-src 'self'; worker-src 'none'";
        }
        if (in_array($etag, array_map('trim', explode(',', $request->getHeaderLine('If-None-Match'))), true)) {
            return new Response(304, $headers);
        }
        $headers['Content-Length'] = (string) filesize($path);
        if ($request->getMethod() === 'HEAD') {
            return new Response(200, $headers);
        }
        $handle = fopen($path, 'rb');
        return $handle === false ? new Response(404, ['Cache-Control' => 'no-store'])
            : new Response(200, $headers, Stream::create($handle));
    }

    /** @param list<string> $available */
    public static function encoding(string $header, array $available): string|null
    {
        $quality = [];
        foreach (explode(',', strtolower($header)) as $part) {
            if (preg_match('/^\s*([a-z*]+)\s*(?:;\s*q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?))?\s*$/D', $part, $match)) {
                $quality[$match[1]] = isset($match[2]) ? (float) $match[2] : 1.0;
            }
        }
        $best = null;
        $score = 0.0;
        foreach (['br', 'gzip'] as $encoding) {
            $candidate = $quality[$encoding] ?? $quality['*'] ?? 0.0;
            if (in_array($encoding, $available, true) && $candidate > $score) {
                $best = $encoding;
                $score = $candidate;
            }
        }
        $identity = $quality['identity'] ?? (($quality['*'] ?? null) === 0.0 ? 0.0 : 1.0);
        if (isset($quality['identity']) && $identity > $score) {
            $best = 'identity';
        }
        return $best ?? ($identity > 0.0 && in_array('identity', $available, true) ? 'identity' : null);
    }
}
