<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

final readonly class RootSelection
{
    /** @param list<array{xref:string,h:string,m:string,label:string}> $choices */
    public function __construct(public array $choices, public string|null $selected,
        public string|null $focus, public string|null $message)
    {
    }
}
