<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

// Adapter semantics derived from cft_gramps_adapter.py at c31170180e39a8dad9c0ac0f92847e2b61d234c5.
// Compute/render reference: c1772e83b9c87a153642bf16578404f9af9fcf07; new reader features tracked in #44/#46/#47.
// Copyright (C) 2019-2026 José Luís Cabral de Moura Borges (original, GPL-2.0-or-later)
// Copyright (C) 2026 Hermann Hartenthaler (webtrees adapter)
// SPDX-License-Identifier: GPL-3.0-or-later
// Merge semantics adapted from cft_gramps_adapter.py, José Luís Borges,
// GPL-2.0-or-later, upstream c31170180e39a8dad9c0ac0f92847e2b61d234c5.

final readonly class Union
{
    public function __construct(public string $spouse, public string $status,
        public CftDate|null $date, public CftDate|null $split)
    {
    }

    /** Missing dates sort last, exactly as marriage_date_key() in the original. */
    public static function compareDates(CftDate|null $a, CftDate|null $b): int
    {
        $left = $a === null ? [true, 0, 0, 0, 0] : [false, $a->sortValue, $a->year, $a->month, $a->day];
        $right = $b === null ? [true, 0, 0, 0, 0] : [false, $b->sortValue, $b->year, $b->month, $b->day];
        return $left <=> $right;
    }

    public function merge(self $other): self
    {
        if ($other->status === 'O') {
            return $this;
        }
        if ($this->status === 'O') {
            return $other;
        }
        $date = self::earliest($this->date, $other->date);
        $split = self::latest($this->split, $other->split);
        if (in_array($other->status, ['D', 'A'], true)
            && (!in_array($this->status, ['D', 'A'], true) || $split === $other->split)) {
            return new self($this->spouse, $other->status, $date, $split);
        }
        return new self($this->spouse, $this->status, $date, $this->split);
    }

    public static function earliest(CftDate|null $a, CftDate|null $b): CftDate|null
    {
        return $a === null ? $b : ($b === null || self::compareDates($a, $b) <= 0 ? $a : $b);
    }

    public static function latest(CftDate|null $a, CftDate|null $b): CftDate|null
    {
        return $a === null ? $b : ($b === null || self::compareDates($a, $b) > 0 ? $a : $b);
    }

    /** @return array{spouse:string,status:string,date:CftDate|null,split:CftDate|null} */
    public function toArray(): array
    {
        return ['spouse' => $this->spouse, 'status' => $this->status, 'date' => $this->date, 'split' => $this->split];
    }
}
