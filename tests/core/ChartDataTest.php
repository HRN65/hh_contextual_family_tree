<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleChartInterface;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\ChartDetails;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ChartDataTest extends TestCase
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

    private function request(string $xref = 'I_MULTI', array $params = [], string $method = 'GET'): ResponseInterface
    {
        $request = (new ServerRequest($method, 'http://localhost/index.php'))
            ->withAttribute('tree', $GLOBALS['cft_tree'])->withAttribute('xref', $xref)
            ->withAttribute('base_url', 'http://localhost')->withAttribute('user', Auth::user())
            ->withAttribute('client-ip', '127.0.0.1')
            ->withQueryParams($params);
        Registry::container()->set(ServerRequestInterface::class, $request);
        return (new ChartData($GLOBALS['cft_module']))->handle($request);
    }

    private function data(ResponseInterface $response): array
    {
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testVersionedResponseAndRegisteredRouteDoNotContainComputedGeometry(): void
    {
        self::assertStringContainsString('cft-data', route(ChartData::class,
            ['tree' => $GLOBALS['cft_tree']->name(), 'xref' => 'I_MULTI']));
        $data = $this->data($this->request('I_MULTI', ['family' => 'F_MULTI2', 'generations' => '6']));
        self::assertSame('cft-chart-data/1', $data['schema']);
        self::assertSame('cft-people-map/1', $data['people_map']['schema']);
        self::assertSame(8, $data['people_map']['generations']);
        self::assertSame(7, $data['renderer']['visible_generations']);
        self::assertSame('F_MULTI2', $data['request']['family']);
        self::assertSame('I_SPOUSE2', $data['people_map']['root']['m']);
        self::assertArrayNotHasKey('scene', $data);
        self::assertArrayNotHasKey('couples', $data);
        self::assertSame('1920', $data['families']['F_MULTI1']['events'][0]['date_original']);
        self::assertNotNull($data['persons']['I_MULTI']['edit_url']);
        self::assertTrue($data['persons']['I_MULTI']['interactive']);
    }

    public function testPersonPageIsTheOnlyEditingDestinationAndRespectsEachRole(): void
    {
        foreach (['guest' => false, 'member' => false, 'editor' => true, 'manager' => true, 'admin' => true] as $role => $canEdit) {
            $this->role($role);
            $person = Registry::individualFactory()->make('I_MULTI', $GLOBALS['cft_tree']);
            self::assertNotNull($person);
            self::assertSame($canEdit, $person->canEdit(), $role);
            $data = $this->data($this->request());
            foreach ($data['persons'] as $detail) {
                // No raw-editor route, no protected name slug; edit permission is still core-owned.
                self::assertSame($canEdit ? $detail['url'] : null, $detail['edit_url'], $role);
                parse_str((string) parse_url($detail['url'], PHP_URL_QUERY), $query);
                self::assertSame('/tree/cft-test/individual/' . $detail['xref'], $query['route'], $role);
            }
        }
    }

    public function testMalformedAndSpoofedParametersAndUnsupportedMethodsAreRejected(): void
    {
        foreach ([['generations' => '7'], ['generations' => ['2']], ['family' => ['F_ROOT']],
            ['xref' => 'I_CONF'], ['family' => ''], ['generations' => '2.0']] as $params) {
            $response = $this->request('I_MULTI', $params);
            self::assertSame(400, $response->getStatusCode());
            self::assertArrayHasKey('error', json_decode((string) $response->getBody(), true));
            self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        }
        $response = $this->request('I_MULTI', [], 'DELETE');
        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET', $response->getHeaderLine('Allow'));
    }

    public function testResponseProvidesOnlyNumericServerTimingDiagnostics(): void
    {
        $response = $this->request();
        self::assertSame(200, $response->getStatusCode());
        self::assertMatchesRegularExpression(
            '/^read;dur=\d+\.\d, details;dur=\d+\.\d, json;dur=\d+\.\d, total;dur=\d+\.\d$/D',
            $response->getHeaderLine('Server-Timing'));
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testChildWithoutPartnerFamilyHasNoOwnFamilyRootAction(): void
    {
        $data = $this->data($this->request('I_ROOT'));
        self::assertNull($data['persons']['I_ROOT']['root_url']);
        self::assertTrue($data['persons']['I_ROOT']['interactive']);
    }

    public function testAnonymousChildrenNeverReceiveDetailsOrExposePrivateRecordData(): void
    {
        $tree = $GLOBALS['cft_tree'];
        $original = $tree->getPreference('SHOW_PRIVATE_RELATIONSHIPS');
        try {
            foreach (['0', '1'] as $setting) {
                $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $setting);
                $this->role('guest');
                $data = $this->data($this->request('I_PRIV_PARENT_M', ['family' => 'F_PRIVATE_CHILDREN']));
                $anonymous = array_filter($data['people_map']['people'], static fn (array $p): bool => $p['private'] ?? false);
                self::assertCount($setting === '1' ? 1 : 0, $anonymous);
                foreach (array_keys($anonymous) as $id) {
                    self::assertArrayNotHasKey($id, $data['persons']);
                }
                $json = json_encode($data, JSON_THROW_ON_ERROR);
                foreach (['I_PRIVATE', '1985', '1850'] as $hidden) {
                    self::assertStringNotContainsString($hidden, $json);
                }
            }
        } finally {
            $tree->setPreference('SHOW_PRIVATE_RELATIONSHIPS', $original);
        }
    }

    public function testPrivateAndUnrelatedRequestsHaveTheSameGenericError(): void
    {
        $this->role('guest');
        $responses = [$this->request('I_CONF'), $this->request('I_MISSING'),
            $this->request('I_MULTI', ['family' => 'F_SHARED'])];
        foreach ($responses as $response) {
            self::assertSame(404, $response->getStatusCode());
            self::assertSame((string) $responses[0]->getBody(), (string) $response->getBody());
            self::assertStringNotContainsString('I_CONF', (string) $response->getBody());
        }
        $this->role('admin');
        $this->data($this->request('I_CONF'));
        $GLOBALS['cft_module']->setEnabled(false);
        self::assertSame(404, $this->request()->getStatusCode());
    }

    public function testScopeAccessAndNameOnlyPermissionAreCheckedForDirectRequests(): void
    {
        $pdo = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)
            ? DB::connection()->pdo() : DB::connection()->getPdo();
        $tree = $GLOBALS['cft_tree'];
        $statement = $pdo->prepare('UPDATE wt_gedcom SET private=? WHERE gedcom_id=?');
        try {
            $statement->execute([1, $tree->id()]);
            $this->role('guest');
            self::assertSame(404, $this->request()->getStatusCode());
            $this->role('member');
            $this->data($this->request());
        } finally {
            $statement->execute([0, $tree->id()]);
        }
        $statement = $pdo->prepare('INSERT INTO wt_module_privacy '
            . '(module_name, gedcom_id, interface, access_level) VALUES (?, ?, ?, ?)');
        try {
            $statement->execute([$GLOBALS['cft_module']->name(), $tree->id(), ModuleChartInterface::class, 1]);
            $this->role('guest');
            self::assertSame(404, $this->request()->getStatusCode());
            $this->role('member');
            $this->data($this->request());
        } finally {
            $pdo->prepare('DELETE FROM wt_module_privacy WHERE module_name=? AND gedcom_id=? AND interface=?')
                ->execute([$GLOBALS['cft_module']->name(), $tree->id(), ModuleChartInterface::class]);
        }
        $original = $tree->getPreference('SHOW_LIVING_NAMES');
        try {
            $tree->setPreference('SHOW_LIVING_NAMES', '2');
            $this->role('guest');
            self::assertSame(404, $this->request('I_PRIVATE')->getStatusCode());
        } finally {
            $tree->setPreference('SHOW_LIVING_NAMES', $original);
        }
    }

    public function testMaskedNamesDoNotLeakThroughSlugsOrFamilyDetails(): void
    {
        $this->role('guest');
        $response = $this->request('I_NAME', ['family' => 'F_LINK']);
        $data = $this->data($response);
        self::assertSame('Private', $data['persons']['I_NAME']['name']);
        self::assertFalse($data['persons']['I_NAME']['interactive']);
        self::assertNull($data['persons']['I_NAME']['edit_url']);
        self::assertStringNotContainsString('Hidden', (string) $response->getBody());
        self::assertStringNotContainsString('I_LINK', (string) $response->getBody());
        $data = $this->data($this->request('I_FAM_M'));
        self::assertSame([], $data['families']);
        self::assertSame([], $data['persons']);
    }

    public function testFocusAndNoRootAreRepresentedWithoutFabricatingPeople(): void
    {
        $data = $this->data($this->request('I_ROOT'));
        self::assertSame('I_ROOT', $data['people_map']['selection']['focus']);
        self::assertArrayHasKey('I_ROOT', $data['persons']);
        self::assertNull($data['persons']['I_ROOT']['root_url']);
        $data = $this->data($this->request('I_ABT'));
        self::assertNull($data['request']['family']);
        self::assertSame([], $data['people_map']['people']);
        self::assertSame([], $data['persons']);
        self::assertNotEmpty($data['people_map']['selection']['message']);
    }

    public function testFocusOffersOnlyAnAccessibleOwnFamilyWithoutInferringMarriage(): void
    {
        $tree = $GLOBALS['cft_tree'];
        foreach ([
            "0 @I_FOCUS_CHILD@ INDI\n1 NAME Synthetic /Focus/\n1 SEX M\n1 BIRT\n2 DATE 1830"
                . "\n1 FAMC @F_FOCUS_PARENTS@\n1 FAMS @F_FOCUS_OWN@",
            "0 @I_FOCUS_FATHER@ INDI\n1 NAME Synthetic /Father/\n1 SEX M\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @F_FOCUS_PARENTS@",
            "0 @I_FOCUS_MOTHER@ INDI\n1 NAME Synthetic /Mother/\n1 SEX F\n1 BIRT\n2 DATE 1800"
                . "\n1 FAMS @F_FOCUS_PARENTS@",
            "0 @I_FOCUS_PARTNER@ INDI\n1 NAME Synthetic /Partner/\n1 SEX F\n1 BIRT\n2 DATE 1830"
                . "\n1 FAMS @F_FOCUS_OWN@",
            "0 @F_FOCUS_PARENTS@ FAM\n1 HUSB @I_FOCUS_FATHER@\n1 WIFE @I_FOCUS_MOTHER@"
                . "\n1 CHIL @I_FOCUS_CHILD@",
            "0 @F_FOCUS_OWN@ FAM\n1 HUSB @I_FOCUS_CHILD@\n1 WIFE @I_FOCUS_PARTNER@\n1 RESN confidential",
        ] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $tree, false);
        }
        Registry::cache(new CacheFactory());
        $data = $this->data($this->request('I_FOCUS_CHILD', ['family' => 'F_FOCUS_PARENTS']));
        self::assertSame('I_FOCUS_CHILD', $data['people_map']['selection']['focus']);
        self::assertNotNull($data['persons']['I_FOCUS_CHILD']['root_url']);
        self::assertSame(['F_FOCUS_OWN'], $data['persons']['I_FOCUS_CHILD']['families']);
        self::assertSame('O', $data['people_map']['people']['I_FOCUS_CHILD']['marriages'][0]['status']);
        $own = $this->data($this->request('I_FOCUS_CHILD'));
        self::assertSame('F_FOCUS_OWN', $own['request']['family']);
        self::assertNull($own['people_map']['selection']['focus']);
        $this->role('guest');
        $hidden = $this->data($this->request('I_FOCUS_CHILD', ['family' => 'F_FOCUS_PARENTS']));
        self::assertNull($hidden['persons']['I_FOCUS_CHILD']['root_url']);
        self::assertSame([], $hidden['persons']['I_FOCUS_CHILD']['families']);
    }

    public function testVisibleDetailsRespectPlacePreferencesAndDoNotIncludePrivateFacts(): void
    {
        $importer = $GLOBALS['cft_importer'];
        $tree = $GLOBALS['cft_tree'];
        foreach (["0 @I_DETAILS@ INDI\n1 NAME Visible /Details/\n1 BIRT\n2 DATE 1800\n2 PLAC Village, County, Country"
            . "\n3 MAP\n4 LATI N52.5\n4 LONG E13.4\n1 DEAT Y\n2 DATE 1900\n2 PLAC Hidden death place\n2 RESN confidential\n1 FAMS @F_DETAILS@",
            "0 @I_DETAILS2@ INDI\n1 NAME Visible /Partner/\n1 BIRT\n2 DATE 1800"
                . "\n2 PLAC Village, County, Country\n3 MAP\n4 LATI N48.1\n4 LONG E11.6\n1 FAMS @F_DETAILS@",
            "0 @F_DETAILS@ FAM\n1 HUSB @I_DETAILS@\n1 WIFE @I_DETAILS2@\n1 MARR\n2 DATE 1820\n2 PLAC Hidden wedding place\n2 RESN confidential"] as $record) {
            $importer->importRecord($record, $tree, false);
        }
        $original = $tree->getPreference('SHOW_PEDIGREE_PLACES');
        $suffix = $tree->getPreference('SHOW_PEDIGREE_PLACES_SUFFIX');
        try {
            $tree->setPreference('SHOW_PEDIGREE_PLACES', '1');
            $tree->setPreference('SHOW_PEDIGREE_PLACES_SUFFIX', '0');
            foreach (['guest', 'member', 'admin'] as $role) {
                $this->role($role);
                $response = $this->request('I_DETAILS');
                $data = $this->data($response);
                $events = $data['persons']['I_DETAILS']['events'];
                self::assertSame('Village', $events[0]['place']['label']);
                self::assertSame(52.5, $events[0]['place']['latitude']);
                self::assertSame(13.4, $events[0]['place']['longitude']);
                self::assertSame(48.1, $data['persons']['I_DETAILS2']['events'][0]['place']['latitude']);
                self::assertSame(11.6, $data['persons']['I_DETAILS2']['events'][0]['place']['longitude']);
                self::assertCount($role === 'admin' ? 2 : 1, $events);
                if ($role !== 'admin') {
                    self::assertStringNotContainsString('Hidden', (string) $response->getBody());
                    self::assertEmpty($data['families']['F_DETAILS']['events']);
                }
            }
            $tree->setPreference('SHOW_PEDIGREE_PLACES_SUFFIX', '1');
            $data = $this->data($this->request('I_DETAILS'));
            self::assertSame('Country', $data['persons']['I_DETAILS']['events'][0]['place']['label']);
        } finally {
            $tree->setPreference('SHOW_PEDIGREE_PLACES', $original);
            $tree->setPreference('SHOW_PEDIGREE_PLACES_SUFFIX', $suffix);
        }
    }

    public function testOversizedDetailsFailWithoutReturningAPartialTree(): void
    {
        foreach (["0 @I_BIG@ INDI\n1 NAME " . str_repeat('A', ChartDetails::MAX_TEXT_BYTES + 1)
            . "\n1 BIRT\n2 DATE 1800\n1 FAMS @F_BIG@",
            "0 @I_BIG2@ INDI\n1 NAME Small /Name/\n1 BIRT\n2 DATE 1800\n1 FAMS @F_BIG@",
            "0 @F_BIG@ FAM\n1 HUSB @I_BIG@\n1 WIFE @I_BIG2@"] as $record) {
            $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
        }
        Registry::cache(new CacheFactory());
        $response = $this->request('I_BIG');
        self::assertSame(413, $response->getStatusCode());
        self::assertArrayNotHasKey('people_map', json_decode((string) $response->getBody(), true));
    }
}
