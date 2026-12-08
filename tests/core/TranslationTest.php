<?php

declare(strict_types=1);

use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\RendererMessages;
use PHPUnit\Framework\TestCase;

final class TranslationTest extends TestCase
{
    public function testGermanCatalogAndAliasesCoverAllInterfaceMessagesAndPythonPlaceholders(): void
    {
        $module = $GLOBALS['cft_module'];
        $german = $module->customTranslations('de');
        $template = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/lang/default.pot');
        preg_match_all('/^msgid "(.+)"$/m', $template, $messages);
        foreach ($messages[1] as $source) {
            $key = json_decode('"' . $source . '"', true, 512, JSON_THROW_ON_ERROR);
            self::assertArrayHasKey($key, $german);
            self::assertNotSame('', $german[$key]);
        }
        self::assertSame('geb.', $german['b.']);
        self::assertSame('gest.', $german['d.']);
        foreach (array_merge(RendererMessages::labels(), RendererMessages::interface(), RendererMessages::interaction(),
            RendererMessages::legend(), RendererMessages::tools()) as $source) {
            self::assertArrayHasKey($source, $german);
            self::assertNotSame('', $german[$source]);
            preg_match_all('/\{[a-z_]+\}/', $source, $expected);
            preg_match_all('/\{[a-z_]+\}/', $german[$source], $actual);
            sort($expected[0]);
            sort($actual[0]);
            self::assertSame($expected[0], $actual[0]);
        }
        foreach (['de-DE', 'de_AT', 'de-CH'] as $alias) {
            self::assertSame($german, $module->customTranslations($alias));
        }
        self::assertSame([], $module->customTranslations('en-US'));
        self::assertSame([], $module->customTranslations('unknown'));
    }
}
