<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\ChartDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use LengthException;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class EventPlaces
{
    private SharedPlaceResolver $shared;

    /** @param array<string,bool|int|float> $options */
    public function __construct(VisibilityPolicy $visibility, private array $options = [])
    {
        $this->shared = new SharedPlaceResolver($visibility);
    }

    /** Only call for a fact already authorized by VisibilityPolicy.
     *  @return list<array<string,mixed>>
     */
    public function read(Fact $fact): array
    {
        $places = [];
        if (($this->options['place_plac'] ?? true) && trim($fact->attribute('PLAC')) !== '') {
            $place = $fact->place();
            $full = $this->text($place->fullName());
            $format = (int) ($this->options['place_format'] ?? -1);
            $places[] = ['label' => $format === -1 ? $this->text($place->shortName())
                : PlaceFormatter::format($this->bounded($fact->attribute('PLAC')), $format),
                'full_name' => $full, 'url' => $place->url(),
                'latitude' => $fact->latitude(), 'longitude' => $fact->longitude(),
                'origins' => [PlaceRows::origin('plac', 'recorded')]];
        }
        if (($this->options['place_loc_historical'] ?? false) || ($this->options['place_loc_current'] ?? false)) {
            $xref = $this->shared->reference($fact);
            if ($xref !== null) {
                if ($this->options['place_loc_historical'] ?? false) {
                    $historical = $this->shared->resolveAll($xref, $fact->attribute('DATE'));
                    foreach ($historical as $place) {
                        $places[] = $place + ['origins' => [PlaceRows::origin('local', 'historical')]];
                    }
                    if ($historical === [] && $this->shared->hasPublicName($xref)) {
                        $places[] = ['label' => I18N::translate('Historical hierarchy could not be determined.'),
                            'full_name' => '', 'url' => '', 'status' => 'unknown',
                            'origins' => [PlaceRows::origin('local', 'historical')]];
                    }
                }
                if ($this->options['place_loc_current'] ?? false) {
                    foreach ($this->shared->resolveAll($xref, null) as $place) {
                        $places[] = $place + ['origins' => [PlaceRows::origin('local', 'current')]];
                    }
                }
            }
        }
        return PlaceRows::merge($places);
    }

    private function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $this->bounded($text);
    }

    private function bounded(string $text): string
    {
        if (strlen($text) > ChartDetails::MAX_TEXT_BYTES) {
            throw new LengthException();
        }
        return $text;
    }
}
