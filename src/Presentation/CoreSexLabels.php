<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\Elements\SexXValue;

/** Core-owned vocabulary: never extract these labels into the module catalog. */
final class CoreSexLabels
{
    /** @return array<string,string> */
    public static function labels(): array
    {
        $sexClass = 'Fisharebest\\Webtrees\\Enums\\Sex';
        if (enum_exists($sexClass)) {
            $values = [];
            foreach (['M', 'F', 'U', 'X'] as $code) {
                $values[$code] = $sexClass::from($code)->label();
            }
        } else {
            // In 2.2 the core element supplies its own contexts, including unknown sex.
            $values = (new SexXValue(''))->values();
        }
        return ['Male' => $values['M'], 'Female' => $values['F'],
            'Unknown' => $values['U'], 'Other' => $values['X']];
    }
}
