<?php

declare(strict_types=1);

// Optional benchmark against a fresh marked core, never an existing configured installation.
// CFT_CORE=/path/to/core php tests/benchmark/chart-data.php

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Http\Middleware\LoadRoutes;
use Fisharebest\Webtrees\Module\ModuleThemeInterface;
use Fisharebest\Webtrees\Module\WebtreesTheme;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Webtrees;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartData;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

ob_start();
require dirname(__DIR__) . '/core/bootstrap.php';
ob_end_clean();
$_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
Registry::container()->set(UserInterface::class, Auth::user());
$GLOBALS['cft_module']->setEnabled(true);
$request = (new ServerRequest('GET', 'http://localhost/index.php'))
    ->withAttribute('base_url', 'http://localhost')->withAttribute('client-ip', '127.0.0.1')
    ->withAttribute('tree', $GLOBALS['cft_tree'])->withAttribute('xref', 'D1')
    ->withQueryParams(['generations' => '6']);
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

// Eight internal levels: 255 pairs, 510 fictional persons. No pedigree collapse.
for ($pair = 1; $pair <= 255; ++$pair) {
    $year = 1990 - 25 * (int) floor(log($pair, 2));
    foreach ([0 => 'M', 1 => 'F'] as $side => $sex) {
        $id = 2 * $pair - 1 + $side;
        $parent = 2 * $pair + $side;
        $gedcom = "0 @D$id@ INDI\n1 NAME Synthetic$id /Benchmark/\n1 SEX $sex\n1 BIRT\n2 DATE $year"
            . "\n2 PLAC Testville, Testcounty, Testland\n1 FAMS @DF$pair@";
        if ($parent <= 255) {
            $gedcom .= "\n1 FAMC @DF$parent@";
        }
        $GLOBALS['cft_importer']->importRecord($gedcom, $GLOBALS['cft_tree'], false);
    }
    $h = 2 * $pair - 1;
    $m = $h + 1;
    $gedcom = "0 @DF$pair@ FAM\n1 HUSB @D$h@\n1 WIFE @D$m@\n1 MARR\n2 DATE " . ($year + 20);
    if ($pair > 1) {
        $child = $pair - 1;
        $gedcom .= "\n1 CHIL @D$child@";
    }
    $GLOBALS['cft_importer']->importRecord($gedcom, $GLOBALS['cft_tree'], false);
}

$connection = DB::connection();
$modern = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class);
if ($modern) {
    $counter = new class implements Fisharebest\Database\StatementLoggerInterface {
        public int $count = 0;
        public function log(string $sql, array $bindings, float $duration,
            Fisharebest\Database\Exceptions\QueryException|null $error): void
        {
            ++$this->count;
        }
    };
    $connection->setStatementLogger($counter);
} else {
    $connection->enableQueryLog();
}
$samples = [];
for ($sample = 0; $sample < 3; ++$sample) {
    Registry::cache(new CacheFactory());
    if ($modern) {
        $counter->count = 0;
    } else {
        $connection->flushQueryLog();
    }
    $start = hrtime(true);
    $response = (new ChartData($GLOBALS['cft_module']))->handle($request);
    $elapsed = (hrtime(true) - $start) / 1e6;
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException((string) $response->getBody());
    }
    $json = (string) $response->getBody();
    $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    $samples[] = ['sample' => $sample, 'elapsed_ms' => $elapsed, 'bytes' => strlen($json),
        'people' => count($data['people_map']['people']), 'families' => count($data['families']),
        'queries' => $modern ? $counter->count : count($connection->getQueryLog()),
        'php_peak_bytes' => memory_get_peak_usage(true)];
}
echo json_encode(['core' => Webtrees::VERSION, 'php' => PHP_VERSION, 'role' => 'administrator',
    'database' => 'SQLite in memory', 'generations' => 6, 'samples' => $samples,
    'scope' => 'handler only; core bootstrap and synthetic fixture import excluded; cleared record cache per sample'],
    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
