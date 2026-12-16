<?php

declare(strict_types=1);

use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\RuntimeAsset;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime\RuntimeFiles;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class RuntimeAssetTest extends TestCase
{
    private function files(): RuntimeFiles
    {
        return new RuntimeFiles(dirname(__DIR__, 2) . '/resources/runtime');
    }

    private function request(string $file, string $accept = '', string $method = 'GET'): ServerRequest
    {
        return (new ServerRequest($method, '/cft-runtime'))->withHeader('Accept-Encoding', $accept)
            ->withQueryParams(['file' => '/' . $file, 'v' => $this->files()->version()]);
    }

    public function testCorrectMimeAndStreamedRepresentationsHaveDistinctCacheValidators(): void
    {
        $handler = new RuntimeAsset($this->files());
        $etags = [];
        foreach (['identity', 'gzip', 'br'] as $encoding) {
            $response = $handler->handle($this->request('pyodide.asm.wasm', $encoding));
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('application/wasm', $response->getHeaderLine('Content-Type'));
            self::assertSame('Accept-Encoding', $response->getHeaderLine('Vary'));
            self::assertSame($encoding === 'identity' ? '' : $encoding, $response->getHeaderLine('Content-Encoding'));
            self::assertSame($encoding !== 'identity', $response->hasHeader('Content-Encoding'));
            self::assertTrue($response->getBody()->isSeekable());
            self::assertSame(0, $response->getBody()->tell());
            self::assertSame((int) $response->getHeaderLine('Content-Length'), $response->getBody()->getSize());
            $etag = $response->getHeaderLine('ETag');
            $etags[] = $etag;
            $cached = $handler->handle($this->request('pyodide.asm.wasm', $encoding)->withHeader('If-None-Match', $etag));
            self::assertSame(304, $cached->getStatusCode());
            self::assertSame('', (string) $cached->getBody());
        }
        self::assertCount(3, array_unique($etags));
        self::assertSame('application/javascript', $handler->handle($this->request('pyodide.asm.mjs'))
            ->getHeaderLine('Content-Type'));
    }

    public function testRequestWithoutAcceptEncodingHasNoContentEncodingHeader(): void
    {
        $handler = new RuntimeAsset($this->files());
        foreach (['cft-worker.js', 'pyodide.mjs', 'pyodide.asm.wasm', 'python_stdlib.zip'] as $name) {
            foreach (['GET', 'HEAD'] as $method) {
                $request = $this->request($name, '', $method)->withoutHeader('Accept-Encoding');
                $response = $handler->handle($request);
                self::assertSame(200, $response->getStatusCode());
                self::assertFalse($response->hasHeader('Content-Encoding'), $name . '/' . $method);
                $cached = $handler->handle($request->withHeader('If-None-Match', $response->getHeaderLine('ETag')));
                self::assertSame(304, $cached->getStatusCode());
                self::assertFalse($cached->hasHeader('Content-Encoding'));
            }
        }
    }

    public function testApprovedBindingsAreServedWithCompressionButLicenseFilesAreNotPublicAssets(): void
    {
        $handler = new RuntimeAsset($this->files());
        foreach (['cairo/__init__.py', 'gi/repository/Pango.py', 'gi/repository/PangoCairo.py'] as $name) {
            foreach (['identity', 'gzip', 'br'] as $encoding) {
                $response = $handler->handle($this->request($name, $encoding));
                self::assertSame(200, $response->getStatusCode());
                self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
                $body = (string) $response->getBody();
                if ($encoding === 'identity') {
                    self::assertStringContainsString('SPDX-License-Identifier: GPL-3.0-or-later', $body);
                }
                self::assertSame((int) $response->getHeaderLine('Content-Length'), strlen($body));
            }
        }
        self::assertSame(404, $handler->handle($this->request('licenses/gramps-connect/LICENSE'))->getStatusCode());
    }

    public function testQualityValuesAndExplicitExclusionsAreRespected(): void
    {
        $available = ['identity', 'br', 'gzip'];
        foreach (['' => 'identity', 'br, gzip' => 'br', 'br;q=0,gzip;q=1' => 'gzip',
            'gzip;q=0.3, br;q=0.2' => 'gzip', '*;q=0.7' => 'br',
            'identity;q=1, br;q=0.2' => 'identity', 'br;q=0, gzip;q=0' => 'identity',
            '*;q=0' => null, 'br;q=0, gzip;q=0,identity;q=0' => null] as $header => $expected) {
            self::assertSame($expected, RuntimeAsset::encoding($header, $available), $header);
        }
        $response = (new RuntimeAsset($this->files()))->handle($this->request('pyodide.mjs', '*;q=0'));
        self::assertSame(406, $response->getStatusCode());
    }

    public function testOnlyPinnedNamesVersionsAndReadMethodsAreAccepted(): void
    {
        $handler = new RuntimeAsset($this->files());
        foreach (['../manifest.json', 'licenses/Python-3.14.2.txt', 'pyodide.mjs.gz', 'gi/repository/GLib.py',
            '%2e%2e/config.ini.php', 'pyodide.mjs/../../autoload.php'] as $name) {
            self::assertSame(404, $handler->handle($this->request($name))->getStatusCode());
        }
        self::assertSame(404, $handler->handle($this->request('pyodide.mjs')->withQueryParams([
            'file' => '/pyodide.mjs', 'v' => 'old-version']))->getStatusCode());
        self::assertSame(405, $handler->handle($this->request('pyodide.mjs', '', 'POST'))->getStatusCode());
        $head = $handler->handle($this->request('pyodide.asm.wasm', '', 'HEAD'));
        self::assertSame(200, $head->getStatusCode());
        self::assertSame('', (string) $head->getBody());
        self::assertTrue($this->files()->rendererReady());
        self::assertStringContainsString("wasm-unsafe-eval", $handler->handle($this->request('cft-worker.js'))
            ->getHeaderLine('Content-Security-Policy'));
    }
}
