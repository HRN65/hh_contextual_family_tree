<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;

// Adapter semantics derived from CFT 1.0.0 cft_gramps_adapter.py,
// upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
// Compute/render reference: 874dbbf513e51b382c01f23f9340b36065e62b79.
// SEX X and the fourth call-name component follow the pinned 1.0.0 adapter.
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

    /** @return array{string,string,list<array{string,string,string}>,string} */
    private function nameParts(Individual $person, string $name): array
    {
        $parts = [$name, '', [], ''];
        if (!$person->canShowName()) {
            return $parts;
        }
        foreach ($this->visibility->facts($person, ['NAME']) as $fact) {
            $raw = $fact->value();
            if (preg_match('~^(.*?) ?/([^/]*)/(.*)$~', $raw, $matches)) {
                $surname = str_replace('*', '', $matches[2]);
                $parts = [trim(str_replace('*', '', $matches[1])), $surname, [['', $surname, '']], ''];
            }
            $callName = trim(str_replace('*', '', $fact->attribute('_RUFNAME')));
            if ($callName === '') {
                // Match webtrees' starred-name convention, including compound call names.
                $given = $fact->attribute('GIVN');
                $given = str_contains($given, '*') ? $given : explode('/', $raw, 2)[0];
                preg_match_all('/(\S+)\*/u', $given, $marked);
                $words = array_map(static fn (string $word): string => str_replace('*', '', $word), $marked[1]);
                $callName = implode(' ', $words);
            }
            $parts[3] = $callName;
            break;
        }
        return $parts;
    }

    /** Recorded age only; do not derive a birth date or consult hidden death facts. */
    private function deathAge(Individual $person): string|null
    {
        $ages = [];
        foreach ($this->visibility->facts($person, ['DEAT']) as $fact) {
            $age = trim($fact->attribute('AGE'));
            if ($age !== '' && strlen($age) <= 32) {
                $ages[$age] = true;
            }
        }
        return count($ages) === 1 ? (string) array_key_first($ages) : null;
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
        $nameParts = $this->nameParts($person, $name);
        $sex = 'U';
        foreach ($this->visibility->facts($person, ['SEX']) as $fact) {
            $sex = match ($fact->value()) { 'M' => 'M', 'F' => 'F', 'X' => 'O', default => 'U' };
            break;
        }
        $data = ['id' => $person->xref(), 'name' => $name, 'name_parts' => $nameParts, 'sex' => $sex,
            'birth' => $birth['date'], 'death' => $death['date'], 'life_events' => $life,
            'alive' => $death['present'] ? 'N' : 'Y', 'father' => $parents['selected'][0],
            'mother' => $parents['selected'][1], 'biological_parent_pairs' => $parents['pairs'],
            'parent_family_handle' => $parents['family']?->xref(),
            'families' => $this->families->familyRecords($person),
            'has_biological_descendants' => $descendants,
            'marriages' => array_map(static fn (Union $union): array => $union->toArray(), $this->families->unions($person)),
            'birth_fallback' => $birth['tag'] !== null && $birth['tag'] !== 'BIRT' ? $birth['tag'] : null,
            'death_fallback' => $death['tag'] !== null && $death['tag'] !== 'DEAT' ? $death['tag'] : null,
            'recorded_birth' => $birth['date']?->original, 'recorded_death' => $death['date']?->original];
        $age = $this->deathAge($person);
        return $age === null ? $data : $data + ['death_age' => $age];
    }
}
