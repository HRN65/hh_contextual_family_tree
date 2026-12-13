<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization;

use Fisharebest\Webtrees\I18N;

/** Reuse core vocabulary without extracting it into the module catalog. */
final class MoreI18N
{
    public static function xlate(string $message, mixed ...$arguments): string
    {
        return I18N::translate($message, ...$arguments);
    }

    public static function xlateContext(string $context, string $message, mixed ...$arguments): string
    {
        return I18N::translateContext($context, $message, ...$arguments);
    }
}
