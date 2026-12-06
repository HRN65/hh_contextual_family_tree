<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

use JsonSerializable;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class PeopleMap implements JsonSerializable
{
    /** @param array<string,array<string,mixed>> $people
     *  @param list<string> $warnings
     */
    public function __construct(public RootSelection $selection, public string $husband, public string $wife,
        public int $generations, public int $referenceYear, public array $people, public array $warnings)
    {
    }

    /** @return array<string,mixed> */
    public function jsonSerialize(): array
    {
        return ['schema' => 'cft-people-map/1', 'root' => ['h' => $this->husband, 'm' => $this->wife],
            'generations' => $this->generations + 2, 'reference_year' => $this->referenceYear,
            'people' => (object) $this->people, 'selection' => $this->selection, 'warnings' => $this->warnings];
    }
}
