<?php

declare(strict_types=1);

// Ordinary gettext/Poedit must discover each module-owned literal source message.
$root = dirname(__DIR__);
$count = 0;
foreach (['src', 'resources/views'] as $directory) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory));
    foreach ($files as $file) {
        if (!in_array($file->getExtension(), ['php', 'phtml'], true)) {
            continue;
        }
        $tokens = array_values(array_filter(token_get_all((string) file_get_contents($file->getPathname())),
            static fn ($token): bool => !is_array($token)
                || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        foreach ($tokens as $index => $token) {
            if (!is_array($token) || $token[0] !== T_STRING || $token[1] !== 'I18N'
                || ($tokens[$index + 1][0] ?? null) !== T_DOUBLE_COLON) {
                continue;
            }
            $method = $tokens[$index + 2][1] ?? '';
            if (!in_array($method, ['translate', 'translateContext', 'plural'], true)) {
                continue;
            }
            $argument = $index + 4;
            $required = $method === 'translate' ? 1 : 2;
            for ($n = 0; $n < $required; ++$n) {
                if (!is_array($tokens[$argument] ?? null)
                    || $tokens[$argument][0] !== T_CONSTANT_ENCAPSED_STRING
                    || !in_array($tokens[$argument + 1] ?? null, [',', ')'], true)) {
                    throw new RuntimeException('Nonliteral translation source in ' . $file->getPathname());
                }
                $argument += 2;
            }
            ++$count;
        }
    }
}
echo 'Checked ' . $count . " literal translation calls.\n";
