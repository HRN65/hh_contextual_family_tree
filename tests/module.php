<?php

declare(strict_types=1);

// php tests/module.php /path/to/webtrees-with-vendor
$core = rtrim($argv[1] ?? '', '/\\');
if (!is_file($core . '/vendor/autoload.php')) {
    throw new InvalidArgumentException('Supply a webtrees checkout with installed vendor dependencies.');
}
require $core . '/vendor/autoload.php';
$module = require dirname(__DIR__) . '/module.php';
if (!$module instanceof Fisharebest\Webtrees\Module\ModuleCustomInterface) {
    throw new RuntimeException('Not a discoverable custom module.');
}
$module->setName('_hh_contextual_family_tree_');
if ($module->customModuleVersion() !== trim(file_get_contents(dirname(__DIR__) . '/latest-version.txt'))
    || !str_starts_with($module->customModuleLatestVersionUrl(), 'https://raw.githubusercontent.com/')) {
    throw new RuntimeException('Inconsistent module metadata.');
}
$translations = $module->customTranslations('de');
if (($translations['Contextual family tree'] ?? null) !== 'Kontext-Familienbaum'
    || $module->customTranslations('en') !== [] || $module->customTranslations('../../invalid') !== []) {
    throw new RuntimeException('Unexpected translation output.');
}
echo "Module bootstrap, metadata and real MO loading passed on " . Fisharebest\Webtrees\Webtrees::VERSION . ".\n";
