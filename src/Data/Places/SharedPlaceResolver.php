<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\Places;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Factories\LocationFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\ChartDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\RequestCache;
use LengthException;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Reads GEDCOM-L directly; no Shared Places module or external lookup required. */
final class SharedPlaceResolver
{
    private RequestCache|null $coreCache = null;
    /** @var array<string,array{name:list<Fact>,parents:list<Fact>}|null> */
    private array $locations = [];
    private string|null $context = null;

    public function __construct(private readonly VisibilityPolicy $visibility)
    {
    }

    private function prepareContext(): void
    {
        // Request-local only. Also prevent stale permissions if a caller changes roles mid-request.
        $context = json_encode([Auth::id(), Auth::accessLevel($this->visibility->tree),
            Auth::isEditor($this->visibility->tree)], JSON_THROW_ON_ERROR);
        if ($context !== $this->context) {
            $this->context = $context;
            $this->coreCache = new RequestCache(Registry::cache());
            $this->locations = [];
        }
    }

    public function reference(Fact $event): string|null
    {
        $lines = explode("\n", $event->gedcom());
        $inPlace = false;
        foreach ($lines as $index => $line) {
            if (preg_match('/^2 /', $line)) {
                $inPlace = str_starts_with($line, '2 PLAC');
            }
            if (!preg_match('/^([23]) _LOC @([^@\s]+)@$/D', $line, $match)
                || ($match[1] === '3' && !$inPlace)) {
                continue;
            }
            // Preserve any explicit restrictions on the link itself.
            $level = (int) $match[1];
            $block = '1 _LOC @' . $match[2] . '@';
            foreach (array_slice($lines, $index + 1) as $child) {
                if (!preg_match('/^(\d+) (.*)$/D', $child, $sub) || (int) $sub[1] <= $level) {
                    break;
                }
                $block .= "\n" . ((int) $sub[1] - $level + 1) . ' ' . $sub[2];
            }
            $link = new Fact($block, $event->record(), sha1($block));
            return $link->canShow() ? $match[2] : null;
        }
        return null;
    }

    /** @return array{label:string,full_name:string,url:string}|null */
    public function resolve(string $xref, string|null $date): array|null
    {
        $date ??= strtoupper(Registry::timestampFactory()->now()->format('j M Y'));
        $period = self::period(new Date($date), $date);
        if ($period === null) {
            return null;
        }
        $names = [];
        $seen = [];
        $root = $xref;
        while ($xref !== '') {
            if (isset($seen[$xref]) || count($seen) >= 32) {
                return null;
            }
            $seen[$xref] = true;
            $node = $this->node($xref, $period);
            if ($node === null) {
                break; // Keep only the public prefix, without private markers or identifiers.
            }
            $names[] = $node['name'];
            $xref = $node['parent'];
        }
        if ($names === []) {
            return null;
        }
        $name = implode(', ', $names);
        if (strlen($name) > ChartDetails::MAX_TEXT_BYTES) {
            throw new LengthException();
        }
        $modern = 'Fisharebest\\Webtrees\\Http\\Controllers\\LocationPage';
        $legacy = 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\LocationPage';
        return ['label' => $name, 'full_name' => $name,
            'url' => route(class_exists($modern) ? $modern : $legacy,
                ['tree' => $this->visibility->tree->name(), 'xref' => $root])];
    }

    /** @param array{int,int} $period
     *  @return array{name:string,parent:string}|null
     */
    private function node(string $xref, array $period): array|null
    {
        $this->prepareContext();
        $cache = Registry::cache();
        $factory = Registry::locationFactory();
        try {
            // Only our core LocationFactory runs in this private, reusable request cache.
            // Never import extension objects or publish core decisions into the ordinary cache.
            Registry::cache($this->coreCache ?? throw new \LogicException('Uninitialized location cache.'));
            // Fact::canShow() follows _LOC targets through Registry as well. Keep those core-only too.
            Registry::locationFactory(new LocationFactory());
            if (!array_key_exists($xref, $this->locations)) {
                $this->locations[$xref] = $this->loadLocation($xref);
            }
            $location = $this->locations[$xref];
            if ($location === null) {
                return null;
            }
            $name = $this->choose($location['name'], $period);
            if ($name === null || trim($name->value()) === '') {
                return null;
            }
            $parent = $this->choose($location['parents'], $period);
            $parentId = $parent !== null && preg_match('/^@([^@\s]+)@$/D', $parent->value(), $match)
                ? $match[1] : '';
            $text = html_entity_decode(strip_tags($name->value()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return ['name' => trim($text), 'parent' => $parentId];
        } finally {
            Registry::locationFactory($factory);
            Registry::cache($cache);
        }
    }

    /** Read once inside our isolated Core cache; retain only authorized facts.
     *  @return array{name:list<Fact>,parents:list<Fact>}|null
     */
    private function loadLocation(string $xref): array|null
    {
        $record = (new LocationFactory())->make($xref, $this->visibility->tree);
        if ($record === null || !$this->visibility->record($record) || $record->isPendingDeletion()) {
            return null;
        }
        return ['name' => $this->visibility->facts($record, ['NAME']),
            'parents' => $this->visibility->facts($record, ['_LOC'])];
    }

    /** Prefer applicable dated facts over undated fallbacks.
     *  @param list<Fact> $facts
     *  @param array{int,int} $period
     */
    private function choose(array $facts, array $period): Fact|null
    {
        $fallback = null;
        foreach ($facts as $fact) {
            if ($fact->attribute('DATE') === '') {
                $fallback ??= $fact;
                continue;
            }
            $valid = self::period($fact->date(), $fact->attribute('DATE'));
            if ($valid !== null && $valid[0] <= $period[0] && $valid[1] >= $period[1]) {
                return $fact;
            }
        }
        return $fallback;
    }

    /** @return array{int,int}|null */
    private static function period(Date $date, string $original): array|null
    {
        if (!$date->isOK()) {
            return null;
        }
        $min = $date->minimumJulianDay();
        $max = $date->maximumJulianDay();
        preg_match('/^(BEF|TO|AFT|FROM) /', $original, $qualifier);
        return match ($qualifier[1] ?? '') {
            'BEF' => [PHP_INT_MIN, $min - 1],
            'TO' => [PHP_INT_MIN, $max],
            'AFT' => [$max + 1, PHP_INT_MAX],
            'FROM' => !preg_match('/^FROM .+ TO /', $original) ? [$min, PHP_INT_MAX] : [$min, $max],
            default => [$min, $max],
        };
    }
}
