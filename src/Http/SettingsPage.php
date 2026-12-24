<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\FlashMessages;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization\MoreI18N;
use Fisharebest\Webtrees\Http\ViewResponseTrait;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\ChartRuntimeConfig;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final class SettingsPage
{
    use ViewResponseTrait;

    public function __construct(private readonly ContextualFamilyTreeModule $module)
    {
    }

    public function get(ServerRequestInterface $request): ResponseInterface
    {
        if (!Auth::isAdmin()) {
            return new Response(403);
        }
        $this->layout = 'layouts/administration';
        $settings = new ChartSettings($this->module);
        $controlPanel = 'Fisharebest\\Webtrees\\Http\\Controllers\\ControlPanel';
        return $this->viewResponse($this->module->name() . '::settings-admin', [
            'title' => $this->module->title(), 'module' => $this->module,
            'control_panel_url' => route(class_exists($controlPanel) ? $controlPanel
                : 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\ControlPanel'),
            'options' => $settings->defaults(), 'colors' => $settings->colors(),
            'time_axis' => $settings->timeAxisAllowed(),
            'hidden_confederations' => implode(', ', $settings->hiddenConfederations()),
            'runtime_base' => (new ChartRuntimeConfig($this->module))->baseUrl(),
        ])->withHeader('Cache-Control', 'private, no-store');
    }

    public function post(ServerRequestInterface $request): ResponseInterface
    {
        if (!Auth::isAdmin()) {
            return new Response(403);
        }
        $values = (array) $request->getParsedBody();
        $settings = new ChartSettings($this->module);
        $reset = ($values['settings_action'] ?? '') === 'reset';
        $settings->saveDefaults(!$reset && is_array($values['options'] ?? null) ? $values['options'] : []);
        $settings->saveColors(!$reset && is_array($values['colors'] ?? null) ? $values['colors'] : []);
        $hidden = $reset ? implode(', ', ChartSettings::HIDDEN_CONFEDERATIONS)
            : ($values['gov_hidden_confederations'] ?? null);
        if (is_string($hidden)) {
            $settings->saveHiddenConfederations($hidden);
        }
        $this->module->setPreference('show_family_page_button',
            $reset || ($values['show_family_page_button'] ?? '0') === '1' ? '1' : '0');
        $this->module->setPreference('time_axis', !$reset && ($values['time_axis'] ?? '0') === '1' ? '1' : '0');
        FlashMessages::addMessage(MoreI18N::xlate('The preferences for the module “%s” have been updated.',
            $this->module->title()), 'success');
        return new Response(303, ['Location' => $this->module->getConfigLink(),
            'Cache-Control' => 'private, no-store']);
    }
}
