<?php

declare(strict_types=1);

use Fisharebest\Localization\Translation;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Webtrees;
use Fisharebest\Webtrees\Elements\SexXValue;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\CoreSexLabels;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Presentation\RendererMessages;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Internationalization\MoreI18N;
use PHPUnit\Framework\TestCase;

final class TranslationTest extends TestCase
{
    public function testEveryCompiledCatalogAndRegionalAliasCanBeLoaded(): void
    {
        $module = $GLOBALS['cft_module'];
        foreach (glob(dirname(__DIR__, 2) . '/resources/lang/*.mo') as $file) {
            $language = basename($file, '.mo');
            $catalog = $module->customTranslations($language);
            self::assertNotEmpty($catalog, $language);
            self::assertSame($catalog, $module->customTranslations($language . '-XX'), $language);
            self::assertSame($catalog, $module->customTranslations($language . '_XX'), $language);
        }
    }

    public function testCatalogsAndAliasesCoverAllInterfaceMessagesAndPythonPlaceholders(): void
    {
        $module = $GLOBALS['cft_module'];
        $german = $module->customTranslations('de');
        $template = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/lang/default.pot');
        foreach (['de', 'nl'] as $language) {
            $catalog = $module->customTranslations($language);
            foreach (preg_split('/\n\s*\n/', $template) as $entry) {
                if (!preg_match('/^msgid "(.+)"$/m', $entry, $message)) {
                    continue;
                }
                $source = json_decode('"' . $message[1] . '"', true, 512, JSON_THROW_ON_ERROR);
                $context = preg_match('/^msgctxt "(.*)"$/m', $entry, $match)
                    ? json_decode('"' . $match[1] . '"', true, 512, JSON_THROW_ON_ERROR) : '';
                $key = $context === '' ? $source : $context . "\x04" . $source;
                self::assertArrayHasKey($key, $catalog);
                self::assertNotSame('', $catalog[$key]);
                preg_match_all('/\{[a-z_]+\}/', $source, $expected);
                preg_match_all('/\{[a-z_]+\}/', $catalog[$key], $actual);
                sort($expected[0]);
                sort($actual[0]);
                self::assertSame($expected[0], $actual[0]);
            }
        }
        self::assertSame('geb.', $german['b.']);
        self::assertSame('gest.', $german['d.']);
        foreach (['Male', 'Female', 'Unknown', 'Other'] as $word) {
            self::assertArrayNotHasKey($word, $german);
            self::assertArrayNotHasKey("SEX\x04" . $word, $german);
        }
        self::assertArrayHasKey('Other', RendererMessages::legend());
        self::assertArrayHasKey('Unknown', RendererMessages::legend());
        foreach (['de-DE', 'de_AT', 'de-CH'] as $alias) {
            self::assertSame($german, $module->customTranslations($alias));
        }
        self::assertSame([], $module->customTranslations('en-US'));
        self::assertSame([], $module->customTranslations('unknown'));
        $dutch = $module->customTranslations('nl');
        foreach (['nl-NL', 'nl_BE'] as $alias) {
            self::assertSame($dutch, $module->customTranslations($alias));
        }
        self::assertSame([], $module->customTranslations('../nl'));
        try {
            I18N::init('nl');
            self::assertSame('Contextuele stamboom', $module->title());
            self::assertSame($dutch['Use family with partner as root'],
                RendererMessages::interaction()['ownFamilyRoot']);
        } finally {
            I18N::init('en-US');
        }
    }

