<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Date\GregorianDate;
use JsonSerializable;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Recorded date only. Layout estimates belong to the preprocessor, never here. */
final readonly class CftDate implements JsonSerializable
{
    private function __construct(
        public string $original,
        public string $modifier,
        public int $year,
        public int $month,
        public int $day,
        public int|null $endYear,
        public string $qualifier,
        public int $sortValue,
    ) {
    }

    public static function fromGedcom(string $original): self|null
    {
        $date = new Date($original);
        if (!$date->isOK() || $date->minimumDate()->year() === 0) {
            return null;
        }
        preg_match('/^(BEF|AFT|TO|FROM|BET|ABT|EST|CAL|INT)\b/', trim($original), $matches);
        $modifier = $matches[1] ?? '';
        $range = ($modifier === 'BET' && str_contains($original, ' AND '))
            || ($modifier === 'FROM' && str_contains($original, ' TO '));
        $qualifier = match (true) {
            $range => 'range',
            in_array($modifier, ['BEF', 'TO'], true) => 'before',
            in_array($modifier, ['AFT', 'FROM'], true) => 'after',
            $modifier !== '' => 'estimated',
            default => 'exact',
        };
        $start = new GregorianDate($date->minimumDate());
        $end = new GregorianDate($date->maximumDate());
        // A partial non-Gregorian date uses the core's conventional midpoint conversion.
        if (str_contains($original, '@#D') && !str_contains($original, '@#DGREGORIAN@')
            && ($start->month() === 0 || $start->day() === 0) && $qualifier === 'exact') {
            $qualifier = 'estimated';
        }
        return new self($original, $modifier, $start->year(), $start->month(), $start->day(),
            $range ? $end->year() : null, $qualifier, $date->minimumJulianDay());
    }

    /** @return array{year:int,month:int,day:int,end_year:int|null,qualifier:string,sort_value:int} */
    public function jsonSerialize(): array
    {
        return ['year' => $this->year, 'month' => $this->month, 'day' => $this->day,
            'end_year' => $this->endYear, 'qualifier' => $this->qualifier, 'sort_value' => $this->sortValue];
    }

    /** A baptism/burial date estimates a different event, not an exact birth/death. */
    public function asFallback(): self
    {
        return new self($this->original, $this->modifier, $this->year, $this->month, $this->day,
            null, 'estimated', $this->sortValue);
    }
}
