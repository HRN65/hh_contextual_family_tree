<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Module\AbstractModule;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Module\ModuleCustomTrait;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Module registration; the planned chart is not implemented yet. */
final class ContextualFamilyTreeModule extends AbstractModule implements ModuleCustomInterface
{
    use ModuleCustomTrait;

    public function title(): string
    {
        return I18N::translate('Contextual family tree');
    }

    public function description(): string
    {
        return I18N::translate('Contextual Family Tree for webtrees, based on the design by José Luís Borges. In development.');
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

    public function resourcesFolder(): string
    {
        return dirname(__DIR__) . '/resources/';
    }

    /** @return array<string,string> */
    public function customTranslations(string $language): array
    {
        if ($language !== 'de') {
            return [];
        }
        $file = $this->resourcesFolder() . 'lang/de.mo';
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
