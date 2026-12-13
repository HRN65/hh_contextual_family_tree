<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException;
use Fisharebest\Webtrees\Http\Exceptions\HttpException;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization\MoreI18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleInterface;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\TreeService;
use Fisharebest\Webtrees\Tree;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Request-scoped; never pass AccessLevel::Hidden or trust chart-private relationships. */
final readonly class VisibilityPolicy
{
    public function __construct(public Tree $tree, private ModuleInterface $module)
    {
    }

    public function assertScope(): void
    {
        $accessible = Registry::container()->get(TreeService::class)->all()
            ->first(fn (Tree $tree): bool => $tree->id() === $this->tree->id());
        if ($accessible === null || !$this->module->isEnabled()) {
            $this->deny();
        }
        try {
            Auth::checkComponentAccess($this->module, ModuleChartInterface::class, $this->tree, Auth::user());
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
                return trim(preg_replace('/\s+/u', ' ', str_replace('/', ' ', $fact->value())) ?? '');
            }
        }
        return MoreI18N::xlate('Private');
    }
}
