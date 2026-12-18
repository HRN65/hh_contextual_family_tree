<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Throwable;

/** Deferred lookup for already authorized events. Never substitutes local data for GOV. */
final readonly class GovPlaces
{
    private SharedPlaceResolver $shared;

    /** @param array<string,bool|int|float> $options */
    public function __construct(VisibilityPolicy $visibility, private GovProvider $provider, private array $options)
    {
        $this->shared = new SharedPlaceResolver($visibility);
    }

    /** @return list<array<string,mixed>> */
    public function read(Fact $event): array
    {
        $id = $this->identifier($event);
        if ($id === null && trim($event->attribute('PLAC')) === '') {
            $xref = $this->shared->reference($event);
            if ($xref === null || !$this->shared->hasPublicName($xref)) {
                return [];
            }
        }
        $rows = [];
        foreach (['historical', 'current'] as $time) {
            if (!($this->options['place_gov_' . $time] ?? false)) {
                continue;
            }
            $origin = PlaceRows::origin('gov', $time);
            $period = $time === 'current' ? PlacePeriod::today() : PlacePeriod::event($event->attribute('DATE'));
            if ($period === null) {
                $rows[] = $this->status($origin, I18N::translate('Historical hierarchy could not be determined.'));
                continue;
            }
            $matches = [];
            try {
                if ($id !== null && $this->provider->available()) {
                    $matches = $this->provider->hierarchies($id, $period);
                }
            } catch (Throwable) {
                // Provider outages/budgets must leave the person popup usable. No raw error details.
            }
            if ($matches === []) {
                $rows[] = $this->status($origin, I18N::translate('GOV hierarchy is not available.'));
            }
            foreach ($matches as $match) {
                $rows[] = ['label' => $match['label'], 'full_name' => $match['label'], 'url' => '',
                    'validity' => PlacePeriod::label($match['period']), 'origins' => [$origin],
                    'adjustment' => $match['modified'] ? I18N::translate('With local GOV adjustments') : ''];
            }
        }
        return PlaceRows::merge($rows);
    }

    /** @return array<string,mixed> */
    private function status(string $origin, string $label): array
    {
        return ['label' => $label, 'full_name' => '', 'url' => '', 'status' => 'unknown', 'origins' => [$origin]];
    }

    private function identifier(Fact $event): ?string
    {
        $ids = [];
        $lines = explode("\n", $event->gedcom());
        $inPlace = false;
        foreach ($lines as $index => $line) {
            if (str_starts_with($line, '2 ')) {
                $inPlace = str_starts_with($line, '2 PLAC');
            }
            if (!preg_match('/^([23]) _GOV ([A-Za-z0-9_][A-Za-z0-9_.-]{1,63})$/D', $line, $match)
                || ($match[1] === '3' && !$inPlace)) {
                continue;
            }
            $level = (int) $match[1];
            $block = '1 _GOV ' . $match[2];
            foreach (array_slice($lines, $index + 1) as $child) {
                if (!preg_match('/^(\d+) (.*)$/D', $child, $sub) || (int) $sub[1] <= $level) {
                    break;
                }
                $block .= "\n" . ((int) $sub[1] - $level + 1) . ' ' . $sub[2];
            }
            $fact = new Fact($block, $event->record(), sha1($block));
            if ($fact->canShow() && !$fact->isPendingDeletion()) {
                $ids[] = $match[2];
            }
        }
        if ($ids === []) {
            $xref = $this->shared->reference($event);
            foreach ($xref === null ? [] : $this->shared->govFacts($xref) as $fact) {
                if (preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{1,63}$/D', $fact->value())) {
                    $ids[] = $fact->value();
                }
            }
        }
        $ids = array_values(array_unique($ids));
        return count($ids) === 1 ? $ids[0] : null;
    }
}
