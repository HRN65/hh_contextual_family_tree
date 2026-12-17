<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Ancestor generations above the root family, excluding the reader's helper levels. */
final class GenerationLimits
{
    public const MAX = 6;

    public static function isValid(mixed $value): bool
    {
        return (is_int($value) || is_string($value))
            && preg_match('/^[1-9][0-9]*$/D', (string) $value) === 1
            && (int) $value <= self::MAX;
    }
}
