<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use LengthException;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Request-local detail data. Never serialize GEDCOM, core record objects or inferred dates. */
final class ChartDetails
{
    public const MAX_EVENTS = 20000;
    public const MAX_TEXT_BYTES = 8192;

    private int $events = 0;

    /** @var array<string,array{label:string,full_name:string,url:string}> */
    private array $places = [];

    public function __construct(private readonly VisibilityPolicy $visibility)
    {
    }

    /** @return array{persons:object,families:object} */
    public function read(PeopleMap $map): array
    {
        $this->visibility->assertScope();
        $this->events = 0;
        $this->places = [];
        $reader = new FamilyReader($this->visibility);
        $persons = [];
        $families = [];
        foreach ($map->people as $xref => $data) {
            if (($data['private'] ?? false) === true) {
                continue;
            }
            $person = Registry::individualFactory()->make((string) $xref, $this->visibility->tree);
            if ($person === null || !$this->visibility->person($person)) {
                $this->visibility->deny();
            }
            $own = [];
            foreach ($reader->spouseFamilies($person) as $family) {
                [$husband, $wife] = $reader->partners($family);
                // Detail links must not expose a protected or absent partner/link.
                if ($husband === null || $wife === null || $husband->xref() === $wife->xref()) {
                    continue;
                }
                $id = $family->xref();
                $own[] = $id;
                if (!isset($families[$id])) {
                    $families[$id] = ['xref' => $id, 'url' => $this->recordUrl($family, 'FamilyPage'),
                        'partners' => [$this->identity($husband), $this->identity($wife)],
                        'events' => $this->facts($family, ['MARR', 'DIV', 'ANUL', 'ENGA'])];
                }
            }
            $canRoot = $own !== [];
            if (!$canRoot) {
                $parents = $reader->parents($person);
                $canRoot = $parents['selected'][0] !== '' && $parents['selected'][1] !== '';
            }
            $identity = $this->identity($person);
            $persons[$xref] = $identity + [
                'interactive' => $person->canShowName() && $this->visibility->facts($person, ['NAME']) !== [],
                // Compatibility alias: editing is offered by the core on the person page.
                'edit_url' => $person->canEdit() ? $identity['url'] : null,
                'root_url' => !$canRoot ? null : route(ChartPage::class,
                    ['tree' => $this->visibility->tree->name(), 'xref' => $person->xref(), 'generations' => $map->generations]),
                'events' => $this->facts($person, ['BIRT', 'CHR', 'BAPM', 'DEAT', 'BURI', 'CREM']),
                'families' => $own,
            ];
        }
        return ['persons' => (object) $persons, 'families' => (object) $families];
    }

    /** @return array{xref:string,name:string,url:string} */
    private function identity(Individual $person): array
    {
        return ['xref' => $person->xref(), 'name' => $this->bounded($this->visibility->name($person)),
            'url' => $this->recordUrl($person, 'IndividualPage')];
    }

    private function recordUrl(GedcomRecord $record, string $page): string
    {
        $modern = 'Fisharebest\\Webtrees\\Http\\Controllers\\' . $page;
        $legacy = 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\' . $page;
        // Avoid record->url(): a core-generated slug can contain a protected NAME.
        return route(class_exists($modern) ? $modern : $legacy,
            ['tree' => $this->visibility->tree->name(), 'xref' => $record->xref()]);
    }

    /** @param list<string> $tags
     *  @return list<array<string,mixed>>
     */
    private function facts(GedcomRecord $record, array $tags): array
    {
        $events = [];
        foreach ($this->visibility->facts($record, $tags) as $fact) {
            if (++$this->events > self::MAX_EVENTS) {
                throw new LengthException();
            }
            $date = $fact->date();
            $events[] = ['tag' => $fact->tag(), 'label' => $this->text($fact->label()),
                'date' => $this->text($date->display($this->visibility->tree)),
                'sort_value' => $date->isOK() ? $date->minimumJulianDay() : null,
                'date_original' => $this->bounded($fact->attribute('DATE')),
                'place' => $this->place($fact)];
        }
        return $events;
    }

    /** @return array<string,mixed>|null */
    private function place(Fact $fact): array|null
    {
        $name = $this->bounded($fact->attribute('PLAC'));
        if ($name === '') {
            return null;
        }
        if (!isset($this->places[$name])) {
            $place = $fact->place();
            $this->places[$name] = ['label' => $this->text($place->shortName()),
                'full_name' => $this->text($place->fullName()), 'url' => $place->url()];
        }
        // Only formatting is shared within this read; coordinates belong to this visible fact.
        return $this->places[$name] + ['latitude' => $fact->latitude(), 'longitude' => $fact->longitude()];
    }

    private function text(string $html): string
    {
        return $this->bounded(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function bounded(string $text): string
    {
        if (strlen($text) > self::MAX_TEXT_BYTES) {
            throw new LengthException();
        }
        return $text;
    }
}
