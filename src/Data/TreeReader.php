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

// Adapter semantics derived from CFT 1.0.0 cft_gramps_adapter.py,
// upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
// Compute/render reference: 874dbbf513e51b382c01f23f9340b36065e62b79.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later

/** Bounded, request-local webtrees adapter for cft-people-map/1. */
final readonly class TreeReader
{
    public const MAX_PEOPLE = 10000;
    private const MAX_ROOT_FAMILIES = 10000;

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
        $date = $reader->union($family, '')->date;
        $label = $this->visibility->name($h) . ' + ' . $this->visibility->name($m);
        return ['xref' => $family->xref(), 'h' => $h->xref(), 'm' => $m->xref(),
            'label' => $label . ($date === null ? '' : ' — ' . $date->year)];
    }

    public function rootFamilies(string $xref, string|null $family = null): RootSelection
    {
        $this->visibility->assertScope();
        return $this->select($this->individual($xref), $family, new FamilyReader($this->visibility));
    }

    /** @param list<Family> $families
     *  @return list<Family>
     */
    private function completeFamilies(array $families, FamilyReader $reader): array
    {
        $complete = [];
        foreach ($families as $family) {
            if ($this->choice($family, $reader) !== null) {
                $complete[$family->xref()] = $family;
            }
        }
        return array_values($complete);
    }

    /** @return list<array{xref:string,h:string,m:string,label:string}> */
    private function coupleChoices(Family $selected, FamilyReader $reader, Individual $active): array
    {
        $partners = $reader->partners($selected);
        if ($partners[1]?->xref() === $active->xref()) {
            $partners = array_reverse($partners);
        }
        $families = [];
        $sequences = [];
        foreach ($partners as $partner) {
            $sequence = [];
            if ($partner !== null) {
                foreach ($reader->spouseFamilies($partner) as $family) {
                    $families[$family->xref()] = $family;
                    $sequence[] = $family->xref();
                }
            }
            $sequences[] = $sequence;
        }
        $order = FamilyOrder::merge($sequences[0], $sequences[1]);
        $families[$selected->xref()] = $selected;
        if (!in_array($selected->xref(), $order, true)) {
            $order[] = $selected->xref();
        }
        $choices = [];
        foreach ($order as $id) {
            $choice = $this->choice($families[$id], $reader);
            if ($choice !== null) {
                $choices[] = $choice;
            }
        }
        return $choices;
    }

    /** Stateless bookmarks may follow several menu steps, but never hidden or unrelated links.
     *  @param list<Family> $roots
     */
    private function reachableRoot(array $roots, string $requested, FamilyReader $reader): Family
    {
        $target = Registry::familyFactory()->make($requested, $this->visibility->tree);
        if ($target === null || !$this->visibility->familyLinks($target) || $this->choice($target, $reader) === null) {
            $this->visibility->deny();
        }
        $queue = $roots;
        $queued = array_fill_keys(array_map(static fn (Family $f): string => $f->xref(), $roots), true);
        $seen = [];
        $expanded = [];
        for ($position = 0; $position < count($queue); ++$position) {
            $family = $queue[$position];
            $id = $family->xref();
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            if ($id === $requested) {
                return $family;
            }
            if (count($seen) >= self::MAX_ROOT_FAMILIES) {
                $this->visibility->deny();
            }
            foreach ($reader->partners($family) as $partner) {
                if ($partner !== null && !isset($expanded[$partner->xref()])) {
                    $expanded[$partner->xref()] = true;
                    foreach ($this->completeFamilies($reader->spouseFamilies($partner), $reader) as $next) {
                        if (!isset($queued[$next->xref()])) {
                            if (count($queued) >= self::MAX_ROOT_FAMILIES) {
                                $this->visibility->deny();
                            }
                            $queued[$next->xref()] = true;
                            $queue[] = $next;
                        }
                    }
                }
            }
        }
        $this->visibility->deny();
    }

    private function select(Individual $person, string|null $requested, FamilyReader $reader): RootSelection
    {
        $own = $this->completeFamilies($reader->spouseFamilies($person), $reader);
        $origins = $this->completeFamilies($reader->biologicalFamilies($person), $reader);
        if ($requested !== null) {
            $selected = $this->reachableRoot(array_merge($own, $origins), $requested, $reader);
        } else {
            $parent = $reader->parents($person)['family'];
            $selected = $own[0] ?? ($parent !== null && $this->choice($parent, $reader) !== null ? $parent : null);
        }
        if ($selected === null) {
            return new RootSelection([], null, null,
                $reader->missingParentsWarning($person)
                    ?? I18N::translate('No accessible couple is available for this contextual family tree.'));
        }
        $isOwn = in_array($selected->xref(), array_map(static fn (Family $f): string => $f->xref(), $own), true);
        $isOrigin = in_array($selected->xref(), array_map(static fn (Family $f): string => $f->xref(), $origins), true);
        return new RootSelection($this->coupleChoices($selected, $reader, $person), $selected->xref(),
            !$isOwn && $isOrigin ? $person->xref() : null, null);
    }

    public function read(string $xref, string|null $family = null, int $generations = 2,
        int|null $referenceYear = null): PeopleMap
    {
        if (!GenerationLimits::isValid($generations)) {
            throw new InvalidArgumentException('Generations must be between 1 and ' . GenerationLimits::MAX . '.');
        }
        $this->visibility->assertScope();
        $families = new FamilyReader($this->visibility);
        $selection = $this->select($this->individual($xref), $family, $families);
        $choices = array_column($selection->choices, null, 'xref');
        $root = $choices[$selection->selected ?? ''] ?? ['h' => '', 'm' => ''];
        [$required, $placeholders, $ancestry] = $this->collect($root['h'], $root['m'], $generations + 2, $families);
        uksort($required, static fn (string|int $a, string|int $b): int => strnatcmp((string) $a, (string) $b));
        $reader = new PersonReader($this->visibility, $families);
        $people = [];
        foreach ($required as $id => $person) {
            $people[$id] = $reader->read($person);
        }
        // Anonymous children have no birth order; append after the visible records.
        ksort($placeholders);
        $people += $placeholders;
        return new PeopleMap($selection, $root['h'], $root['m'], $generations,
            $referenceYear ?? (int) date('Y'), $people, $families->warningsForAncestry($ancestry));
    }

    /** Layout attachment only, not a biological assertion about a protected child.
     *  @return array<string,mixed>
     */
    private static function privateChild(string $id, string $father, string $mother): array
    {
        return ['id' => $id, 'name' => '', 'name_parts' => ['', '', [], ''], 'sex' => 'U',
            'birth' => null, 'death' => null, 'life_events' => [], 'alive' => 'U',
            'father' => $father, 'mother' => $mother, 'biological_parent_pairs' => [[$father, $mother]],
            'has_biological_descendants' => false, 'marriages' => [], 'private' => true,
            'birth_fallback' => null, 'death_fallback' => null, 'recorded_birth' => null, 'recorded_death' => null];
    }

    /** @return array{array<string,Individual>,array<string,array<string,mixed>>,list<string>} */
    private function collect(string $h, string $m, int $depth, FamilyReader $families): array
    {
        $queue = [[$h, $m, $depth]];
        $seen = [];
        $required = [];
        $anonymous = [];
        $placeholders = [];
        $ancestry = [];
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
                // The last internal generation supplies anchors. Parents of the
                // last visible generation are not displayed and need no warning.
                if ($remaining > 2) {
                    $ancestry[$id] = $id;
                }
                $required[$id] = $person;
                foreach ($families->spouseFamilies($person) as $family) {
                    [$fh, $fm] = $families->partners($family);
                    if ([$fh?->xref() ?? '', $fm?->xref() ?? ''] === [$father, $mother]) {
                        foreach ($families->children($family) as $child) {
                            $required[$child->xref()] = $child;
                        }
                        foreach ($families->privateChildren($family) as $child) {
                            // Deduplicate repeated unions without sending the real XREF or correlating other couples.
                            $key = json_encode([$child->xref(), $father, $mother], JSON_THROW_ON_ERROR);
                            if (!isset($anonymous[$key])) {
                                if (count($required) + count($placeholders) >= self::MAX_PEOPLE) {
                                    throw new LengthException(I18N::translate('This family tree contains too many records for one request.'));
                                }
                                $id = 'private-' . bin2hex(random_bytes(12));
                                $anonymous[$key] = $id;
                                $placeholders[$id] = self::privateChild($id, $father, $mother);
                            }
                        }
                    }
                }
                if ($remaining > 1) {
                    [$ph, $pm] = $families->parents($person)['selected'];
                    $queue[] = [$ph, $pm, $remaining - 1];
                }
            }
            if (count($required) + count($placeholders) > self::MAX_PEOPLE) {
                throw new LengthException(I18N::translate('This family tree contains too many records for one request.'));
            }
        }
        return [$required, $placeholders, array_values($ancestry)];
    }
}
