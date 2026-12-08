<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\I18N;

/** Literal gettext calls remain visible to Poedit; the fixed Python hook uses these keys. */
final class RendererMessages
{
    /** @return array<string,string> */
    public static function labels(): array
    {
        return [
            'b.' => I18N::translate('b.'), 'd.' => I18N::translate('d.'),
            // TRANSLATORS: Keep the Python placeholders {person}, {husband}, {wife} and {date} unchanged.
            'CFT for {person}' => I18N::translate('CFT for {person}'),
            'CFT for {husband} and {wife}' => I18N::translate('CFT for {husband} and {wife}'),
            '(root without partner)' => I18N::translate('(root without partner)'),
            'Generated on {date}' => I18N::translate('Generated on {date}'),
        ];
    }

    /** @return array<string,string> */
    public static function interface(): array
    {
        return [
            'unavailable' => I18N::translate('The diagram is not yet available in this module version.'),
            'data' => I18N::translate('Loading family data…'),
            'runtime' => I18N::translate('Starting the diagram…'),
            'drawing' => I18N::translate('Drawing the contextual family tree…'),
            'ready' => I18N::translate('The diagram is ready.'),
            'cancelled' => I18N::translate('Diagram loading was cancelled.'),
            'network' => I18N::translate('The family data could not be loaded. Please try again.'),
            'timeout' => I18N::translate('The diagram took too long to start. Please try again.'),
            'runtimeError' => I18N::translate('Your browser could not start the diagram. Please try again or contact the site administrator.'),
            'invalid' => I18N::translate('The diagram could not be displayed. Please contact the site administrator.'),
        ];
    }

    /** @return array<string,string> */
    public static function interaction(): array
    {
        return [
            'root' => I18N::translate('Make root'),
            'person' => I18N::translate('View individual'),
            'edit' => I18N::translate('Edit'),
            'close' => I18N::translate('Close'),
            'partner' => I18N::translate('Partner'),
            'place' => I18N::translate('Place'),
            'noRoot' => I18N::translate('No accessible couple is available for this contextual family tree.'),
            'fullscreenError' => I18N::translate('Full screen is not available in this browser.'),
        ];
    }
}
