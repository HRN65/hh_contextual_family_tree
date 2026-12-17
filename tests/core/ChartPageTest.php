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
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\GenerationLimits;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ChartPageTest extends TestCase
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

    private function request(string $method = 'GET', array $params = [], string $xref = 'I_MULTI'): ServerRequestInterface
    {
        $request = Registry::container()->get(ServerRequestInterface::class)->withMethod($method)
            ->withAttribute('xref', $xref)->withAttribute('user', Auth::user());
        Registry::container()->set(UserInterface::class, Auth::user());
        $request = $method === 'POST' ? $request->withParsedBody($params) : $request->withQueryParams($params);
        Registry::container()->set(ServerRequestInterface::class, $request);
        return $request;
    }

    public function testChartMenusAndHtmlPage(): void
    {
        $module = $GLOBALS['cft_module'];
        self::assertInstanceOf(ModuleChartInterface::class, $module);
        $individual = Registry::individualFactory()->make('I_MULTI', $GLOBALS['cft_tree']);
        self::assertSame($module->chartUrl($individual), $module->chartMenu($individual)->getLink());
        self::assertSame($module->chartUrl($individual), $module->chartBoxMenu($individual)->getLink());
        $response = (new ChartPage($module))->handle($this->request('GET', ['family' => 'F_MULTI1', 'generations' => '2']));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        $html = (string) $response->getBody();
        self::assertStringContainsString('name="xref"', $html);
        self::assertStringContainsString('name="family"', $html);
        self::assertStringContainsString('name="generations"', $html);
        self::assertStringContainsString('F_MULTI1', $html);
        self::assertStringContainsString('F_MULTI2', $html);
        self::assertStringContainsString('F_MULTI3', $html);
        self::assertStringContainsString('The diagram is not yet available in this module version.', $html);
        self::assertStringNotContainsString('cft-people-map', $html);
        self::assertStringNotContainsString('data-wt-ajax-url', $html);
    }

    public function testAuraRoutesAcceptGetWithInheritedPostOnlyDefaults(): void
    {
        $routes = Registry::routeFactory()->routeMap();
        if (!method_exists($routes, 'route')) {
            self::markTestSkipped('Aura-specific shared route defaults only exist in webtrees 2.2.');
        }
        $router = new Aura\Router\RouterContainer();
        $routes = $router->getMap();
        $routes->allows('POST');
        Registry::container()->set(Aura\Router\RouterContainer::class, $router);
        $GLOBALS['cft_module']->boot();

        foreach (['/tree/cft-test/cft/I_MULTI', '/tree/cft-test/cft-data/I_MULTI', '/cft-runtime'] as $path) {
            $matched = $router->getMatcher()->match(new ServerRequest('GET', 'http://localhost' . $path));
            self::assertNotFalse($matched, $path . ' must accept GET despite inherited POST defaults.');
        }
        $matched = $router->getMatcher()->match(new ServerRequest('POST', 'http://localhost/tree/cft-test/cft/I_MULTI'));
        self::assertNotFalse($matched);
    }

    public function testFormChangesPreserveSelectionInCanonicalUrl(): void
    {
        $handler = new ChartPage($GLOBALS['cft_module']);
        $response = $handler->handle($this->request('POST', ['xref' => 'I_MULTI', 'family' => 'F_MULTI2', 'generations' => '6']));
        self::assertSame(303, $response->getStatusCode());
        self::assertStringContainsString('family=F_MULTI2', $response->getHeaderLine('Location'));
        self::assertStringContainsString('generations=6', $response->getHeaderLine('Location'));
        $response = $handler->handle($this->request('POST', ['xref' => 'I_ROOT', 'family' => 'F_MULTI2', 'generations' => '2']));
        self::assertSame(303, $response->getStatusCode());
        self::assertStringNotContainsString('F_MULTI2', $response->getHeaderLine('Location'));
        self::assertStringContainsString('I_ROOT', $response->getHeaderLine('Location'));
    }

    public function testNoRootHasAnHonestHintAndNoRendererPlaceholder(): void
    {
        $response = (new ChartPage($GLOBALS['cft_module']))->handle($this->request('GET', ['generations' => '2'], 'I_ABT'));
        $html = (string) $response->getBody();
        self::assertStringContainsString('No accessible couple is available', $html);
        self::assertStringNotContainsString('diagram is not available yet', $html);
        self::assertStringContainsString('View individual', $html);
    }

    public function testDefaultRootIsCanonicalAndParentRootIsExplained(): void
    {
        $handler = new ChartPage($GLOBALS['cft_module']);
        $response = $handler->handle($this->request());
        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('family=F_MULTI1', $response->getHeaderLine('Location'));
        self::assertStringContainsString('generations=2', $response->getHeaderLine('Location'));
        $response = $handler->handle($this->request('GET', ['generations' => '2', 'family' => 'F_ROOT'], 'I_ROOT'));
        self::assertStringContainsString('Root: family of origin of Rosa Focus', (string) $response->getBody());
    }

    public function testInvalidGenerationsCannotReachTheView(): void
    {
        $this->expectException(Fisharebest\Webtrees\Http\Exceptions\HttpBadRequestException::class);
        (new ChartPage($GLOBALS['cft_module']))->handle(
            $this->request('GET', ['generations' => (string) (GenerationLimits::MAX + 1)]),
        );
    }

    public function testGenerationSelectorAcceptsAndOffersTheConfiguredMaximum(): void
    {
        $response = (new ChartPage($GLOBALS['cft_module']))->handle($this->request('GET', [
            'family' => 'F_MULTI1', 'generations' => (string) GenerationLimits::MAX,
        ]));
        self::assertSame(200, $response->getStatusCode());
        $document = new DOMDocument();
        @$document->loadHTML((string) $response->getBody());
        $options = (new DOMXPath($document))->query('//select[@id="cft-generations"]/option');
        self::assertNotFalse($options);
        $values = [];
        foreach ($options as $option) {
            $values[] = (int) $option->getAttribute('value');
            if ($option->getAttribute('value') === (string) GenerationLimits::MAX) {
                self::assertTrue($option->hasAttribute('selected'));
            }
        }
        self::assertSame(range(1, GenerationLimits::MAX), $values);
    }

    public function testUnrelatedFamilyCannotReachTheView(): void
    {
        $this->expectException(Fisharebest\Webtrees\Http\Exceptions\HttpNotFoundException::class);
        (new ChartPage($GLOBALS['cft_module']))->handle($this->request('GET', ['family' => 'F_SHARED']));
    }

    public function testSelectedNameRemainsMaskedEvenWhenCoreNamePermissionAllowsIt(): void
    {
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $response = (new ChartPage($GLOBALS['cft_module']))->handle(
            $this->request('GET', ['family' => 'F_LINK', 'generations' => '2'], 'I_NAME'),
        );
        $html = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Private (I_NAME)', $html);
        self::assertStringNotContainsString('Hidden', $html);
    }
}
