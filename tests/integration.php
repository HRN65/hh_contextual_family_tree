<?php

declare(strict_types=1);

// Run only against a disposable core checkout with installed production dependencies.
// No configuration or existing database is opened. Default: an in-memory SQLite DB.
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\GedcomImportService;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Services\TreeService;
use Fisharebest\Webtrees\Webtrees;
use Nyholm\Psr7\ServerRequest;

$core = realpath($argv[1] ?? '') ?: throw new InvalidArgumentException('Supply a disposable webtrees root.');
$install = in_array('--install', $argv, true);
if (file_exists($core . '/data/config.ini.php') || !is_file($core . '/.cft-test-install')) {
    throw new RuntimeException('Refusing to use a configured or unmarked installation. See docs/testing.md.');
}
$loader = require $core . '/vendor/autoload.php';
// Also permits isolated local copies sharing read-only vendor packages.
$loader->setPsr4('Fisharebest\\Webtrees\\', $core . '/app');
Webtrees::new()->bootstrap();
Registry::container()->set(
    Psr\Http\Message\ServerRequestInterface::class,
    (new ServerRequest('GET', 'http://localhost/'))->withAttribute('client-ip', '127.0.0.1'),
);
if ($install) {
    $database = $core . '/data/cft-phase0.sqlite';
    if (file_exists($database)) {
        throw new RuntimeException('Refusing to overwrite an existing test database. Use a fresh checkout.');
    }
    touch($database);
}
DB::connect('sqlite', '', '', $install ? 'cft-phase0' : ':memory:', '', '', 'wt_', '', '', '', false);
$modern = class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class);
if ($modern) {
    I18N::init('en-US');
} else {
    I18N::init('en-US', true);
}

if (class_exists(Fisharebest\Webtrees\Schema\WebtreesSchema::class)) {
    $schema = new Fisharebest\Webtrees\Schema\WebtreesSchema();
    $schema->updateSchema();
    $schema->seedDatabase();
} else {
    $schema = new Fisharebest\Webtrees\Services\MigrationService();
    $schema->updateSchema('Fisharebest\\Webtrees\\Schema', 'WT_SCHEMA_VERSION', Webtrees::SCHEMA_VERSION);
    $schema->seedDatabase();
}
(new Gedcom())->registerTags(Registry::elementFactory(), true);
$tree = Registry::container()->get(TreeService::class)->create('cft-test', 'Synthetic CFT fixture');
// TreeService creates HEAD and a placeholder person. Replace both, as a file import does.
foreach (['individuals', 'other', 'name', 'dates', 'link'] as $table) {
    if ($modern) {
        DB::query(table: $table)->delete();
    } else {
        DB::table($table)->delete();
    }
}
$fixture = (string) file_get_contents(__DIR__ . '/fixtures/cft-test.ged');
$records = preg_split('/\n(?=0 )/', trim($fixture));
$importer = new GedcomImportService();
foreach ($records as $record) {
    $importer->importRecord($record, $tree, false);
}
$counts = [];
foreach (['individuals', 'families', 'link', 'dates', 'name'] as $table) {
    $counts[$table] = $modern ? DB::query(table: $table)->count() : DB::table($table)->count();
}
preg_match_all('/^0 @[^@]+@ INDI$/m', $fixture, $individuals);
preg_match_all('/^0 @[^@]+@ FAM$/m', $fixture, $families);
if ($counts['individuals'] !== count($individuals[0]) || $counts['families'] !== count($families[0])
    || min($counts['link'], $counts['dates'], $counts['name']) === 0) {
    throw new RuntimeException('Incomplete import or missing indexes: ' . json_encode($counts));
}
// Assert that the core retained edge cases instead of silently discarding them.
foreach (['I_ADOPTED' => '2 PEDI adopted', 'I_FOSTER' => '2 PEDI foster',
    'I_JULIAN' => '@#DJULIAN@', 'I_CONF' => '1 RESN confidential',
    'I_EVENT' => '2 RESN privacy'] as $xref => $expected) {
    $record = Registry::individualFactory()->make($xref, $tree);
    if ($record === null || !str_contains($record->gedcom(), $expected)) {
        throw new RuntimeException('Import lost fixture case ' . $xref);
    }
}
$modules = Registry::container()->get(ModuleService::class)->findByInterface(ModuleCustomInterface::class);
$module = $modules->first(static fn ($module): bool => $module->name() === '_hh_contextual_family_tree_');
if ($module === null || $module->title() !== 'Contextual family tree'
    || ($module->customTranslations('de')['Contextual family tree'] ?? '') !== 'Kontext-Familienbaum') {
    throw new RuntimeException('ModuleService did not discover the installed module.');
}
if ($install) {
    $baseUrl = getenv('CFT_TEST_BASE_URL') ?: 'http://127.0.0.1:18800';
    if (parse_url($baseUrl, PHP_URL_HOST) !== '127.0.0.1') {
        throw new RuntimeException('Test administrator must only be used on 127.0.0.1.');
    }
    $user = Registry::container()->get(Fisharebest\Webtrees\Services\UserService::class)
        ->create('cft-admin', 'Synthetic test administrator', 'cft@example.invalid', 'Cft-Phase0-Local-Only!');
    foreach (['canadmin', 'verified', 'verified_by_admin'] as $preference) {
        $user->setPreference($preference, '1');
    }
    // Test credentials are public, synthetic and usable only in a loopback test server.
    file_put_contents($core . '/data/config.ini.php', "; <?php return; ?>\n"
        . "dbtype=sqlite\ndbhost=\ndbport=\ndbuser=\ndbpass=\ndbname=cft-phase0\ntblpfx=wt_\nrewrite_urls=0\n"
        . 'base_url="' . $baseUrl . "\"\n");
}
echo 'Core ' . Webtrees::VERSION . ': import and ModuleService discovery passed. '
    . json_encode($counts, JSON_THROW_ON_ERROR) . "\n";
