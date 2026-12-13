<?php

declare(strict_types=1);

// For the disposable SQLite webtrees servers used by the browser tests.
foreach (['pdo_sqlite', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, 'Test-server PHP requires extension ' . $extension . PHP_EOL);
        exit(1);
    }
}
echo "SQLite test-server prerequisites available.\n";
