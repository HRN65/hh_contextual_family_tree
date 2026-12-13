<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\Http\Exceptions\HttpBadRequestException;
use Fisharebest\Webtrees\Http\ViewResponseTrait;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Validator;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\RootSelection;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime\RuntimeFiles;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\RendererMessages;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** HTML options and runtime configuration; genealogy is fetched separately from ChartData. */
final class ChartPage implements RequestHandlerInterface
{
    use ViewResponseTrait;

    public function __construct(private readonly ContextualFamilyTreeModule $module)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!in_array($request->getMethod(), ['GET', 'POST'], true)) {
            return new Response(405, ['Allow' => 'GET, POST']);
        }
        $tree = Validator::attributes($request)->tree();
        $current = Validator::attributes($request)->isXref()->string('xref');
        $post = $request->getMethod() === 'POST';
        $values = $post ? (array) $request->getParsedBody() : $request->getQueryParams();
        $xref = $post ? ($values['xref'] ?? '') : $current;
        $family = $values['family'] ?? null;
        $settings = new ChartSettings($this->module);
        $generations = $values['generations'] ?? $settings->effective()['generations'];
        if (!is_string($xref) || !preg_match('/^' . Gedcom::REGEX_XREF . '$/D', $xref)
            || ($family !== null && (!is_string($family)
                || ($family !== '' && !preg_match('/^' . Gedcom::REGEX_XREF . '$/D', $family))))
            || (!is_string($generations) && !is_int($generations))
            || !preg_match('/^[1-6]$/D', (string) $generations)) {
            throw new HttpBadRequestException(I18N::translate('Invalid contextual family tree parameters.'));
        }
        // A newly selected person must not inherit the previous person's selected family.
        $family = $family === '' || ($post && $xref !== $current) ? null : $family;
        $visibility = new VisibilityPolicy($tree, $this->module);
        $selection = (new TreeReader($visibility))->rootFamilies($xref, $family);
        $individual = Registry::individualFactory()->make($xref, $tree);
        if ($individual === null) {
            $visibility->deny();
        }
        if ($post) {
            if (isset($values['settings_action'])) {
                if (!Auth::check()) {
                    return new Response(403);
                }
                if ($values['settings_action'] === 'reset') {
                    $settings->resetUser();
                } elseif ($values['settings_action'] === 'apply' && is_array($values['options'] ?? null)) {
                    $settings->saveUser($values['options']);
                } else {
                    return new Response(400);
                }
                $generations = $settings->effective()['generations'];
            }
            return new Response(303, ['Location' => $this->module->chartUrl($individual,
                ['family' => $selection->selected, 'generations' => (int) $generations]),
                'Cache-Control' => 'private, no-store']);
        }
        if (!array_key_exists('generations', $values) || ($selection->selected !== null && $family === null)) {
            return new Response(302, ['Location' => $this->module->chartUrl($individual,
                ['family' => $selection->selected, 'generations' => (int) $generations]),
                'Cache-Control' => 'private, no-store']);
        }
        $selector = class_exists('Fisharebest\\Webtrees\\Http\\Controllers\\TomSelectIndividual')
            ? 'Fisharebest\\Webtrees\\Http\\Controllers\\TomSelectIndividual'
            : 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\TomSelectIndividual';
        $personPage = class_exists('Fisharebest\\Webtrees\\Http\\Controllers\\IndividualPage')
            ? 'Fisharebest\\Webtrees\\Http\\Controllers\\IndividualPage'
            : 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\IndividualPage';
        return $this->viewResponse($this->module->name() . '::chart-page', [
            'settings_options' => $settings->effective(), 'can_configure' => Auth::check(),
            'view_namespace' => $this->module->name(),
            'title' => $this->module->title(), 'tree' => $tree, 'individual' => $individual,
            'individual_name' => $visibility->name($individual), 'selection' => $selection,
            'generations' => (int) $generations,
            'form_action' => $this->module->chartUrl($individual),
            'person_search_url' => route($selector, ['tree' => $tree->name(), 'at' => '']),
            'person_url' => route($personPage, ['tree' => $tree->name(), 'xref' => $xref]),
            'partners' => $this->partners($selection),
            'script_url' => $this->module->assetUrl('js/cft.min.js'),
            'css_url' => $this->module->assetUrl('css/chart.css'),
            'runtime_config' => $this->runtimeConfig($request, $selection, (int) $generations),
        ])->withHeader('Cache-Control', 'private, no-store');
    }

    /** @return array<string,mixed> */
    private function runtimeConfig(ServerRequestInterface $request, RootSelection $selection, int $generations): array
    {
        $tree = Validator::attributes($request)->tree();
        $runtime = new RuntimeFiles($this->module->resourcesFolder() . 'runtime');
        // The last query value deliberately ends with '/': Pyodide appends fixed filenames.
        // This supports both rewritten URLs and index.php?route=... without changing Pyodide.
        $base = route(RuntimeAsset::class, ['v' => $runtime->version(), 'file' => 'CFT_FILENAME']);
        return ['runtimeBase' => str_replace('CFT_FILENAME', '/', $base),
            'rendererReady' => $runtime->rendererReady(), 'treeName' => $tree->title(),
            'hasRoot' => $selection->selected !== null,
            'dataUrl' => route(ChartData::class, ['tree' => $tree->name(), 'xref' => $request->getAttribute('xref'),
                'family' => $selection->selected, 'generations' => $generations]),
            'labels' => RendererMessages::labels() + RendererMessages::legend(),
            'messages' => RendererMessages::interface(), 'tools' => RendererMessages::tools(),
            'interaction' => RendererMessages::interaction()];
    }

    /** @return list<array{xref:string,label:string}> */
    private function partners(RootSelection $selection): array
    {
        $partners = [];
        foreach ($selection->choices as $choice) {
            $partners[] = ['xref' => $choice['xref'], 'label' => $choice['label']];
        }
        return $partners;
    }
}
