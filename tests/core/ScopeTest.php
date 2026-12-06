<?php

declare(strict_types=1);

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\PeopleMapRequest;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class ScopeTest extends TestCase
{
    private function policy(string $role): VisibilityPolicy
    {
        $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
        Registry::cache(new CacheFactory());
        $GLOBALS['cft_module']->setEnabled(true);
        return new VisibilityPolicy($GLOBALS['cft_tree'], $GLOBALS['cft_module']);
    }

    private function pdo(): PDO
    {
        return class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? DB::connection()->pdo() : DB::connection()->getPdo();
    }

    private function request(string $role): Psr\Http\Message\ResponseInterface
    {
        return (new PeopleMapRequest(new TreeReader($this->policy($role))))->handle(
            (new ServerRequest('GET', '/test-reader'))->withQueryParams(['xref' => 'I_MULTI']),
        );
    }

    public function testTreeAccessIsCheckedOnEveryDirectRequest(): void
    {
        $statement = $this->pdo()->prepare('UPDATE wt_gedcom SET private=? WHERE gedcom_id=?');
        try {
            $statement->execute([1, $GLOBALS['cft_tree']->id()]);
            self::assertSame(404, $this->request('guest')->getStatusCode());
            self::assertSame(200, $this->request('member')->getStatusCode());
            self::assertSame(200, $this->request('admin')->getStatusCode());
        } finally {
            $statement->execute([0, $GLOBALS['cft_tree']->id()]);
        }
    }

    public function testComponentAccessIsIndependentOfRecordAccess(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $name = $GLOBALS['cft_module']->name();
        $interface = ModuleChartInterface::class;
        $statement = $this->pdo()->prepare('INSERT INTO wt_module_privacy '
            . '(module_name, gedcom_id, interface, access_level) VALUES (?, ?, ?, ?)');
        try {
            $statement->execute([$name, $tree->id(), $interface, 1]);
            self::assertSame(404, $this->request('guest')->getStatusCode());
            self::assertSame(200, $this->request('member')->getStatusCode());
            self::assertSame(200, $this->request('admin')->getStatusCode());
        } finally {
            $statement = $this->pdo()->prepare('DELETE FROM wt_module_privacy '
                . 'WHERE module_name=? AND gedcom_id=? AND interface=?');
            $statement->execute([$name, $tree->id(), $interface]);
        }
    }

    public function testFamilyAndIndividualLinkRestrictionsAreNotBypassed(): void
    {
        foreach (['guest', 'member', 'admin'] as $role) {
            $policy = $this->policy($role);
            $reader = new FamilyReader($policy);
            $family = Registry::familyFactory()->make('F_FAM_PRIVATE', $policy->tree);
            self::assertSame($role === 'admin', $policy->family($family));
            $family = Registry::familyFactory()->make('F_REL', $policy->tree);
            self::assertTrue($policy->family($family));
            self::assertSame($role === 'admin', $reader->partners($family)[0] !== null);
            self::assertCount($role === 'admin' ? 1 : 0, $reader->children($family));
            $json = json_encode((new TreeReader($policy))->read('I_FAM_M', null, 1, 2026), JSON_THROW_ON_ERROR);
            if ($role !== 'admin') {
                self::assertStringNotContainsString('F_FAM_PRIVATE', $json);
                self::assertStringNotContainsString('I_FAM_F', $json);
            }
        }
    }

    public function testAncestryCyclesRemainBounded(): void
    {
        $result = (new TreeReader($this->policy('admin')))->read('I_CYCLE', null, 6, 2026);
        self::assertSame(['I_CYCLE', 'I_CYCLE_M'], array_keys($result->people));
    }

    public function testNameOnlyPermissionDoesNotExposePrivateRecords(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $original = $tree->getPreference('SHOW_LIVING_NAMES');
        try {
            $tree->setPreference('SHOW_LIVING_NAMES', '2');
            $policy = $this->policy('guest');
            $person = Registry::individualFactory()->make('I_PRIVATE', $tree);
            self::assertTrue($person->canShowName());
            self::assertFalse($policy->person($person));
            $request = new PeopleMapRequest(new TreeReader($policy));
            self::assertSame(404, $request->handle((new ServerRequest('GET', '/test-reader'))
                ->withQueryParams(['xref' => 'I_PRIVATE']))->getStatusCode());
        } finally {
            $tree->setPreference('SHOW_LIVING_NAMES', $original);
        }
    }

    public function testAReusedHandlerDoesNotCacheAUsersPrivateSnapshot(): void
    {
        $handler = new PeopleMapRequest(new TreeReader($this->policy('guest')));
        $request = (new ServerRequest('GET', '/test-reader'))->withQueryParams(['xref' => 'I_CONF']);
        self::assertSame(404, $handler->handle($request)->getStatusCode());
        $this->policy('admin');
        self::assertSame(200, $handler->handle($request)->getStatusCode());
        $this->policy('member');
        self::assertSame(404, $handler->handle($request)->getStatusCode());
    }

    public function testPersonReaderAlsoRefusesProtectedRecordsWhenCalledDirectly(): void
    {
        $policy = $this->policy('guest');
        $person = Registry::individualFactory()->make('I_CONF', $policy->tree);
        $this->expectException(Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException::class);
        (new Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader($policy, new FamilyReader($policy)))
            ->read($person);
    }
}
