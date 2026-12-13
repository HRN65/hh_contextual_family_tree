<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionObject;
use Throwable;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Optional enhancement: family-page errors and unsupported themes must remain unaffected. */
final readonly class FamilyPageLink
{
    public function __construct(private ContextualFamilyTreeModule $module)
    {
    }

    public function render(): string
    {
        if (!$this->module->showFamilyPageButton()) {
            return '';
        }
        try {
            $request = Registry::container()->get(ServerRequestInterface::class);
            $url = $this->url($request);
            return $url === null ? '' : view($this->module->name() . '::family-page-link', [
                'url' => $url, 'title' => $this->module->title(),
                'script_url' => $this->module->assetUrl('js/family-page.js'),
            ]);
        } catch (Throwable) {
            // This optional button must never replace a normal page or error page with another exception.
            return '';
        }
    }

    private function isFamilyPage(mixed $route): bool
    {
        if (!is_object($route)) {
            return false;
        }
        // Aura 2.2 has a protected handler (exposed by __get); 2.3 has a public controller.
        $reflection = new ReflectionObject($route);
        foreach (['handler', 'controller'] as $name) {
            if ($reflection->hasProperty($name)) {
                $handler = $reflection->getProperty($name)->getValue($route);
                if (in_array($handler, ['Fisharebest\\Webtrees\\Http\\RequestHandlers\\FamilyPage',
                    'Fisharebest\\Webtrees\\Http\\Controllers\\FamilyPage'], true)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function url(ServerRequestInterface $request): string|null
    {
        $hook = 'Fisharebest\\Webtrees\\Module\\ModuleFamilyChartInterface';
        // Do not suppress the fallback merely because a future interface exists: we must implement it too.
        if ((interface_exists($hook) && is_a($this->module, $hook))
            || $request->getMethod() !== 'GET' || !$this->isFamilyPage($request->getAttribute('route'))) {
            return null;
        }
        $tree = $request->getAttribute('tree');
        $xref = $request->getAttribute('xref');
        if (!$tree instanceof Tree || !is_string($xref) || !preg_match('/^' . Gedcom::REGEX_XREF . '$/D', $xref)) {
            return null;
        }
        $visibility = new VisibilityPolicy($tree, $this->module);
        $visibility->assertScope();
        $family = Registry::familyFactory()->make($xref, $tree);
        if ($family === null || !$visibility->family($family)) {
            return null;
        }
        $partners = (new FamilyReader($visibility))->partners($family);
        if ($partners[0] === null || $partners[1] === null || $partners[0]->xref() === $partners[1]->xref()) {
            return null;
        }
        $reader = new TreeReader($visibility);
        foreach ($partners as $partner) {
            try {
                // Reuse the chart's exact-family and reciprocal-link checks, including protected FAMS facts.
                $selection = $reader->rootFamilies($partner->xref(), $xref);
                if ($selection->focus === null && $selection->selected === $xref) {
                    return $this->module->chartUrl($partner, ['family' => $xref]);
                }
            } catch (HttpNotFoundException) {
                // The other visible partner may have a permitted reciprocal link.
            }
        }
        return null;
    }
}
