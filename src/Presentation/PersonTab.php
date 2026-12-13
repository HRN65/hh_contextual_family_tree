<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\Http\Exceptions\HttpException;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class PersonTab
{
    public function __construct(private ContextualFamilyTreeModule $module)
    {
    }

    /** Cheap tab-list check: no genealogy collection or runtime startup before the tab is opened. */
    public function available(Individual $individual): bool
    {
        try {
            $visibility = new VisibilityPolicy($individual->tree(), $this->module);
            $visibility->assertScope(true);
            return $visibility->person($individual);
        } catch (HttpException) {
            return false;
        }
    }

    public function render(Individual $individual): string
    {
        $visibility = new VisibilityPolicy($individual->tree(), $this->module);
        $visibility->assertScope(true);
        if (!$visibility->person($individual)) {
            $visibility->deny();
        }
        $selection = (new TreeReader($visibility))->rootFamilies($individual->xref());
        return view($this->module->name() . '::person-tab', [
            'title' => $this->module->title(), 'selection' => $selection,
            'individual_name' => $visibility->name($individual),
            'chart_url' => $this->module->chartUrl($individual,
                ['family' => $selection->selected, 'generations' => 2]),
            'runtime_config' => (new ChartRuntimeConfig($this->module))->make(
                $individual->tree(), $individual->xref(), $selection, 2, true),
            'script_url' => $this->module->assetUrl('js/cft.min.js'),
            'css_url' => $this->module->assetUrl('css/chart.css'),
        ]);
    }
}
