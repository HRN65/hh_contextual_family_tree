<?php

declare(strict_types=1);

use Fisharebest\Webtrees\Factories\CacheFactory;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyOrder;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\PersonReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\FamilyReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Data\TreeReader;
use Hartenthaler\Webtrees\Module\ContextualFamilyTree\Privacy\VisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class SourceOrderTest extends TestCase
{
    private function import(string $file): void
    {
        foreach (preg_split('/\n(?=0 )/', trim(file_get_contents($file))) as $record) {
            if (preg_match('/^0 @[^@]+@ (INDI|FAM)\b/', $record)) {
                $GLOBALS['cft_importer']->importRecord($record, $GLOBALS['cft_tree'], false);
            }
        }
        Registry::cache(new CacheFactory());
    }

    public function testMergePreservesPrimaryConstraintsAndCompatibleSecondaryConstraints(): void
    {
        self::assertSame(['A', 'B', 'C'], FamilyOrder::merge(['A', 'B'], ['B', 'C', 'A']));
        self::assertSame(['B', 'A', 'C'], FamilyOrder::merge(['A', 'C'], ['B', 'A', 'C']));
        self::assertSame(['A', 'B'], FamilyOrder::merge(['A', 'A', 'B'], []));
        self::assertSame(['B', 'A'], FamilyOrder::merge(['B', 'A'], ['A', 'B']));
    }

    public function testRecordedChildAndFamilyOrdersSurviveTheReaderAndExport(): void
    {
        $_SESSION = ['wt_user' => $GLOBALS['cft_admin']->id()];
        $module = $GLOBALS['cft_module'];
        $module->setEnabled(true);
        $root = dirname(__DIR__, 2);
        $this->import($root . '/tests/fixtures/source-order.ged');
        $visibility = new VisibilityPolicy($GLOBALS['cft_tree'], $module);
        $reader = new TreeReader($visibility);
        $map = $reader->read('I_ORDER_FATHER', 'F_ORDER_FIRST', 2, 2026);
        $families = $map->people['I_ORDER_FATHER']['families'];
        self::assertSame(['F_ORDER_FIRST', 'F_ORDER_SECOND'], array_column($families, 'handle'));
        self::assertSame(['I_ORDER_OLDEST', 'I_ORDER_MIDDLE', 'I_ORDER_YOUNGEST'],
            $families[0]['child_order_by_parents'][0]['children']);
        self::assertSame('F_ORDER_FIRST', $map->people['I_ORDER_MIDDLE']['parent_family_handle']);
        self::assertNull($map->people['I_ORDER_MIDDLE']['birth']);
        self::assertSame('F_ORDER_FIRST', $reader->rootFamilies('I_ORDER_FATHER')->selected);
        $directory = $root . '/build/source-order';
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        foreach (['F_ORDER_FIRST', 'F_ORDER_SECOND'] as $id) {
            $data = $reader->read('I_ORDER_FATHER', $id, 2, 2026);
            file_put_contents($directory . '/' . $id . '.json', json_encode($data, JSON_THROW_ON_ERROR));
        }
        $this->import($root . '/tests/fixtures/komplex.ged');
        $reader = new TreeReader($visibility);
        $map = $reader->read('X116', 'X118', 2, 2026);
        self::assertSame(['X118', 'X126'], array_column($map->people['X116']['families'], 'handle'));
        file_put_contents($directory . '/komplex.json', json_encode($map, JSON_THROW_ON_ERROR));
        // Partial parentage retains the family that supplied the chosen visible parent.
        $families = new FamilyReader($visibility);
        $person = Registry::individualFactory()->make('I_FATHER_ONLY', $GLOBALS['cft_tree']);
        self::assertNotNull($person);
        $data = (new PersonReader($visibility, $families))->read($person);
        self::assertSame('F_FATHER_ONLY', $data['parent_family_handle']);
    }
}
