<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleGlobalInterface;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class FamilyPageLinkTest extends TestCase
{
    protected function setUp(): void
    {
        $this->role('admin');
        $GLOBALS['cft_module']->setEnabled(true);
        $request = new ServerRequest('GET', 'http://localhost/index.php');
        $request = $request->withAttribute('base_url', 'http://localhost')->withAttribute('client-ip', '127.0.0.1');
        Registry::container()->set(ServerRequestInterface::class, $request);
        Registry::container()->get(LoadRoutes::class)->process($request, new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        });
        $theme = new WebtreesTheme();
        $theme->setName('webtrees');
        Registry::container()->set(ModuleThemeInterface::class, $theme);
        Registry::container()->get(ModuleService::class)->bootModules($theme);
    }

    private function role(string $role): void
    {
        $_SESSION = $role === 'guest' ? [] : ['wt_user' => $GLOBALS['cft_' . $role]->id()];
        Registry::cache(new CacheFactory());
        Registry::container()->set(UserInterface::class, Auth::user());
    }

    private function request(string $xref = 'F_MULTI2', string $page = 'FamilyPage'): ServerRequestInterface
    {
        $modern = 'Fisharebest\\Webtrees\\Http\\Controllers\\' . $page;
        $name = class_exists($modern) ? $modern : 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\' . $page;
        $map = Registry::routeFactory()->routeMap();
        $route = method_exists($map, 'getRoute') ? $map->getRoute($name) : $map->get($name);
        return (new ServerRequest('GET', 'http://localhost/index.php'))
            ->withAttribute('base_url', 'http://localhost')->withAttribute('route', $route)
            ->withAttribute('xref', $xref)->withAttribute('tree', $GLOBALS['cft_tree'])
            ->withAttribute('user', Auth::user())->withAttribute('client-ip', '127.0.0.1');
    }

    private function markup(ServerRequestInterface|null $request = null): string
    {
        Registry::container()->set(ServerRequestInterface::class, $request ?? $this->request());
        return $GLOBALS['cft_module']->bodyContent();
    }

    public function testGlobalEntryKeepsExactFamilyForPersonWithSeveralMarriages(): void
    {
        self::assertInstanceOf(ModuleGlobalInterface::class, $GLOBALS['cft_module']);
        self::assertSame('', $GLOBALS['cft_module']->headContent());
        $html = $this->markup($this->request()->withQueryParams(['xref' => 'F_MULTI1', 'family' => 'F_MULTI3']));
        self::assertStringContainsString('cft-family-entry-template', $html);
        self::assertStringContainsString('data-cft-family-link', $html);
        preg_match('/href="([^"]+)"/', $html, $matches);
        $url = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        self::assertSame('F_MULTI2', $params['family']);
        self::assertSame('2', $params['generations']);
        self::assertStringContainsString('/cft/I_MULTI', $params['route']);
        $request = $this->request()->withAttribute('xref', 'I_MULTI')->withQueryParams([
            'family' => $params['family'], 'generations' => $params['generations'],
        ]);
        Registry::container()->set(ServerRequestInterface::class, $request);
        $response = (new ChartData($GLOBALS['cft_module']))->handle($request);
        self::assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('F_MULTI2', $payload['request']['family']);
        self::assertSame('I_SPOUSE2', $payload['people_map']['root']['m']);
    }

    public function testOtherRoutesAndMalformedOrMissingContextsProduceNoEnhancement(): void
    {
        foreach ([$this->request('I_MULTI', 'IndividualPage'), $this->request()->withoutAttribute('route'),
            $this->request()->withMethod('POST'), $this->request()->withoutAttribute('tree'),
            $this->request()->withAttribute('xref', ['F_MULTI2']), $this->request('F_MISSING'),
            $this->request('I_MULTI'), $this->request('bad/xref')] as $request) {
            self::assertSame('', $this->markup($request));
        }
        $broken = new class { public string $handler; };
        self::assertSame('', $this->markup($this->request()->withAttribute('route', $broken)));
    }

    public function testCoreUrlGenerationSupportsSubdirectoryAndRewrittenUrls(): void
    {
        $request = $this->request()->withAttribute('base_url', 'http://localhost/subdir')
            ->withAttribute('rewrite_urls', true);
        Registry::container()->set(ServerRequestInterface::class, $request);
        Registry::container()->get(LoadRoutes::class)->process($request, new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        });
        $GLOBALS['cft_module']->boot();
        $html = $this->markup($request);
        preg_match('/href="([^"]+)"/', $html, $matches);
        $url = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        self::assertStringStartsWith('http://localhost/subdir/', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        self::assertSame('F_MULTI2', $params['family']);
        self::assertSame('2', $params['generations']);
        if (method_exists(Registry::routeFactory()->routeMap(), 'getRoute')) {
            self::assertSame('/subdir/tree/cft-test/cft/I_MULTI', parse_url($url, PHP_URL_PATH));
        }
    }

    public function testPrivateFamiliesLinksAndPeopleDoNotCreateButtonsForGuests(): void
    {
        self::assertNotSame('', $this->markup($this->request('F_FAM_PRIVATE')));
        $this->role('guest');
        foreach (['F_FAM_PRIVATE', 'F_PRIVATE', 'F_REL', 'F_FATHER_ONLY', 'F_MOTHER_ONLY'] as $family) {
            self::assertSame('', $this->markup($this->request($family)), $family);
        }
        // A visible record with a protected name must not leak its name into link text or a slug.
        $html = $this->markup($this->request('F_LINK'));
        self::assertNotSame('', $html);
        self::assertStringNotContainsString('Hidden', $html);
        self::assertStringNotContainsString('Safe', $html);
    }

    public function testReciprocalLinkMayUseTheOtherPartnerButNotHiddenLinks(): void
    {
        foreach (['ONE' => false, 'BOTH' => true] as $suffix => $hideBoth) {
            $family = 'F_ENTRY_' . $suffix;
            foreach (["0 @I_ENTRY_H_$suffix@ INDI\n1 NAME Visible /Father/\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @$family@\n2 RESN confidential",
                "0 @I_ENTRY_W_$suffix@ INDI\n1 NAME Visible /Mother/\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @$family@" . ($hideBoth ? "\n2 RESN confidential" : ''),
                "0 @$family@ FAM\n1 HUSB @I_ENTRY_H_$suffix@\n1 WIFE @I_ENTRY_W_$suffix@"] as $record) {
                $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
            }
        }
        $this->role('guest');
        $html = $this->markup($this->request('F_ENTRY_ONE'));
        self::assertStringContainsString('I_ENTRY_W_ONE', $html);
        self::assertStringNotContainsString('I_ENTRY_H_ONE', $html);
        self::assertSame('', $this->markup($this->request('F_ENTRY_BOTH')));
    }

    public function testModuleComponentAndPrivateTreeAccessAreRequired(): void
    {
        $GLOBALS['cft_module']->setEnabled(false);
        self::assertSame('', $this->markup());
        $GLOBALS['cft_module']->setEnabled(true);
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? DB::connection()->pdo() : DB::connection()->getPdo();
        $statement = $pdo->prepare('INSERT INTO wt_module_privacy '
            . '(module_name, gedcom_id, interface, access_level) VALUES (?, ?, ?, ?)');
        try {
            $statement->execute([$GLOBALS['cft_module']->name(), $GLOBALS['cft_tree']->id(),
                ModuleChartInterface::class, 1]);
            $this->role('guest');
            self::assertSame('', $this->markup());
            $this->role('member');
            self::assertNotSame('', $this->markup());
        } finally {
            $pdo->prepare('DELETE FROM wt_module_privacy WHERE module_name=? AND gedcom_id=? AND interface=?')
                ->execute([$GLOBALS['cft_module']->name(), $GLOBALS['cft_tree']->id(), ModuleChartInterface::class]);
        }
        $privacy = $pdo->prepare('UPDATE wt_gedcom SET private=? WHERE gedcom_id=?');
        try {
            $privacy->execute([1, $GLOBALS['cft_tree']->id()]);
            $this->role('guest');
            self::assertSame('', $this->markup());
            $this->role('member');
            self::assertNotSame('', $this->markup());
        } finally {
            $privacy->execute([0, $GLOBALS['cft_tree']->id()]);
        }
    }
}
