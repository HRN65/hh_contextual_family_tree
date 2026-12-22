<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Menu;
use Fisharebest\Webtrees\Module\AbstractModule;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleChartTrait;
use Fisharebest\Webtrees\Module\ModuleConfigInterface;
use Fisharebest\Webtrees\Module\ModuleConfigTrait;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Module\ModuleCustomTrait;
use Fisharebest\Webtrees\Module\ModuleTabInterface;
use Fisharebest\Webtrees\Module\ModuleTabTrait;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\PersonTab;
use Fisharebest\Webtrees\Module\ModuleGlobalInterface;
use Fisharebest\Webtrees\Module\ModuleGlobalTrait;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\View;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\PlaceDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\RuntimeAsset;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Runtime\RuntimeFiles;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\FamilyPageLink;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\SettingsPage;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionObject;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Chart registration, contextual family entry and optional browser runtime. */
final class ContextualFamilyTreeModule extends AbstractModule implements
    ModuleCustomInterface, ModuleChartInterface, ModuleGlobalInterface,
    ModuleConfigInterface, ModuleTabInterface
{
    use ModuleCustomTrait;
    use ModuleChartTrait;
    use ModuleGlobalTrait;
    use ModuleConfigTrait;
    use ModuleTabTrait { getTabAction as private coreTabAction; }

    public function canLoadAjax(): bool
    {
        return true;
    }

    public function hasTabContent(Individual $individual): bool
    {
        return (new PersonTab($this))->available($individual);
    }

    public function isGrayedOut(Individual $individual): bool
    {
        return !$this->hasTabContent($individual);
    }

    public function getTabContent(Individual $individual): string
    {
        return (new PersonTab($this))->render($individual);
    }

    public function getTabAction(ServerRequestInterface $request): ResponseInterface
    {
        return $this->coreTabAction($request)->withHeader('Cache-Control', 'private, no-store');
    }


    public function getAdminAction(ServerRequestInterface $request): ResponseInterface
    {
        return (new SettingsPage($this))->get($request);
    }

    public function postAdminAction(ServerRequestInterface $request): ResponseInterface
    {
        return (new SettingsPage($this))->post($request);
    }

    public function showFamilyPageButton(): bool
    {
        return $this->getPreference('show_family_page_button', '1') === '1';
    }

    public function bodyContent(): string
    {
        return (new FamilyPageLink($this))->render();
    }

    public function boot(): void
    {
        View::registerNamespace($this->name(), $this->resourcesFolder() . 'views/');
        Registry::container()->set(ChartPage::class, new ChartPage($this));
        Registry::container()->set(ChartData::class, new ChartData($this));
        Registry::container()->set(PlaceDetails::class, new PlaceDetails($this));
        $runtime = new RuntimeFiles($this->resourcesFolder() . 'runtime');
        Registry::container()->set(RuntimeFiles::class, $runtime);
        Registry::container()->set(RuntimeAsset::class, new RuntimeAsset($runtime));
        $routes = Registry::routeFactory()->routeMap();
        // Aura's __call() makes is_callable unsuitable; require an actual method.
        $methods = new ReflectionObject($routes);
        foreach ([ChartPage::class => '/tree/{tree}/cft/{xref}',
            ChartData::class => '/tree/{tree}/cft-data/{xref}',
            PlaceDetails::class => '/tree/{tree}/cft-places/{xref}',
            RuntimeAsset::class => '/cft-runtime'] as $handler => $path) {
            if ($methods->hasMethod('add')) {
                $methods->getMethod('add')->invoke($routes, $path, $handler);
            } else {
                // Other modules can leave POST-only defaults on Aura's route prototype.
                $route = $methods->getMethod('route')->invoke($routes, $handler, $path, $handler);
                $route->allows($handler === ChartPage::class ? ['GET', 'POST'] : ['GET', 'HEAD']);
            }
        }
    }

    public function chartMenuClass(): string
    {
        // Reuse the theme's standard chart icon on every page.
        return 'menu-chart-contextual-family-tree menu-chart-pedigree';
    }

    public function chartBoxMenu(Individual $individual): Menu|null
    {
        return $this->isEnabled() && $individual->canShow() ? $this->chartMenu($individual) : null;
    }

    /** @param array<bool|int|string|array<string>|null> $parameters */
    public function chartUrl(Individual $individual, array $parameters = []): string
    {
        return route(ChartPage::class, ['tree' => $individual->tree()->name(), 'xref' => $individual->xref()]
            + $parameters + ['generations' => (new ChartSettings($this))->generations()]);
    }

    public function title(): string
    {
        return I18N::translate('Contextual family tree');
    }

    public function description(): string
    {
        return I18N::translate('Contextual Family Tree chart for webtrees, based on the design by José Luís Borges.');
    }

    public function customModuleAuthorName(): string
    {
        return 'Hermann Hartenthaler';
    }

    public function customModuleVersion(): string
    {
        return trim((string) file_get_contents(dirname(__DIR__) . '/latest-version.txt'));
    }

    public function customModuleLatestVersionUrl(): string
    {
        return 'https://raw.githubusercontent.com/hartenthaler/hh_contextual_family_tree/main/latest-version.txt';
    }

    public function customModuleSupportUrl(): string
    {
        return 'https://github.com/hartenthaler/hh_contextual_family_tree';
    }

    /** Optional hh_legal_notice contract; no dependency on that module.
     *  @return array<string,mixed>
     */
    public function privacyNotices(): array
    {
        return [
            'third_party_services' => [[
                'service_id' => 'gov', 'name' => 'GOV',
                'url' => 'https://gov.genealogy.net/', 'country' => 'Germany',
                'privacy_url' => 'https://www.compgen.de/datenschutzerklaerung/',
                'description' => I18N::translate('If GOV place hierarchies are selected, opening a person popup retrieves public place objects through GOV4Webtrees and its server cache. Person names, record identifiers and event dates are not sent to GOV.'),
                'data' => [I18N::translate('Public GOV place identifiers, server IP address and technical request metadata')],
            ]],
            'personal_data' => [[
                'category_id' => 'display-preferences',
                'name' => I18N::translate('Contextual family tree display preferences'),
                'special_category' => false,
                'description' => I18N::translate(
                    'The legend preference is saved in browser storage. Personal chart settings are saved in the user profile.'
                ),
                'data' => [I18N::translate('Legend visibility (open or closed)'),
                    I18N::translate('Personal chart display settings')],
            ]],
            'security_measures' => [
                I18N::translate(
                    'The server checks webtrees permissions before sending family tree data to the browser.'
                ),
                I18N::translate(
                    'Charts are calculated in the browser with local resources, without external rendering services.'
                ),
                I18N::translate(
                    'Genealogical chart data stays in memory; the module does not save it in browser storage.'
                ),
            ],
        ];
    }

    public function resourcesFolder(): string
    {
        return dirname(__DIR__) . '/resources/';
    }

    /** @return array<string,string> */
    public function customTranslations(string $language): array
    {
        $language = strtolower(explode('-', str_replace('_', '-', $language))[0]);
        if (!preg_match('/^[a-z]{2,3}$/D', $language)) {
            return [];
        }
        $file = $this->resourcesFolder() . 'lang/' . $language . '.mo';
        try {
            if (!is_file($file)) {
                return [];
            }
            $modern = 'Fisharebest\\Webtrees\\I18N\\Translation';
            if (class_exists($modern)) {
                $stream = fopen($file, 'rb');
                if ($stream === false) {
                    return [];
                }
                try {
                    return $modern::fromMoStream($stream)->toArray();
                } finally {
                    fclose($stream);
                }
            }
            $legacy = 'Fisharebest\\Localization\\Translation';
            return class_exists($legacy) ? (new $legacy($file))->asArray() : [];
        } catch (\Throwable) {
            // Catalog replacement during an update must not make the control panel unavailable.
            return [];
        }
    }
}
