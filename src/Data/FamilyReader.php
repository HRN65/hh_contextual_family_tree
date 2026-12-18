<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

// Adapter semantics derived from CFT 1.0.0 cft_gramps_adapter.py,
// upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
// Compute/render reference: 874dbbf513e51b382c01f23f9340b36065e62b79.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later

/** Visible biological links plus a separate core-authorized anonymous-child path. */
final class FamilyReader
{
    /** @var list<string> */
    public array $warnings = [];

    /** @var array<string,string> */
    private array $parentSelectionWarnings = [];

    /** Only report ambiguous choices whose parents are used in the displayed ancestry.
     *  @param list<string>|null $people
     *  @return list<string>
     */
    public function warningsForAncestry(array|null $people = null): array
    {
        $parents = $people === null ? $this->parentSelectionWarnings
            : array_intersect_key($this->parentSelectionWarnings, array_fill_keys($people, true));
        return array_values(array_unique(array_merge($this->warnings, array_values($parents))));
    }

    /** @var array<string,array{selected:array{string,string},pairs:list<array{string,string}>,family:Family|null}> */
    private array $parents = [];

    /** @var array<string,list<array{family:Family,status:string}>> */
    private array $birthLinks = [];

    /** @var array<string,array<string,mixed>> */
    private array $familyRecords = [];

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

    /** Only authorized FAMC facts supply PEDI/STAT; hidden links are never inferred.
     *  @return list<array{family:Family,status:string}>
     */
    private function birthLinks(Individual $person): array
    {
        if (isset($this->birthLinks[$person->xref()])) {
            return $this->birthLinks[$person->xref()];
        }
        $links = [];
        foreach ($this->visibility->facts($person, ['FAMC']) as $fact) {
            if (!in_array(strtolower(trim($fact->attribute('PEDI'))), ['', 'birth'], true)) {
                continue;
            }
            $family = $fact->target();
            if (!$family instanceof Family || !$this->visibility->familyLinks($family)) {
                continue;
            }
            foreach ($this->visibility->familyLinkFacts($family, ['CHIL']) as $childLink) {
                if ($childLink->target()?->xref() !== $person->xref()) {
                    continue;
                }
                $status = strtolower(trim($fact->attribute('STAT')));
                $status = in_array($status, ['disproven', 'challenged', 'proven'], true) ? $status : '';
                $id = $family->xref();
                // An explicit rejection must not be undone by a duplicate FAMC entry.
                $priority = ['' => 0, 'proven' => 1, 'challenged' => 2, 'disproven' => 3];
                if (!isset($links[$id]) || $priority[$status] > $priority[$links[$id]['status']]) {
                    $links[$id] = ['family' => $family, 'status' => $status];
                }
            }
        }
        return $this->birthLinks[$person->xref()] = array_values($links);
    }

    /** @return list<Family> */
    public function biologicalFamilies(Individual $person): array
    {
        $families = [];
        foreach ($this->birthLinks($person) as $link) {
            if ($link['status'] !== 'disproven') {
                $families[] = $link['family'];
            }
        }
        if (($warning = $this->missingParentsWarning($person)) !== null) {
            $this->warnings[] = $warning;
        }
        return $families;
    }

    public function missingParentsWarning(Individual $person): string|null
    {
        $links = $this->birthLinks($person);
        if ($links === [] || array_filter($links, static fn (array $link): bool => $link['status'] !== 'disproven')) {
            return null;
        }
        return I18N::translate('A disproven parent–child link was excluded. No biological parent family remains.');
    }

    /** @return list<string> */
    public function parentNotices(Individual $person): array
    {
        $notices = [];
        foreach ($this->birthLinks($person) as $link) {
            if ($link['status'] === 'challenged') {
                $notices[] = I18N::translate('The parent–child link to family %s is challenged.', $link['family']->xref());
            }
        }
        if (($warning = $this->missingParentsWarning($person)) !== null) {
            $notices[] = $warning;
        }
        return $notices;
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
            // Collection also reads buffer generations and children. Keep the owner
            // so the chart can suppress choices outside its displayed ancestry.
            $this->parentSelectionWarnings[$person->xref()] =
                $person->canShowName() && $this->visibility->facts($person, ['NAME']) !== []
                ? I18N::translate('Several parent-family links are recorded for %s; the first eligible family is used for ancestry.',
                    $this->visibility->name($person))
                : I18N::translate('Several parent-family links are recorded for a person in the chart; the first eligible family is used for ancestry.');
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

    /** Source FAMS/CHIL order, restricted to authorized biological links, including STAT.
     *  @return list<array<string,mixed>>
     */
    public function familyRecords(Individual $person): array
    {
        $records = [];
        foreach ($this->spouseFamilies($person) as $family) {
            $id = $family->xref();
            if (!isset($this->familyRecords[$id])) {
                [$h, $m] = $this->partners($family);
                $father = $h?->xref() ?? '';
                $mother = $m?->xref() ?? '';
                $union = $this->union($family, '');
                $children = array_map(static fn (Individual $child): string => $child->xref(), $this->children($family));
                $this->familyRecords[$id] = ['handle' => $id, 'id' => $id,
                    'father' => $father, 'mother' => $mother,
                    'date' => $union->date, 'split' => $union->split, 'status' => $union->status,
                    'child_order_by_parents' => [['father' => $father, 'mother' => $mother, 'children' => $children]]];
            }
            $records[] = $this->familyRecords[$id];
        }
        return $records;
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
