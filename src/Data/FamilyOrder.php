<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

// Derived from merge_family_order(), CFT 1.0.0, upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adaptation)
// SPDX-License-Identifier: GPL-3.0-or-later

/** Merge stored sequences; conflicting secondary constraints never reverse the primary order. */
final class FamilyOrder
{
    /** @param list<string> $primary
     *  @param list<string> $secondary
     *  @return list<string>
     */
    public static function merge(array $primary, array $secondary): array
    {
        $primary = array_values(array_unique($primary));
        $secondary = array_values(array_unique($secondary));
        $handles = array_values(array_unique(array_merge($primary, $secondary)));
        $successors = array_fill_keys($handles, []);
        foreach ([$primary, $secondary] as $index => $sequence) {
            for ($i = 1; $i < count($sequence); ++$i) {
                [$first, $second] = [$sequence[$i - 1], $sequence[$i]];
                if ($index === 0 || !self::reaches($successors, $second, $first)) {
                    $successors[$first][$second] = true;
                }
            }
        }
        $incoming = array_fill_keys($handles, 0);
        foreach ($successors as $following) {
            foreach ($following as $handle => $_) {
                ++$incoming[$handle];
            }
        }
        $ordered = [];
        while ($incoming !== []) {
            foreach ($handles as $handle) {
                if (($incoming[$handle] ?? -1) === 0) {
                    $ordered[] = $handle;
                    unset($incoming[$handle]);
                    foreach ($successors[$handle] as $next => $_) {
                        --$incoming[$next];
                    }
                    break;
                }
            }
        }
        return $ordered;
    }

    /** @param array<string,array<string,bool>> $successors */
    private static function reaches(array $successors, string $start, string $target): bool
    {
        $pending = [$start];
        $visited = [];
        while ($pending !== []) {
            $node = array_pop($pending);
            if ($node === $target) {
                return true;
            }
            if (!isset($visited[$node])) {
                $visited[$node] = true;
                array_push($pending, ...array_keys($successors[$node]));
            }
        }
        return false;
    }
}
