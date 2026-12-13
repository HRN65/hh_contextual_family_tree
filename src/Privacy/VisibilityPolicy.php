<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\Http\Exceptions\HttpException;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization\MoreI18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleTabInterface;
use Fisharebest\Webtrees\Module\ModuleInterface;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\TreeService;
use Fisharebest\Webtrees\Tree;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Request-scoped; private existence uses only the core-authorized, separately masked child path. */
final readonly class VisibilityPolicy
{
    public function __construct(public Tree $tree, private ModuleInterface $module)
    {
    }

    public function assertScope(bool $tab = false): void
    {
        $accessible = Registry::container()->get(TreeService::class)->all()
            ->first(fn (Tree $tree): bool => $tree->id() === $this->tree->id());
        if ($accessible === null || !$this->module->isEnabled()) {
            $this->deny();
        }
        try {
            Auth::checkComponentAccess($this->module, ModuleChartInterface::class, $this->tree, Auth::user());
            if ($tab) {
                Auth::checkComponentAccess($this->module, ModuleTabInterface::class, $this->tree, Auth::user());
            }
        } catch (HttpException) {
            // 2.2 uses HttpAccessDeniedException; 2.3 uses HttpForbiddenException.
            $this->deny();
        }
    }

    public function deny(): never
    {
        // Same message for absent, unrelated and protected input. No XREFs in errors.
        throw new HttpNotFoundException(I18N::translate('The requested family tree data is not available.'));
    }

    public function record(GedcomRecord|null $record): bool
    {
        return $record !== null && $record->tree()->id() === $this->tree->id() && $record->canShow();
    }

    public function person(Individual|null $person): bool
    {
        return $this->record($person);
    }

    public function family(Family|null $family): bool
    {
        // Intentionally omit the whole family if the core protects its details.
        return $this->record($family);
    }

    /** Relationship-only projection. Family::canShow() also hides public parents when a child is private.
     *  Preserve the core record restrictions and visible links, omitting private child blocks first.
     *  This temporary record is never used for events, names or serialization.
     */
    private function familyStructure(Family $family): Family
    {
        $gedcom = preg_replace_callback('/\n1 CHIL @([^@]+)@[^\n]*(?:\n[2-9][^\n]*)*/',
            function (array $match): string {
                $child = Registry::individualFactory()->make($match[1], $this->tree);
                return $this->person($child) ? $match[0] : '';
            }, $family->gedcom()) ?? '';
        return Registry::familyFactory()->new($family->xref(), $gedcom, null, $this->tree);
    }

    /** Core visibility caches use XREFs, not contents. Isolate relationship projections so
     *  they cannot make the original family's private events visible in the ordinary cache.
     *  @template T
     *  @param callable(Family):T $read
     *  @return T
     */
    private function withFamilyStructure(Family $family, callable $read): mixed
    {
        $cache = Registry::cache();
        try {
            Registry::cache(new CacheFactory());
            return $read($this->familyStructure($family));
        } finally {
            Registry::cache($cache);
        }
    }

    public function familyLinks(Family $family): bool
    {
        return $family->tree()->id() === $this->tree->id() && !$family->isPendingDeletion()
            && ($this->family($family)
                || $this->withFamilyStructure($family, static fn (Family $f): bool => $f->canShow()));
    }

    /** @param list<string> $tags
     *  @return list<Fact>
     */
    public function familyLinkFacts(Family $family, array $tags): array
    {
        if (!$this->familyLinks($family)) {
            return [];
        }
        $tags = array_values(array_intersect($tags, ['HUSB', 'WIFE', 'CHIL']));
        if ($tags === []) {
            return [];
        }
        return $this->family($family) ? $this->facts($family, $tags)
            : $this->withFamilyStructure($family, fn (Family $f): array => $this->facts($f, $tags));
    }

    /** Recheck explicit CHIL restrictions before masking core-authorized private children.
     *  @return array<string,true>
     */
    public function anonymousChildLinks(Family $family): array
    {
        if (!$this->familyLinks($family)) {
            return [];
        }
        $links = [];
        preg_match_all('/(?:^|\n)(1 CHIL @([^@]+)@[^\n]*(?:\n[2-9][^\n]*)*)/',
            $family->gedcom(), $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            // No child fact values leave this method. The core decides link-fact access.
            $fact = new Fact($match[1], $family, sha1($match[1]));
            if ($fact->canShow() && !$fact->isPendingDeletion()) {
                $links[$match[2]] = true;
            }
        }
        return $links;
    }

    /** @param list<string> $tags
     *  @return list<Fact>
     */
    public function facts(GedcomRecord $record, array $tags = []): array
    {
        if (!$this->record($record)) {
            return [];
        }
        $facts = [];
        foreach ($record->facts($tags) as $fact) {
            if ($fact->canShow() && !$fact->isPendingDeletion()) {
                $facts[] = $fact;
            }
        }
        return $facts;
    }

    public function name(Individual $person): string
    {
        if ($this->person($person) && $person->canShowName()) {
            foreach ($this->facts($person, ['NAME']) as $fact) {
                return trim(preg_replace('/\s+/u', ' ', str_replace('/', ' ', str_replace('*', '', $fact->value()))) ?? '');
            }
        }
        return MoreI18N::xlate('Private');
    }
}
