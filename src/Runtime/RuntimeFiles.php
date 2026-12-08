<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime;

/** Fixed public assets only. No path, script or Python source can be supplied by a request. */
final readonly class RuntimeFiles
{
    public const TYPES = [
        'pyodide.js' => 'application/javascript', 'pyodide.asm.mjs' => 'application/javascript',
        'pyodide.asm.wasm' => 'application/wasm', 'python_stdlib.zip' => 'application/zip',
        'pyodide-lock.json' => 'application/json', 'cft-worker.js' => 'application/javascript',
        'cft_preprocessing.py' => 'text/plain; charset=utf-8',
        'cft_cairo_renderer.py' => 'text/plain; charset=utf-8', 'adapter.py' => 'text/plain; charset=utf-8',
        // Reserved integration names; absent from the product until upstream approval.
        'cairo/__init__.py' => 'text/plain; charset=utf-8',
        'gi/repository/Pango.py' => 'text/plain; charset=utf-8',
        'gi/repository/PangoCairo.py' => 'text/plain; charset=utf-8',
    ];

    public function __construct(public string $directory)
    {
    }

    /** @return array<string,mixed> */
    public function manifest(): array
    {
        $file = $this->directory . '/manifest.json';
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) && ($data['schema'] ?? '') === 'cft-runtime/1' ? $data : [];
    }

    public function version(): string
    {
        $version = $this->manifest()['version'] ?? '';
        return is_string($version) && preg_match('/^[a-f0-9]{20}$/D', $version) ? $version : '';
    }

    public function rendererReady(): bool
    {
        if (($this->manifest()['renderer_ready'] ?? false) !== true) {
            return false;
        }
        foreach (array_keys(self::TYPES) as $name) {
            if (!is_file($this->directory . '/' . $name)) {
                return false;
            }
        }
        return true;
    }
}
