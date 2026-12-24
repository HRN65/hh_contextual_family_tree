<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\ContextualFamilyTreeModule;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\GenerationLimits;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class ChartSettings
{
    public const USER_KEY = 'hh_cft_options';
    /** GOV confederations hidden by default: League of Nations, United Nations, European Union. */
    public const HIDDEN_CONFEDERATIONS = ['object_320423', 'object_1285561', 'object_1176980'];
    private const HIDDEN_CONFEDERATIONS_KEY = 'gov_hidden_confederations';

    public function __construct(private ContextualFamilyTreeModule $module)
    {
    }

    /** @return array<string,array{
     *      label:string,default:bool|int|float,min?:int|float,max?:int|float,step?:int|float,
     *      help?:string,choices?:array<int,string>
     *  }>
     */
    public static function fields(): array
    {
        return [
            'place_loc_historical' => ['label' => I18N::translate('Places: local _LOC hierarchy at the event date'),
                'default' => false],
            'place_loc_current' => ['label' => I18N::translate('Places: local _LOC hierarchy today'),
                'default' => false],
            'place_gov_historical' => ['label' => I18N::translate('Places: GOV hierarchy at the event date'),
                'default' => false,
                'help' => I18N::translate('Requires GOV4Webtrees and a GOV identifier. Administrative hierarchies are loaded when opening a person popup. Date ranges may show several variants; missing or open dates are not replaced with today.')],
            'place_gov_current' => ['label' => I18N::translate('Places: GOV hierarchy today'), 'default' => false,
                'help' => I18N::translate('Local _LOC data and GOV are separate sources. Neither source silently replaces the other. Religious hierarchies are not included.')],
            'place_plac' => ['label' => I18N::translate('Places: use GEDCOM PLAC'), 'default' => true],
            'place_format' => ['label' => I18N::translate('GEDCOM PLAC display format'), 'default' => -1,
                'choices' => [
                    -1 => I18N::translate('Follow the webtrees place display preference'),
                    0 => I18N::translate('Complete place'),
                    5 => I18N::translate('Locality only'),
                    10 => I18N::translate('Locality and country name'),
                    20 => I18N::translate('Locality and two-letter country code'),
                    30 => I18N::translate('Locality and three-letter country code'),
                ]],
            'generations' => ['label' => I18N::translate('Default ancestor generations'), 'default' => 2,
                'min' => 1, 'max' => GenerationLimits::MAX, 'step' => 1],
            'max_age' => ['label' => I18N::translate('Maximum lifespan in years'), 'default' => 95,
                'min' => 65, 'max' => 130, 'step' => 1],
            'show_dates' => ['label' => I18N::translate('Display dates in the chart'), 'default' => true],
            'show_ages' => ['label' => I18N::translate('Display ages in the chart'), 'default' => true],
            'multiple_marriages' => ['label' => I18N::translate('Display other marriages'), 'default' => true],
            'show_title' => ['label' => I18N::translate('Display the chart title'), 'default' => true],
            'show_footer' => ['label' => I18N::translate('Display the chart footer'), 'default' => true],
            'show_time_axis' => ['label' => I18N::translate('Display time axes'), 'default' => false],
            'font_factor' => ['label' => I18N::translate('Chart font size factor'), 'default' => 1.0,
                'min' => 0.5, 'max' => 2, 'step' => 0.05],
            'name_length' => ['label' => I18N::translate('Maximum name length in chart boxes'), 'default' => 25,
                'min' => 4, 'max' => 30, 'step' => 1],
            'box_width_factor' => ['label' => I18N::translate('Box width factor'), 'default' => 1.0,
                'min' => 0.5, 'max' => 3.0, 'step' => 0.1,
                'help' => I18N::translate('Adjust the width of individual boxes without changing their height, font size or child symbols. 1.0 is the original width. Each generation is limited separately by its available horizontal space.')],
            'auto_couple_span' => ['label' => I18N::translate('Determine the couple timespan automatically'),
                'default' => true],
            'couple_time_span' => ['label' => I18N::translate('Years per couple box height'), 'default' => 100,
                'min' => 100, 'max' => 250, 'step' => 1],
            'use_gramps_colors' => ['label' => I18N::translate('Chart color palette'), 'default' => false],
            'arrow_return_vertical_clearance' => ['label' => I18N::translate('Return arrow vertical clearance'),
                'default' => 1.0,
                'min' => 0, 'max' => 2.5, 'step' => 0.05],
            'long_arrow_offset_x' => ['label' => I18N::translate('Long arrow horizontal offset'), 'default' => 0.0,
                'min' => -1, 'max' => 1, 'step' => 0.05],
            'long_arrow_offset_y' => ['label' => I18N::translate('Long arrow vertical offset'), 'default' => 0.0,
                'min' => -1, 'max' => 1, 'step' => 0.05],
            'long_return_offset_x' => ['label' => I18N::translate('Long return arrow offset X'), 'default' => 0.0,
                'min' => -1, 'max' => 1, 'step' => 0.05],
            'long_return_offset_y' => ['label' => I18N::translate('Long return arrow offset Y'), 'default' => 0.0,
                'min' => -1, 'max' => 1, 'step' => 0.05],
        ];
    }

    /** @param array<string,mixed> $values
     *  @param array<string,bool|int|float> $base
     *  @return array<string,bool|int|float>
     */
    public static function normalize(array $values, array $base = []): array
    {
        $result = [];
        foreach (self::fields() as $key => $field) {
            $fallback = $base[$key] ?? $field['default'];
            $value = $values[$key] ?? $fallback;
            if (is_bool($field['default'])) {
                $result[$key] = is_bool($value) ? $value : in_array($value, [1, '1', 'true', 'on'], true);
            } elseif (isset($field['choices'])) {
                $result[$key] = (is_int($value) || (is_string($value) && preg_match('/^-?[0-9]+$/D', $value)))
                    && array_key_exists((int) $value, $field['choices']) ? (int) $value : $fallback;
            } elseif (isset($field['min'], $field['max'])
                && is_scalar($value) && is_numeric($value) && is_finite((float) $value)) {
                $number = max($field['min'], min($field['max'], (float) $value));
                $result[$key] = is_int($field['default']) ? (int) $number : (float) $number;
            } else {
                $result[$key] = $fallback;
            }
        }
        if (!$result['place_plac'] && !$result['place_loc_historical'] && !$result['place_loc_current']
            && !$result['place_gov_historical'] && !$result['place_gov_current']) {
            $result['place_plac'] = true;
        }
        return $result;
    }

    /** @return array<string,mixed> */
    private function decode(string $value): array
    {
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string,bool|int|float> */
    public function defaults(): array
    {
        return self::normalize($this->decode($this->module->getPreference('chart_options', '{}')));
    }

    /** @return array<string,bool|int|float> */
    public function effective(): array
    {
        $defaults = $this->defaults();
        $options = Auth::check()
            ? self::normalize($this->decode(Auth::user()->getPreference(self::USER_KEY)), $defaults) : $defaults;
        $options['show_time_axis'] = $options['show_time_axis'] && $this->timeAxisAllowed();
        return $options;
    }

    /** Preferences offered to users; without the administrator's permission the time axis is left out.
     *  @return array<string,bool|int|float>
     */
    public function userOptions(): array
    {
        $options = $this->effective();
        if (!$this->timeAxisAllowed()) {
            unset($options['show_time_axis']);
        }
        return $options;
    }

    /** @param array<string,mixed> $values */
    public function saveUser(array $values): void
    {
        if (!Auth::check()) {
            return;
        }
        $defaults = $this->defaults();
        if (!$this->timeAxisAllowed()) {
            // The form does not offer this choice now; keep the earlier one.
            unset($values['show_time_axis']);
            $values += array_intersect_key($this->decode(Auth::user()->getPreference(self::USER_KEY)),
                ['show_time_axis' => true]);
        }
        $overrides = [];
        foreach (self::normalize($values, $defaults) as $key => $value) {
            if ($value !== $defaults[$key]) {
                $overrides[$key] = $value;
            }
        }
        Auth::user()->setPreference(self::USER_KEY, json_encode($overrides, JSON_THROW_ON_ERROR));
    }

    public function resetUser(): void
    {
        if (Auth::check()) {
            Auth::user()->setPreference(self::USER_KEY, '');
        }
    }

    /** @param array<string,mixed> $values */
    public function saveDefaults(array $values): void
    {
        $this->module->setPreference('chart_options', json_encode(self::normalize($values), JSON_THROW_ON_ERROR));
    }

    public function generations(): int
    {
        return (int) $this->effective()['generations'];
    }

    /** Administrator setting only: whether time axes can be displayed at all. */
    public function timeAxisAllowed(): bool
    {
        return $this->module->getPreference('time_axis', '0') === '1';
    }

    /** Administrator setting only; an empty list shows every confederation.
     *  @return list<string>
     */
    public function hiddenConfederations(): array
    {
        return self::govIdentifiers($this->module->getPreference(self::HIDDEN_CONFEDERATIONS_KEY,
            implode(', ', self::HIDDEN_CONFEDERATIONS)));
    }

    public function saveHiddenConfederations(string $value): void
    {
        $this->module->setPreference(self::HIDDEN_CONFEDERATIONS_KEY, implode(', ', self::govIdentifiers($value)));
    }

    /** Accepts identifiers or copied GOV addresses, separated by commas, semicolons or white space.
     *  @return list<string>
     */
    private static function govIdentifiers(string $value): array
    {
        $ids = [];
        foreach (preg_split('/[\s,;]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            $id = preg_replace('~^https?://gov\.genealogy\.net/(?:item/show/)?~i', '', $entry) ?? '';
            if (preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{1,63}$/D', $id)) {
                $ids[$id] = $id;
            }
        }
        return array_values(array_slice($ids, 0, 100));
    }

    /** @return array<string,string> */
    public static function colorDefaults(): array
    {
        return ['male_color' => '#c9e6ed', 'female_color' => '#ffa5a5',
            'other_color' => '#fcf3d6', 'unknown_color' => '#ffffff'];
    }

    /** @return array<string,string> */
    public static function colorLabels(): array
    {
        return ['male_color' => I18N::translate('Module palette: male'),
            'female_color' => I18N::translate('Module palette: female'),
            'other_color' => I18N::translate('Module palette: other'),
            'unknown_color' => I18N::translate('Module palette: unknown')];
    }

    /** @return array<string,string> */
    public function colors(): array
    {
        $colors = self::colorDefaults();
        foreach ($colors as $key => $default) {
            $value = $this->module->getPreference($key, $default);
            $colors[$key] = preg_match('/^#[0-9a-f]{6}$/iD', $value) ? strtolower($value) : $default;
        }
        return $colors;
    }

    /** @param array<string,mixed> $values */
    public function saveColors(array $values): void
    {
        foreach (self::colorDefaults() as $key => $default) {
            $value = $values[$key] ?? $default;
            $this->module->setPreference($key,
                is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value) ? strtolower($value) : $default);
        }
    }
}
