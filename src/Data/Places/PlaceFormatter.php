<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places;

use Carbon\Carbon;
use ReflectionClass;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** PLAC formatting only. Historical shared-place hierarchies remain complete. */
final class PlaceFormatter
{
    /** @var array<string,array{string,string}>|null */
    private static array|null $countries = null;

    public static function format(string $place, int $format): string
    {
        $parts = array_map('trim', explode(',', $place));
        if ($format === 0) {
            return $place;
        }
        $city = $parts[0];
        if ($format === 5) {
            return $city !== '' ? $city : $place;
        }
        $country = $parts[count($parts) - 1];
        $codes = self::codes($country);
        if ($codes === null && in_array($format, [20, 30], true)) {
            return $place; // Never invent an ISO code for an unknown or historical country.
        }
        if ($codes !== null) {
            $country = match ($format) {
                20 => $codes[0],
                30 => $codes[1],
                default => self::countryName($country, $codes),
            };
        }
        $formatted = count($parts) === 1 ? $country
            : implode(', ', array_filter([$city, $country], static fn (string $part): bool => $part !== ''));
        return $formatted !== '' ? $formatted : $place;
    }

    /** @return array{string,string}|null */
    private static function codes(string $name): array|null
    {
        if (self::$countries === null) {
            $file = dirname(__DIR__, 3) . '/resources/data/country-codes.json';
            $json = is_readable($file) ? file_get_contents($file) : false;
            $decoded = $json === false ? [] : json_decode($json, true);
            self::$countries = [];
            if (is_array($decoded)) {
                foreach ($decoded as $key => $codes) {
                    if (is_string($key) && is_array($codes) && count($codes) === 2
                        && isset($codes[0], $codes[1]) && is_string($codes[0]) && is_string($codes[1])) {
                        self::$countries[$key] = [$codes[0], $codes[1]];
                    }
                }
            }
        }
        $key = mb_strtolower($name, 'UTF-8');
        if (isset(self::$countries[$key])) {
            return self::$countries[$key];
        }
        foreach (self::$countries as $codes) {
            if (in_array(strtoupper($name), $codes, true)) {
                return $codes;
            }
        }
        return null;
    }

    /** Expand existing codes; preserve country names in the recorded language.
     *  @param array{string,string} $codes
     */
    private static function countryName(string $original, array $codes): string
    {
        if (!in_array(strtoupper($original), $codes, true)) {
            return $original;
        }
        $service = 'Fisharebest\\Webtrees\\Statistics\\Service\\CountryService';
        if (class_exists($service)) {
            return (new $service())->getAllCountries()[$codes[1]] ?? $original;
        }
        // webtrees 2.3 no longer has CountryService. Carbon ships an English ISO list.
        $file = (new ReflectionClass(Carbon::class))->getFileName();
        $regions = $file === false ? '' : dirname($file) . '/List/regions.php';
        $names = is_file($regions) ? require $regions : [];
        return $names[$codes[0]] ?? $original;
    }
}
