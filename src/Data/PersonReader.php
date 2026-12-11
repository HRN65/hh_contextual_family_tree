<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

// Adapter semantics derived from cft_gramps_adapter.py at c31170180e39a8dad9c0ac0f92847e2b61d234c5.
// Compute/render reference: c1772e83b9c87a153642bf16578404f9af9fcf07.
// SEX X supported; remaining reader features tracked in #46/#47.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class PersonReader
{
    private const LIFE_TAGS = ['ADOP', 'BAPM', 'BARM', 'BASM', 'BLES', 'CHR', 'CHRA', 'CONF',
        'FCOM', 'ORDN', 'CENS', 'RESI', 'OCCU', 'RETI', 'EDUC', 'GRAD', 'EMIG', 'IMMI', 'NATU', 'WILL'];

    public function __construct(private VisibilityPolicy $visibility, private FamilyReader $families)
    {
    }

    /** @return array{date:CftDate|null,tag:string|null,present:bool} */
    private function vital(Individual $person, string $primary, string $fallback1, string $fallback2): array
    {
        $present = false;
        foreach ([$primary, $fallback1, $fallback2] as $tag) {
            foreach ($this->visibility->facts($person, [$tag]) as $fact) {
                $present = true;
                $date = CftDate::fromGedcom($fact->attribute('DATE'));
                if ($date !== null) {
                    return ['date' => $tag === $primary ? $date : $date->asFallback(),
                        'tag' => $tag, 'present' => true];
                }
            }
        }
        return ['date' => null, 'tag' => null, 'present' => $present];
    }

    /** @return array<string,mixed> */
    public function read(Individual $person): array
    {
        $this->visibility->assertScope();
        if (!$this->visibility->person($person)) {
            $this->visibility->deny();
        }
        $birth = $this->vital($person, 'BIRT', 'CHR', 'BAPM');
        $death = $this->vital($person, 'DEAT', 'BURI', 'CREM');
        $parents = $this->families->parents($person);
        $life = [];
        foreach ($this->visibility->facts($person, self::LIFE_TAGS) as $fact) {
            $date = CftDate::fromGedcom($fact->attribute('DATE'));
            if ($date !== null && $date->qualifier !== 'before') {
                $life[] = $date;
            }
        }
        $descendants = false;
        foreach ($this->families->spouseFamilies($person) as $family) {
            $descendants = $descendants || $this->families->children($family) !== [];
            // Only allowed life-attesting family events, never burial/probate/custom events.
            foreach ($this->visibility->facts($family, ['MARR', 'ENGA']) as $fact) {
                $date = CftDate::fromGedcom($fact->attribute('DATE'));
                if ($date !== null && $date->qualifier !== 'before') {
                    $life[] = $date;
                }
            }
        }
        $name = $this->visibility->name($person);
        $nameParts = [$name, '', []];
        if ($person->canShowName()) {
            foreach ($this->visibility->facts($person, ['NAME']) as $fact) {
                if (preg_match('~^(.*?) ?/([^/]*)/(.*)$~', $fact->value(), $matches)) {
                    $nameParts = [trim($matches[1]), $matches[2], [['', $matches[2], '']]];
                }
                break;
            }
        }
        $sex = 'U';
        foreach ($this->visibility->facts($person, ['SEX']) as $fact) {
            $sex = match ($fact->value()) { 'M' => 'M', 'F' => 'F', 'X' => 'O', default => 'U' };
            break;
        }
        return ['id' => $person->xref(), 'name' => $name, 'name_parts' => $nameParts, 'sex' => $sex,
            'birth' => $birth['date'], 'death' => $death['date'], 'life_events' => $life,
            'alive' => $death['present'] ? 'N' : 'Y', 'father' => $parents['selected'][0],
            'mother' => $parents['selected'][1], 'biological_parent_pairs' => $parents['pairs'],
            'has_biological_descendants' => $descendants,
            'marriages' => array_map(static fn (Union $union): array => $union->toArray(), $this->families->unions($person)),
            'birth_fallback' => $birth['tag'] !== null && $birth['tag'] !== 'BIRT' ? $birth['tag'] : null,
            'death_fallback' => $death['tag'] !== null && $death['tag'] !== 'DEAT' ? $death['tag'] : null,
            'recorded_birth' => $birth['date']?->original, 'recorded_death' => $death['date']?->original];
    }
}
