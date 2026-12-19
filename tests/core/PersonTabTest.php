<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Fisharebest\Webtrees\Module\ModuleTabInterface;
use Illuminate\Support\Collection;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PersonTabTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
        Registry::cache(new CacheFactory());
        $GLOBALS['cft_module']->setEnabled(true);
        $request = (new ServerRequest('GET', 'http://localhost/index.php'))
            ->withAttribute('base_url', 'http://localhost')->withAttribute('tree', $GLOBALS['cft_tree'])
            ->withAttribute('user', Auth::user())->withAttribute('xref', 'I_MULTI')->withAttribute('client-ip', '127.0.0.1');
        Registry::container()->set(ServerRequestInterface::class, $request);
        Registry::container()->set(UserInterface::class, Auth::user());
        Registry::container()->set(Tree::class, $GLOBALS['cft_tree']);
        $theme = new WebtreesTheme();
        $theme->setName('webtrees');
        Registry::container()->set(ModuleThemeInterface::class, $theme);
        Registry::container()->get(LoadRoutes::class)->process($request, new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        });
        Registry::container()->get(ModuleService::class)->bootModules($theme);
        $map = Registry::routeFactory()->routeMap();
        $route = method_exists($map, 'getRoute') ? $map->getRoute(ChartPage::class) : $map->get(ChartPage::class);
        $request = $request->withAttribute('route', $route);
        Registry::container()->set(ServerRequestInterface::class, $request);
    }



    private function request(string $xref = 'I_MULTI', array $query = []): ServerRequestInterface
    {
        return Registry::container()->get(ServerRequestInterface::class)->withAttribute('xref', $xref)
            ->withAttribute('user', Auth::user())->withQueryParams($query);
    }

    public function testLazyTabShellAndCanonicalChartLink(): void
    {
        $module = $GLOBALS['cft_module'];
        $person = Registry::individualFactory()->make('I_ROOT', $GLOBALS['cft_tree']);
        self::assertInstanceOf(ModuleTabInterface::class, $module);
        self::assertTrue($module->canLoadAjax());
        self::assertTrue($module->hasTabContent($person));
        $collection = class_exists('Fisharebest\\Collection\\Collection')
            ? 'Fisharebest\\Collection\\Collection' : Collection::class;
        $initial = view('individual-page-tabs', ['record' => $person, 'tabs' => new $collection([$module])]);
        self::assertStringNotContainsString('id="cft-config"', $initial);
        self::assertStringNotContainsString('cft.min.js', $initial);
        $response = $module->getTabAction($this->request('I_ROOT', ['xref' => 'I_ROOT']));
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        $html = (string) $response->getBody();
        if (getenv('CFT_TAB_CAPTURE') === '1') {
            file_put_contents(dirname(__DIR__, 2) . '/build/person-tab.html', $html);
        }
        self::assertStringContainsString('Root: family of origin of Rosa Focus', $html);
        self::assertStringContainsString('Open full chart', $html);
        self::assertStringNotContainsString('data-cft-export', $html);
        preg_match('/id="cft-config">([^<]+)<\/script>/', $html, $match);
        $config = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($config['compact']);
        self::assertStringContainsString('context=tab', $config['dataUrl']);
        self::assertStringContainsString('generations=2', $config['dataUrl']);
        self::assertStringContainsString('family=F_ROOT', $config['dataUrl']);
        self::assertStringContainsString('family=F_ROOT', html_entity_decode($html));
    }

    public function testCompactDataReusesRootsWithBoundedGenerationsAndPopupData(): void
    {
        $handler = new ChartData($GLOBALS['cft_module']);
        $response = $handler->handle($this->request('I_ROOT', ['context' => 'tab', 'generations' => '2']));
        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (getenv('CFT_TAB_CAPTURE') === '1') {
            file_put_contents(dirname(__DIR__, 2) . '/build/person-tab-data.json', json_encode($data));
        }
        self::assertSame('F_ROOT', $data['request']['family']);
        self::assertSame(3, $data['renderer']['visible_generations']);
        self::assertFalse($data['renderer']['options']['show_title']);
        self::assertFalse($data['renderer']['options']['show_footer']);
        self::assertArrayHasKey('events', $data['persons']['I_ROOT']);
        self::assertArrayHasKey('F_ROOT', $data['families']);
        $fragment = '#tab-' . rawurlencode($GLOBALS['cft_module']->name());
        self::assertStringEndsWith($fragment, $data['persons']['I_ROOT']['url']);
        self::assertStringEndsWith($fragment, $data['persons']['I_FATHER']['root_url']);
        self::assertSame('cft_family', $data['persons']['I_FATHER']['root_family_parameter']);
        self::assertStringNotContainsString('Private person', json_encode($data['persons']));
        self::assertTrue((new ChartSettings($GLOBALS['cft_module']))->effective()['show_title']);
        self::assertSame(400, $handler->handle($this->request('I_ROOT',
            ['context' => 'tab', 'generations' => ['2']]))->getStatusCode());
        self::assertSame(400, $handler->handle($this->request('I_ROOT',
            ['context' => 'tab', 'generations' => '6']))->getStatusCode());
        $noRoot = $GLOBALS['cft_module']->getTabContent(
            Registry::individualFactory()->make('I_ABT', $GLOBALS['cft_tree']));
        self::assertStringContainsString('"hasRoot":false', $noRoot);
    }

    public function testTabPermissionAlsoProtectsItsJsonEndpoint(): void
    {
        $module = $GLOBALS['cft_module'];
        $tree = $GLOBALS['cft_tree'];
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? Fisharebest\Webtrees\DB::connection()->pdo() : Fisharebest\Webtrees\DB::connection()->getPdo();
        $insert = $pdo->prepare('INSERT INTO wt_module_privacy '
            . '(module_name, gedcom_id, interface, access_level) VALUES (?, ?, ?, ?)');
        try {
            $insert->execute([$module->name(), $tree->id(), ModuleTabInterface::class, 1]);
            $_SESSION = [];
            Registry::cache(new CacheFactory());
            Registry::container()->set(UserInterface::class, Auth::user());
            $person = Registry::individualFactory()->make('I_MULTI', $tree);
            self::assertFalse($module->hasTabContent($person));
            self::assertSame(404, (new ChartData($module))->handle($this->request('I_MULTI',
                ['context' => 'tab', 'generations' => '2']))->getStatusCode());
            // Restricting the tab must not silently disable the separately authorized chart.
            self::assertSame(200, (new ChartData($module))->handle($this->request('I_MULTI',
                ['generations' => '2']))->getStatusCode());
        } finally {
            $pdo->prepare('DELETE FROM wt_module_privacy WHERE module_name=? AND gedcom_id=? AND interface=?')
                ->execute([$module->name(), $tree->id(), ModuleTabInterface::class]);
            Registry::cache(new CacheFactory());
        }
    }

}
