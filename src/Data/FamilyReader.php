<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

// Adapter semantics derived from cft_gramps_adapter.py at c31170180e39a8dad9c0ac0f92847e2b61d234c5.
// Compute/render reference: c1772e83b9c87a153642bf16578404f9af9fcf07; new reader features tracked in #44/#46/#47.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later

/** Visible biological links plus a separate core-authorized anonymous-child path. */
final class FamilyReader
{
    /** @var list<string> */
    public array $warnings = [];

    /** @var array<string,array{selected:array{string,string},pairs:list<array{string,string}>,family:Family|null}> */
    private array $parents = [];

    public function __construct(private readonly VisibilityPolicy $visibility)
    {
    }

    /** @return array{Individual|null,Individual|null} */
    public function partners(Family $family): array
    {
        $partners = ['HUSB' => null, 'WIFE' => null];
        foreach ($this->visibility->familyLinkFacts($family, ['HUSB', 'WIFE']) as $fact) {
            $person = $fact->target();
            $tag = substr($fact->tag(), 4);
            if ($person instanceof Individual && $this->visibility->person($person) && $partners[$tag] === null) {
                $partners[$tag] = $person;
            }
        }
        return [$partners['HUSB'], $partners['WIFE']];
    }

    /** @return list<Family> */
    public function spouseFamilies(Individual $person): array
    {
        $families = [];
        foreach ($this->visibility->facts($person, ['FAMS']) as $fact) {
            $family = $fact->target();
            if (!$family instanceof Family || !$this->visibility->familyLinks($family)) {
                continue;
            }
            [$h, $m] = $this->partners($family);
            if ($h?->xref() === $person->xref() || $m?->xref() === $person->xref()) {
                $families[$family->xref()] = $family;
            }
        }
        return array_values($families);
    }

    /** @return list<Family> */
    public function biologicalFamilies(Individual $person): array
    {
        $families = [];
        foreach ($this->visibility->facts($person, ['FAMC']) as $fact) {
            if (!in_array(strtolower(trim($fact->attribute('PEDI'))), ['', 'birth'], true)) {
                continue;
            }
            $family = $fact->target();
            if (!$family instanceof Family || !$this->visibility->familyLinks($family)) {
                continue;
            }
            foreach ($this->visibility->familyLinkFacts($family, ['CHIL']) as $childLink) {
                if ($childLink->target()?->xref() === $person->xref()) {
                    $families[$family->xref()] = $family;
                }
            }
        }
        return array_values($families);
    }

    /** @return array{selected:array{string,string},pairs:list<array{string,string}>,family:Family|null} */
    public function parents(Individual $person): array
    {
        if (isset($this->parents[$person->xref()])) {
            return $this->parents[$person->xref()];
        }
        $pairs = [];
        $complete = [];
        $partial = null;
        foreach ($this->biologicalFamilies($person) as $family) {
            [$h, $m] = $this->partners($family);
            $pair = [$h?->xref() ?? '', $m?->xref() ?? ''];
            if ($pair === ['', ''] || ($pair[0] !== '' && $pair[0] === $pair[1])) {
                continue;
            }
            if (!in_array($pair, $pairs, true)) {
                $pairs[] = $pair;
                if ($h !== null && $m !== null) {
                    $complete[] = ['selected' => $pair, 'family' => $family];
                } else {
                    $partial ??= ['selected' => $pair, 'family' => $family];
                }
            }
        }
        if (count($complete) > 1) {
            $this->warnings[] = I18N::translate('More than one visible biological parent couple is recorded; the first is used.');
        }
        return $this->parents[$person->xref()] = ($complete[0] ?? $partial
            ?? ['selected' => ['', ''], 'family' => null]) + ['pairs' => $pairs];
    }

    /** @return list<Individual> */
    public function children(Family $family): array
    {
        $children = [];
        foreach ($this->visibility->familyLinkFacts($family, ['CHIL']) as $fact) {
            $child = $fact->target();
            if (!$child instanceof Individual || !$this->visibility->person($child)) {
                continue;
            }
            foreach ($this->biologicalFamilies($child) as $parents) {
                if ($parents->xref() === $family->xref()) {
                    $children[$child->xref()] = $child;
                }
            }
        }
        return array_values($children);
    }

    /** Core-authorized existence only; callers must never serialize these records.
     *  @return list<Individual>
     */
    public function privateChildren(Family $family): array
    {
        if (!$this->visibility->familyLinks($family)
            || $this->visibility->tree->getPreference('SHOW_PRIVATE_RELATIONSHIPS') !== '1') {
            return [];
        }
        $children = [];
        $links = $this->visibility->anonymousChildLinks($family);
        // The core applies its private-relationships rule here. No explicit Hidden access level.
        foreach ($family->children() as $child) {
            if (isset($links[$child->xref()]) && $child->tree()->id() === $this->visibility->tree->id()
                && !$this->visibility->person($child)) {
                $children[$child->xref()] = $child;
            }
        }
        return array_values($children);
    }

    public function union(Family $family, string $spouse): Union
    {
        $married = false;
        $date = null;
        $split = null;
        $status = null;
        foreach ($this->visibility->facts($family, ['MARR', 'DIV', 'ANUL']) as $fact) {
            $candidate = CftDate::fromGedcom($fact->attribute('DATE'));
            if ($fact->tag() === 'FAM:MARR') {
                $married = true;
                $date = Union::earliest($date, $candidate);
            } elseif ($status === null || Union::latest($split, $candidate) === $candidate) {
                $split = Union::latest($split, $candidate);
                $status = $fact->tag() === 'FAM:ANUL' ? 'A' : 'D';
            }
        }
        return new Union($spouse, $status ?? ($married ? 'M' : 'O'), $date, $split);
    }

    /** @return list<Union> */
    public function unions(Individual $person): array
    {
        $unions = [];
        foreach ($this->spouseFamilies($person) as $family) {
            [$h, $m] = $this->partners($family);
            $spouse = $h?->xref() === $person->xref() ? $m : $h;
            if ($spouse === null || $spouse->xref() === $person->xref()) {
                continue;
            }
            $union = $this->union($family, $spouse->xref());
            if (isset($unions[$spouse->xref()])) {
                $union = $unions[$spouse->xref()]->merge($union);
                $this->warnings[] = I18N::translate('Repeated visible unions of the same couple have been combined.');
            }
            $unions[$spouse->xref()] = $union;
        }
        return array_values($unions);
    }
}
