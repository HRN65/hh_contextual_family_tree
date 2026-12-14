<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\RootSelection;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\RuntimeAsset;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime\RuntimeFiles;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** One local runtime and translation configuration for chart page and lazy person tab. */
final readonly class ChartRuntimeConfig
{
    public function __construct(private ContextualFamilyTreeModule $module)
    {
    }

    /** @return array<string,mixed> */
    public function make(Tree $tree, string $xref, RootSelection $selection, int $generations,
        bool $compact = false): array
    {
        $runtime = new RuntimeFiles($this->module->resourcesFolder() . 'runtime');
        // Pyodide appends fixed filenames to the trailing slash, including with index.php?route= URLs.
        $base = route(RuntimeAsset::class, ['v' => $runtime->version(), 'file' => 'CFT_FILENAME']);
        return ['moduleVersion' => $this->module->customModuleVersion(), 'generations' => $generations,
            'runtimeBase' => str_replace('CFT_FILENAME', '/', $base),
            'rendererReady' => $runtime->rendererReady(), 'treeName' => $tree->title(),
            'compact' => $compact, 'hasRoot' => $selection->selected !== null,
            'dataUrl' => route(ChartData::class, ['tree' => $tree->name(), 'xref' => $xref,
                'family' => $selection->selected, 'generations' => $generations]
                + ($compact ? ['context' => 'tab'] : [])),
            'labels' => RendererMessages::labels() + RendererMessages::legend(),
            'messages' => RendererMessages::interface(), 'tools' => RendererMessages::tools(),
            'interaction' => RendererMessages::interaction()];
    }
}
