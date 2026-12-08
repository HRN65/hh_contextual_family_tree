<?php

declare(strict_types=1);

$root = dirname(__DIR__);
chdir($root);
$bin = rtrim($argv[1] ?? '', '/\\');
$tool = static fn (string $name): string => $bin === '' ? $name
    : $bin . '/' . $name . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
$run = static function (array $command): void {
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException('Translation command failed: ' . $command[0]);
    }
};
$pot = $root . '/resources/lang/default.pot';
$run([PHP_BINARY, $root . '/tests/extractable-translations.php']);
$sources = [];
foreach (['src' => 'php', 'resources/views' => 'phtml'] as $directory => $extension) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === $extension) {
            $sources[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        }
    }
}
sort($sources);
$run([$tool('xgettext'), '--language=PHP', '--from-code=UTF-8', '--keyword=', '--keyword=translate:1',
    '--keyword=translateContext:1c,2', '--keyword=plural:1,2', '--no-wrap', '--sort-by-file',
    '--add-comments=TRANSLATORS:', '--package-name=Contextual Family Tree', '--output=' . $pot, ...$sources]);
foreach (glob($root . '/resources/lang/*.po') as $po) {
    $run([$tool('msgmerge'), '--update', '--backup=none', '--no-fuzzy-matching', '--no-wrap', $po, $pot]);
    $run([$tool('msgattrib'), '--no-obsolete', '--no-wrap', '--output-file=' . $po, $po]);
    $run([$tool('msgfmt'), '--check', '--check-format', '-o', substr($po, 0, -3) . '.mo', $po]);
}
