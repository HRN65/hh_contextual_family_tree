<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\FlashMessages;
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
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Settings\ChartSettings;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\FamilyPageLink;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ChartSettingsTest extends TestCase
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


    protected function tearDown(): void
    {
        $module = $GLOBALS['cft_module'];
        $module->setPreference('chart_options', '{}');
        $module->setPreference('show_family_page_button', '1');
        (new ChartSettings($module))->saveColors([]);
        (new ChartSettings($module))->saveHiddenConfederations(implode(',', ChartSettings::HIDDEN_CONFEDERATIONS));
        foreach (['admin', 'member'] as $role) {
            $GLOBALS['cft_' . $role]->setPreference(ChartSettings::USER_KEY, '');
        }
    }

    public function testBoundsRolesAndPersonalReset(): void
    {
        $settings = new ChartSettings($GLOBALS['cft_module']);
        $settings->saveDefaults(['max_age' => 999, 'generations' => 4]);
        self::assertSame(130, $settings->defaults()['max_age']);
        $settings->saveUser(['max_age' => 10, 'font_factor' => 9, 'font_family' => 'fake', 'privacy' => 0]);
        self::assertSame(65, $settings->effective()['max_age']);
        self::assertSame(2.0, $settings->effective()['font_factor']);
        self::assertArrayNotHasKey('font_family', $settings->effective());
        self::assertArrayNotHasKey('privacy', $settings->effective());
        $settings->saveUser(['annotation' => 'Private text', 'annotation_width' => 40]);
        self::assertArrayNotHasKey('annotation', $settings->effective());
        self::assertStringNotContainsString('Private text', Auth::user()->getPreference(ChartSettings::USER_KEY));
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        self::assertSame(130, $settings->effective()['max_age']);
        self::assertSame(4, $settings->generations());
        $_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
        Registry::cache(new CacheFactory());
        $settings->resetUser();
        self::assertSame($settings->defaults(), $settings->effective());
    }

    public function testAnnotationDialogIsAvailableToGuestsWithoutProfileFields(): void
    {
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        $request = Registry::container()->get(ServerRequestInterface::class)
            ->withQueryParams(['family' => 'F_MULTI1', 'generations' => '2']);
        $response = (new ChartPage($GLOBALS['cft_module']))->handle($request);
        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();
        self::assertStringContainsString('data-cft-annotation-controls', $html);
        self::assertStringNotContainsString('data-cft-settings-form', $html);
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        self::assertSame(0, $xpath->query('//*[@data-cft-annotation-key]/@name')->length);
        self::assertSame(0, $xpath->query('//form//*[@data-cft-annotation-key]')->length);
    }

    public function testGenerationPreferencesUseTheConfiguredMaximum(): void
    {
        $settings = new ChartSettings($GLOBALS['cft_module']);
        $settings->saveDefaults(['generations' => GenerationLimits::MAX + 1]);
        self::assertSame(GenerationLimits::MAX, $settings->generations());
        $settings->saveUser(['generations' => GenerationLimits::MAX + 1]);
        self::assertSame(GenerationLimits::MAX, $settings->generations());
    }

    public function testStableRendererOptionsPreserveSavedNameLength(): void
    {
        $module = $GLOBALS['cft_module'];
        $module->setPreference('chart_options', '{}');
        $settings = new ChartSettings($module);
        self::assertSame(25, $settings->defaults()['name_length']);
        $module->setPreference('chart_options', '{"name_length":7}');
        self::assertSame(7, $settings->defaults()['name_length']);
        $settings->saveUser(['name_length' => 12, 'box_width_factor' => 4,
            'long_return_offset_x' => -5, 'long_return_offset_y' => 5]);
        self::assertSame(12, $settings->effective()['name_length']);
        self::assertSame(3.0, $settings->effective()['box_width_factor']);
        self::assertSame(-1.0, $settings->effective()['long_return_offset_x']);
        self::assertSame(1.0, $settings->effective()['long_return_offset_y']);
        $settings->resetUser();
        self::assertSame(7, $settings->effective()['name_length']);
    }

    public function testAdminPageAndFamilyButtonSwitch(): void
    {
        $module = $GLOBALS['cft_module'];
        $request = Registry::container()->get(ServerRequestInterface::class);
        self::assertSame(200, $module->getAdminAction($request)->getStatusCode());
        $html = (string) $module->getAdminAction($request)->getBody();
        self::assertStringContainsString('id="cft-runtime-check"', $html);
        self::assertMatchesRegularExpression('/<script type="application\/json" id="cft-runtime-check-config">(.*?)<\/script>/s', $html);
        preg_match('/id="cft-runtime-check-config">(.*?)<\/script>/s', $html, $match);
        $check = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['base', 'messages'], array_keys($check));
        self::assertStringContainsString('cft-runtime', $check['base']);
        self::assertSame(303, $module->postAdminAction($request->withParsedBody([
            'show_family_page_button' => '0', 'options' => ['show_dates' => '0'],
            'colors' => ['other_color' => '#123456'],
        ]))->getStatusCode());
        $messages = FlashMessages::getMessages();
        self::assertCount(1, $messages);
        self::assertSame('success', $messages[0]->status);
        self::assertStringContainsString($module->title(), $messages[0]->text);
        self::assertSame([], FlashMessages::getMessages());
        self::assertFalse($module->showFamilyPageButton());
        self::assertFalse((new ChartSettings($module))->effective()['show_dates']);
        self::assertSame('#123456', (new ChartSettings($module))->colors()['other_color']);
        $familyRequest = $request->withAttribute('xref', 'F_MULTI1')->withAttribute('route',
            (object) ['handler' => 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\FamilyPage']);
        Registry::container()->set(ServerRequestInterface::class, $familyRequest);
        self::assertSame('', (new FamilyPageLink($module))->render());
        $module->setPreference('show_family_page_button', '1');
        self::assertStringContainsString('family-page.js', (new FamilyPageLink($module))->render());
        $module->postAdminAction($request->withParsedBody(['settings_action' => 'reset']));
        $messages = FlashMessages::getMessages();
        self::assertCount(1, $messages);
        self::assertSame('success', $messages[0]->status);
        self::assertSame(95, (new ChartSettings($module))->defaults()['max_age']);
        self::assertSame(ChartSettings::colorDefaults(), (new ChartSettings($module))->colors());
        $_SESSION = [];
        Registry::cache(new CacheFactory());
        self::assertSame(403, $module->postAdminAction($request)->getStatusCode());
        self::assertSame(403, $module->getAdminAction($request)->getStatusCode());
        self::assertSame([], FlashMessages::getMessages());
    }

    public function testHiddenConfederationsAreAnAdministratorSetting(): void
    {
        $module = $GLOBALS['cft_module'];
        $settings = new ChartSettings($module);
        $request = Registry::container()->get(ServerRequestInterface::class);
        self::assertSame(ChartSettings::HIDDEN_CONFEDERATIONS, $settings->hiddenConfederations());
        self::assertStringContainsString('value="object_320423, object_1285561, object_1176980"',
            (string) $module->getAdminAction($request)->getBody());
        $module->postAdminAction($request->withParsedBody(['gov_hidden_confederations' =>
            " object_218127;https://gov.genealogy.net/item/show/object_306245\nhttp://gov.genealogy.net/object_320423"
            . ' object_218127, <script> https://example.org/object_1 ']));
        self::assertSame(['object_218127', 'object_306245', 'object_320423'], $settings->hiddenConfederations());
        // Other forms do not change the list; an empty field shows all confederations.
        $module->postAdminAction($request->withParsedBody(['options' => []]));
        self::assertCount(3, $settings->hiddenConfederations());
        $module->postAdminAction($request->withParsedBody(['gov_hidden_confederations' => '']));
        self::assertSame([], $settings->hiddenConfederations());
        self::assertArrayNotHasKey('gov_hidden_confederations', $settings->effective());
        $module->postAdminAction($request->withParsedBody(['settings_action' => 'reset']));
        self::assertSame(ChartSettings::HIDDEN_CONFEDERATIONS, $settings->hiddenConfederations());
        FlashMessages::getMessages();
    }

    public function testUsersChooseTheTimeAxisOnlyWhenTheAdministratorAllowsIt(): void
    {
        $module = $GLOBALS['cft_module'];
        $settings = new ChartSettings($module);
        $request = Registry::container()->get(ServerRequestInterface::class);
        $page = static fn (): string => (string) (new ChartPage($module))->handle($request->withMethod('GET')
            ->withQueryParams(['family' => 'F_MULTI1', 'generations' => '2']))->getBody();
        $offered = 'name="options[show_time_axis]"';
        self::assertFalse($settings->timeAxisAllowed());
        self::assertStringNotContainsString($offered, $page());
        $settings->saveUser(['show_time_axis' => '1']);
        self::assertFalse($settings->effective()['show_time_axis']);

        $module->postAdminAction($request->withParsedBody(['time_axis' => '1']));
        self::assertTrue($settings->timeAxisAllowed());
        self::assertMatchesRegularExpression('/name="time_axis" value="1"[^>]*checked/',
            (string) $module->getAdminAction($request)->getBody());
        self::assertStringContainsString($offered, $page());
        self::assertFalse($settings->effective()['show_time_axis']);
        $settings->saveUser(['show_time_axis' => '1']);
        self::assertTrue($settings->effective()['show_time_axis']);

        // Withdrawing the permission hides the choice but does not forget it.
        $module->postAdminAction($request->withParsedBody(['settings_action' => 'reset', 'time_axis' => '1']));
        self::assertFalse($settings->timeAxisAllowed());
        self::assertFalse($settings->effective()['show_time_axis']);
        self::assertStringNotContainsString($offered, $page());
        $settings->saveUser(['max_age' => 100]);
        $module->postAdminAction($request->withParsedBody(['time_axis' => '1']));
        self::assertTrue($settings->effective()['show_time_axis']);
        $settings->saveUser(['show_time_axis' => '0']);
        self::assertFalse($settings->effective()['show_time_axis']);
        $module->postAdminAction($request->withParsedBody(['settings_action' => 'reset']));
        FlashMessages::getMessages();
    }

    public function testDialogSaveAndEndpointOptions(): void
    {
        $module = $GLOBALS['cft_module'];
        $request = Registry::container()->get(ServerRequestInterface::class);
        $page = new ChartPage($module);
        $response = $page->handle($request->withMethod('POST')->withParsedBody([
            'xref' => 'I_MULTI', 'family' => 'F_MULTI1', 'generations' => '2', 'settings_action' => 'apply',
            'options' => ['max_age' => 120, 'generations' => 3, 'show_dates' => '0'],
        ]));
        self::assertSame(303, $response->getStatusCode());
        self::assertStringContainsString('generations=3', $response->getHeaderLine('Location'));
        $query = $request->withMethod('GET')->withQueryParams(['family' => 'F_MULTI1', 'generations' => '3']);
        $html = (string) $page->handle($query)->getBody();
        self::assertStringContainsString('id="cft-settings"', $html);
        self::assertStringContainsString('data-cft-settings-form', $html);
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        self::assertSame(1, $xpath->query('//*[@id="cft-settings"]//*[contains(concat(" ",normalize-space(@class)," ")," modal-body ")]')->length);
        self::assertSame(0, $xpath->query('//form//*[@data-cft-annotation-key]')->length);
        self::assertSame('cft-user-settings-form', $xpath->query('//*[@data-cft-settings-reset]/@form')->item(0)->nodeValue);
        $data = json_decode((string) (new ChartData($module))->handle($query)->getBody(), true);
        self::assertSame(120, $data['renderer']['options']['max_age']);
        self::assertFalse($data['renderer']['options']['show_dates']);
        self::assertFalse($data['renderer']['options']['show_time_axis']);
        self::assertArrayHasKey('other_color', $data['renderer']['palette']);
        $page->handle($request->withMethod('POST')->withParsedBody([
            'xref' => 'I_MULTI', 'family' => 'F_MULTI1', 'generations' => '3', 'settings_action' => 'reset',
        ]));
        self::assertSame(95, (new ChartSettings($module))->effective()['max_age']);
    }
}