    public function testSexLegendUsesTheCoreVocabularyInEachLanguage(): void
    {
        // Core 2.2 source checkouts have PO files only. Its fallback relies on the
        // HTTP error handler throwing for the missing compiled file; PHPUnit does
        // not install that handler. Build the disposable checkout's German cache.
        $directory = Webtrees::ROOT_DIR . 'resources/lang/de/';
        if (!enum_exists('Fisharebest\\Webtrees\\Enums\\Sex') && !is_file($directory . 'messages.php')) {
            self::assertFileExists($directory . 'messages.po');
            $translations = (new Translation($directory . 'messages.po'))->asArray();
            file_put_contents($directory . 'messages.php', '<?php return ' . var_export($translations, true) . ';');
        }
        try {
            foreach (['en-US', 'de'] as $language) {
                I18N::init($language);
                $core = (new SexXValue(''))->values();
                $labels = CoreSexLabels::labels();
                self::assertSame($core['M'], $labels['Male']);
                self::assertSame($core['F'], $labels['Female']);
                self::assertSame($core['X'], $labels['Other']);
                self::assertSame($core['U'], $labels['Unknown']);
                foreach ($labels as $key => $value) {
                    self::assertSame($value, RendererMessages::legend()[$key]);
                }
                if ($language === 'de') {
                    self::assertSame(enum_exists('Fisharebest\\Webtrees\\Enums\\Sex') ? 'Divers' : 'Andere', $labels['Other']);
                    self::assertSame(enum_exists('Fisharebest\\Webtrees\\Enums\\Sex') ? 'Unbekannt' : 'unbekannt', $labels['Unknown']);
                }
            }
        } finally {
            I18N::init('en-US');
        }
    }


    public function testStandardVocabularyStaysCoreOwnedAndOutOfEveryCatalog(): void
    {
        $root = dirname(__DIR__, 2);
        $mapping = [
            'Individual' => 'Individual',
            'Loading…' => 'Loading…',
            'Zoom' => 'Zoom',
            'Zoom out' => 'Zoom out',
            'Zoom in' => 'Zoom in',
            'Export' => 'Export',
            'Edit' => 'Edit',
            'Place' => 'Place',
            'Husband' => 'Husband',
            'Wife' => 'Wife',
            'Children' => 'Children',
            'Private' => 'Private',
            'Partner' => 'Spouse',
            'Show' => 'show',
            'Cancel' => 'cancel',
            'Close' => 'close',
            'Settings' => 'Preferences',
            'Full screen' => 'Enter fullscreen'
        ];
        $module = $GLOBALS['cft_module'];
        $catalogs = array_merge(glob($root . '/resources/lang/*.po'), [$root . '/resources/lang/default.pot']);
        foreach ($catalogs as $file) {
            $source = (string) file_get_contents($file);
            foreach (array_unique(array_merge(array_keys($mapping), array_values($mapping))) as $word) {
                self::assertStringNotContainsString('msgid ' . json_encode($word, JSON_UNESCAPED_UNICODE) . "\n", $source);
            }
        }
        foreach (glob($root . '/resources/lang/*.po') as $file) {
            $catalog = $module->customTranslations(basename($file, '.po'));
            foreach (array_merge(array_keys($mapping), array_values($mapping)) as $word) {
                self::assertArrayNotHasKey($word, $catalog);
            }
        }
        try {
            foreach (['en-US', 'de'] as $language) {
                I18N::init($language);
                foreach ($mapping as $coreWord) {
                    self::assertSame(I18N::translate($coreWord), MoreI18N::xlate($coreWord));
                }
                $legend = RendererMessages::legend();
                foreach (['Husband', 'Wife', 'Children'] as $word) {
                    self::assertSame(I18N::translate($word), $legend[$word]);
                }
                $interaction = RendererMessages::interaction();
                self::assertSame(I18N::translate('Spouse'), $interaction['partner']);
                self::assertSame(I18N::translate('close'), $interaction['close']);
                if ($language === 'de') {
                    // These deliberately differ from the former module overrides.
                    self::assertSame('Partner/in', $interaction['partner']);
                    self::assertSame('Export', MoreI18N::xlate('Export'));
                    self::assertSame('Hineinzoomen', MoreI18N::xlate('Zoom in'));
                    self::assertSame('Abbrechen', MoreI18N::xlate('cancel'));
                    self::assertSame(I18N::translateContext('SEX', 'Other'), MoreI18N::xlateContext('SEX', 'Other'));
                    $directory = Webtrees::ROOT_DIR . 'resources/lang/de/';
                    $file = $directory . 'messages.php';
                    self::assertFileExists($file);
                    $core = require $file;
                    $merged = array_replace($core, $module->customTranslations('de'));
                    foreach ($mapping as $word) {
                        self::assertArrayHasKey($word, $core, 'Missing core vocabulary: ' . $word);
                        self::assertSame($core[$word], $merged[$word]);
                    }
                }
            }
        } finally {
            I18N::init('en-US');
        }
    }
}
