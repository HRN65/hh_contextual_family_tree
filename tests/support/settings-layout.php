<?php
// Render only the real settings dialog against a disposable core; no chart runtime.
require 'tests/tools/vendor/autoload.php';
require 'tests/core/bootstrap.php';
require 'tests/core/ChartSettingsTest.php';
$test = new ChartSettingsTest('testDialogSaveAndEndpointOptions');
(new ReflectionMethod($test, 'setUp'))->invoke($test);
$request = Fisharebest\Webtrees\Registry::container()->get(Psr\Http\Message\ServerRequestInterface::class)
    ->withQueryParams(['family' => 'F_MULTI1', 'generations' => '2']);
$html = (string) (new Hartenthaler\Webtrees\Module\ContextualFamilyTree\Http\ChartPage($GLOBALS['cft_module']))
    ->handle($request)->getBody();
$dom = new DOMDocument();
@$dom->loadHTML($html);
$xpath = new DOMXPath($dom);
$modal = $xpath->query('//*[@id="cft-settings"]')->item(0);
$out = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<link rel="stylesheet" href="/vendor.css"><link rel="stylesheet" href="/core.css">'
    . '<link rel="stylesheet" href="/module.css">'
    . $dom->saveHTML($modal);
file_put_contents('build/settings-layout-' . (str_contains(getenv('CFT_CORE'), 'core23') ? '23' : '22') . '.html', $out);
