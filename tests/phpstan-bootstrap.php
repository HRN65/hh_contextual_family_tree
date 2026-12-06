<?php

declare(strict_types=1);

$core = getenv('CFT_CORE') ?: '';
if (!is_file($core . '/vendor/autoload.php')) {
    throw new RuntimeException('Set CFT_CORE to a webtrees checkout with installed dependencies.');
}
require $core . '/vendor/autoload.php';
require dirname(__DIR__) . '/autoload.php';
