<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization\MoreI18N;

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
            'ownFamilyRoot' => I18N::translate('Use family with partner as root'),
            'person' => I18N::translate('View individual'),
            'edit' => MoreI18N::xlate('Edit'),
            'close' => MoreI18N::xlate('close'),
            'partner' => MoreI18N::xlate('Spouse'),
            'place' => MoreI18N::xlate('Place'),
            'govLoading' => I18N::translate('Loading GOV hierarchies…'),
            'govUnavailable' => I18N::translate('GOV hierarchy is not available.'),
            'noRoot' => I18N::translate('No accessible couple is available for this contextual family tree.'),
            'fullscreenError' => I18N::translate('Full screen is not available in this browser.'),
        ];
    }

    /** @return array<string,string> */
    public static function legend(): array
    {
        return CoreSexLabels::labels() + [
            'Contextual Family Trees — Legend' => I18N::translate('Contextual Family Trees — Legend'),
            'Known biological parent(s)' => I18N::translate('Known biological parent(s)'),
            'Husband' => MoreI18N::xlate('Husband'), 'Wife' => MoreI18N::xlate('Wife'),
            'Marriage recorded' => I18N::translate('Marriage recorded'),
            'Marriage date known' => I18N::translate('Marriage date known'),
            'Divorce recorded' => I18N::translate('Divorce recorded'),
            'Divorce date known' => I18N::translate('Divorce date known'),
            'Missing dates' => I18N::translate('Missing dates'),
            'Previous family' => I18N::translate('Previous family'),
            'Subsequent family' => I18N::translate('Subsequent family'),
            'Further ancestry recorded' => I18N::translate('Further ancestry recorded'),
            'Children' => MoreI18N::xlate('Children'),
            'Without further news' => I18N::translate('Without further news'),
            'Died in infancy (under 5 years)' => I18N::translate('Died in infancy (under 5 years)'),
            'Died as a minor (5–17 years)' => I18N::translate('Died as a minor (5–17 years)'),
            'Alive or died with no recorded descendants' => I18N::translate('Alive or died with no recorded biological descendants'),
            'With partner but no recorded descendants' => I18N::translate('With partner but no recorded biological descendants'),
            'With recorded descendants' => I18N::translate('With recorded biological descendants'),
            'Direct ancestor (connecting arrow)' => I18N::translate('Direct ancestor (connecting arrow)'),
            'Date prefixes: ~ estimated, < before, > after, ? unknown.' =>
                I18N::translate('Date prefixes: ~ estimated, < before, > after, ? unknown.'),
            'Dashed empty box: insufficient dates; one edge tick per other family.' =>
                I18N::translate('Dashed empty box: insufficient dates; one edge tick per other family.'),
        ];
    }

    /** @return array<string,string> */
    public static function tools(): array
    {
        return [
            'title' => I18N::translate('Contextual family tree'),
            'lifespan' => I18N::translate('Box height represents lifespan. Dotted edges mark missing dates; ~ marks an estimate.'),
            'conventions' => I18N::translate('These are drawing conventions, not additional recorded facts. Crossed rings also represent annulment.'),
            'dateRanges' => I18N::translate('Date ranges such as BET 1800 AND 1810 are simplified in the chart: birth >1800, death <1810, marriage or separation 1805 (midpoint). The popup shows the full recorded date.'),
            'printHint' => I18N::translate('Prints the whole diagram on one page. Choose landscape orientation; browser headers and footers can be disabled.'),
            'exportError' => I18N::translate('The diagram could not be exported. Try a lower PNG resolution or use SVG.'),
            'exporting' => I18N::translate('Preparing the export…'),
        ];
    }
}
