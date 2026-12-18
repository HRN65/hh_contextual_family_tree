<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\PlaceDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places\EventPlaces;
use LengthException;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Request-local detail data. Never serialize GEDCOM, core record objects or inferred dates. */
final class ChartDetails
{
    public const MAX_EVENTS = 20000;
    public const MAX_TEXT_BYTES = 8192;

    private int $events = 0;

    private readonly EventPlaces $eventPlaces;

    /** @param array<string,bool|int|float> $options */
    public function __construct(private readonly VisibilityPolicy $visibility, private readonly array $options = [])
    {
        $this->eventPlaces = new EventPlaces($visibility, $options);
    }

    /** @return array{persons:object,families:object} */
    public function read(PeopleMap $map, bool $compact = false): array
    {
        $this->visibility->assertScope();
        $this->events = 0;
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
            if ($compact) {
                // The tab links directly to the core person page; no popup events or family links are needed.
                $persons[$xref] = $this->identity($person) + [
                    'interactive' => $person->canShowName() && $this->visibility->facts($person, ['NAME']) !== [],
                ];
                continue;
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
            if (!$canRoot && $map->selection->focus !== $person->xref()) {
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
                'places_url' => ($this->options['place_gov_historical'] ?? false)
                    || ($this->options['place_gov_current'] ?? false)
                    ? route(PlaceDetails::class, ['tree' => $this->visibility->tree->name(), 'xref' => $person->xref()])
                    : null,
                'families' => $own, 'notices' => $reader->parentNotices($person),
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
            $places = $this->eventPlaces->read($fact);
            $events[] = ['event_key' => PlaceDetails::eventKey($record, $fact->id()),
                'tag' => $fact->tag(), 'label' => $this->text($fact->label()),
                'date' => $this->text($date->display($this->visibility->tree)),
                'sort_value' => $date->isOK() ? $date->minimumJulianDay() : null,
                'date_original' => $this->bounded($fact->attribute('DATE')),
                'places' => $places, 'place' => $places[0] ?? null];
        }
        return $events;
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
