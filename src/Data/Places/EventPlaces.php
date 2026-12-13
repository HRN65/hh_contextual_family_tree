<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places;

use Fisharebest\Webtrees\Fact;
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
        if (($this->options['place_plac'] ?? true) && $fact->attribute('PLAC') !== '') {
            $place = $fact->place();
            $full = $this->text($place->fullName());
            $format = (int) ($this->options['place_format'] ?? -1);
            $places[] = ['label' => $format === -1 ? $this->text($place->shortName())
                : PlaceFormatter::format($this->text($fact->attribute('PLAC')), $format),
                'full_name' => $full, 'url' => $place->url(),
                'latitude' => $fact->latitude(), 'longitude' => $fact->longitude()];
        }
        if (($this->options['place_loc_historical'] ?? false) || ($this->options['place_loc_current'] ?? false)) {
            $xref = $this->shared->reference($fact);
            if ($xref !== null) {
                if ($this->options['place_loc_historical'] ?? false) {
                    $places[] = $this->shared->resolve($xref, $fact->attribute('DATE'));
                }
                if ($this->options['place_loc_current'] ?? false) {
                    $places[] = $this->shared->resolve($xref, null);
                }
            }
        }
        $unique = [];
        foreach ($places as $place) {
            if ($place !== null && $place['label'] !== '') {
                $key = $place['label'] . "\n" . $place['full_name'];
                $unique[$key] ??= $place;
            }
        }
        return array_values($unique);
    }

    private function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (strlen($text) > ChartDetails::MAX_TEXT_BYTES) {
            throw new LengthException();
        }
        return $text;
    }
}
