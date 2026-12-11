<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use InvalidArgumentException;
use LengthException;

// Adapter semantics derived from cft_gramps_adapter.py at c31170180e39a8dad9c0ac0f92847e2b61d234c5.
// Compute/render reference: c1772e83b9c87a153642bf16578404f9af9fcf07; new reader features tracked in #44/#46/#47.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later

/** Bounded, request-local webtrees adapter for cft-people-map/1. */
final readonly class TreeReader
{
    public const MAX_PEOPLE = 10000;

    public function __construct(private VisibilityPolicy $visibility)
    {
    }

    private function individual(string $xref): Individual
    {
        $person = Registry::individualFactory()->make($xref, $this->visibility->tree);
        if ($person === null || !$this->visibility->person($person)) {
            $this->visibility->deny();
        }
        return $person;
    }

    /** @return array{xref:string,h:string,m:string,label:string}|null */
    private function choice(Family $family, FamilyReader $reader): array|null
    {
        [$h, $m] = $reader->partners($family);
        if ($h === null || $m === null || $h->xref() === $m->xref()) {
            return null;
        }
        return ['xref' => $family->xref(), 'h' => $h->xref(), 'm' => $m->xref(),
            'label' => $this->visibility->name($h) . ' + ' . $this->visibility->name($m)];
    }

    public function rootFamilies(string $xref, string|null $family = null): RootSelection
    {
        $this->visibility->assertScope();
        return $this->select($this->individual($xref), $family, new FamilyReader($this->visibility));
    }

    private function select(Individual $person, string|null $requested, FamilyReader $reader): RootSelection
    {
        $own = $reader->spouseFamilies($person);
        $choices = [];
        foreach ($own as $family) {
            $choice = $this->choice($family, $reader);
            if ($choice !== null) {
                $choices[] = $choice;
            }
        }
        if ($requested !== null) {
            foreach (array_merge($own, $reader->biologicalFamilies($person)) as $family) {
                $choice = $this->choice($family, $reader);
                if ($family->xref() === $requested && $choice !== null) {
                    $isSpouse = in_array($family, $own, true);
                    return new RootSelection($isSpouse ? $choices : [$choice], $requested,
                        $isSpouse ? null : $person->xref(), null);
                }
            }
            $this->visibility->deny();
        }
        if ($choices !== []) {
            return new RootSelection($choices, $choices[0]['xref'], null, null);
        }
        $family = $reader->parents($person)['family'];
        $choice = $family === null ? null : $this->choice($family, $reader);
        if ($choice !== null) {
            return new RootSelection([$choice], $choice['xref'], $person->xref(), null);
        }
        return new RootSelection([], null, null,
            I18N::translate('No accessible couple is available for this contextual family tree.'));
    }

    public function read(string $xref, string|null $family = null, int $generations = 2,
        int|null $referenceYear = null): PeopleMap
    {
        if ($generations < 1 || $generations > 6) {
            throw new InvalidArgumentException('Generations must be between 1 and 6.');
        }
        $this->visibility->assertScope();
        $families = new FamilyReader($this->visibility);
        $selection = $this->select($this->individual($xref), $family, $families);
        $choices = array_column($selection->choices, null, 'xref');
        $root = $choices[$selection->selected ?? ''] ?? ['h' => '', 'm' => ''];
        $required = $this->collect($root['h'], $root['m'], $generations + 2, $families);
        uksort($required, static fn (string|int $a, string|int $b): int => strnatcmp((string) $a, (string) $b));
        $reader = new PersonReader($this->visibility, $families);
        $people = [];
        foreach ($required as $id => $person) {
            $people[$id] = $reader->read($person);
        }
        return new PeopleMap($selection, $root['h'], $root['m'], $generations,
            $referenceYear ?? (int) date('Y'), $people, array_values(array_unique($families->warnings)));
    }

    /** @return array<string,Individual> */
    private function collect(string $h, string $m, int $depth, FamilyReader $families): array
    {
        $queue = [[$h, $m, $depth]];
        $seen = [];
        $required = [];
        for ($position = 0; $position < count($queue); ++$position) {
            [$father, $mother, $remaining] = $queue[$position];
            $key = json_encode([$father, $mother, $remaining], JSON_THROW_ON_ERROR);
            if (($father === '' && $mother === '') || $remaining < 1 || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            foreach ([$father, $mother] as $id) {
                if ($id === '') {
                    continue;
                }
                $person = $this->individual($id);
                $required[$id] = $person;
                foreach ($families->spouseFamilies($person) as $family) {
                    [$fh, $fm] = $families->partners($family);
                    if ([$fh?->xref() ?? '', $fm?->xref() ?? ''] === [$father, $mother]) {
                        foreach ($families->children($family) as $child) {
                            $required[$child->xref()] = $child;
                        }
                    }
                }
                if ($remaining > 1) {
                    [$ph, $pm] = $families->parents($person)['selected'];
                    $queue[] = [$ph, $pm, $remaining - 1];
                }
            }
            if (count($required) > self::MAX_PEOPLE) {
                throw new LengthException(I18N::translate('This family tree contains too many records for one request.'));
            }
        }
        return $required;
    }
}
