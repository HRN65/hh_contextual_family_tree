<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class FixtureTest extends TestCase
{
    /** @return array<string,string> */
    private function records(): array
    {
        $gedcom = file_get_contents(dirname(__DIR__) . '/fixtures/cft-test.ged');
        self::assertIsString($gedcom);
        self::assertSame(1, preg_match('//u', $gedcom));
        self::assertStringContainsString("2 VERS 5.5.1\n", $gedcom);
        self::assertStringEndsWith("0 TRLR\n", $gedcom);
        $records = [];
        foreach (preg_split('/\n(?=0 )/', trim($gedcom)) as $record) {
            if (preg_match('/^0 @([^@]+)@ /', $record, $match)) {
                self::assertArrayNotHasKey($match[1], $records, 'Duplicate XREF');
                $records[$match[1]] = $record;
            }
        }
        return $records;
    }

    public function testAllPointersResolveAndFamilyLinksAreReciprocal(): void
    {
        $records = $this->records();
        self::assertCount(63, $records); // 43 INDI, 19 FAM, one SUBM
        foreach ($records as $xref => $record) {
            preg_match_all('/^\d+ (\w+) @([A-Za-z0-9_]+)@$/m', $record, $links, PREG_SET_ORDER);
            foreach ($links as [, $tag, $target]) {
                self::assertArrayHasKey($target, $records, $xref . ' dangling pointer');
                $inverse = match ($tag) { 'CHIL' => 'FAMC', 'HUSB', 'WIFE' => 'FAMS', default => null };
                if ($inverse !== null) {
                    self::assertStringContainsString('1 ' . $inverse . ' @' . $xref . '@', $records[$target]);
                }
                if ($tag === 'FAMC') {
                    self::assertStringContainsString('1 CHIL @' . $xref . '@', $records[$target]);
                }
            }
        }
    }

    public function testRequiredEdgeCasesArePresent(): void
    {
        $r = $this->records();
        self::assertSame(3, substr_count($r['I_MULTI'], '1 FAMS @'));
        self::assertSame(2, substr_count($r['I_AMBIG'], '1 FAMC @'));
        self::assertStringNotContainsString('PEDI', $r['I_AMBIG']);
        self::assertStringNotContainsString("\n1 MARR", $r['F_NO_MARR']);
        foreach (['I_ADOPTED' => '2 PEDI adopted', 'I_FOSTER' => '2 PEDI foster',
            'I_CHR' => '1 CHR', 'I_BAPM' => '1 BAPM',
            'I_JULIAN' => '2 DATE @#DJULIAN@ 1 JAN 1800', 'I_EVENT' => '2 RESN privacy',
            'I_CONF' => '1 RESN confidential', 'F_PRIVATE' => '1 RESN confidential'] as $xref => $text) {
            self::assertStringContainsString($text, $r[$xref]);
        }
        self::assertStringContainsString('1 BURI', $r['I_CHR']);
        self::assertStringContainsString('1 CREM', $r['I_BAPM']);
        self::assertStringContainsString('1 CENS', $r['I_LIFE']);
        self::assertStringContainsString('1 RESI', $r['I_LIFE']);
        self::assertStringNotContainsString('1 DEAT', $r['I_YOUNG']);
        self::assertStringNotContainsString('1 WIFE', $r['F_FATHER_ONLY']);
        self::assertStringNotContainsString('1 HUSB', $r['F_MOTHER_ONLY']);
        // The same grandparent family is reached through both sides of F_ROOT.
        self::assertStringContainsString('1 FAMC @F_SHARED@', $r['I_UNCLE']);
        self::assertStringContainsString('1 FAMC @F_SHARED@', $r['I_AUNT']);
        self::assertStringContainsString('1 SEX X', $r['I_AUNT']);
        self::assertStringContainsString('1 WIFE @I_AUNT@', $r['F_MATERNAL']);
        self::assertStringContainsString('1 CHIL @I_AUNT@', $r['F_SHARED']);
        foreach (['ABT', 'EST', 'CAL', 'BEF', 'AFT', 'BET 1803 AND 1805', 'FROM 1820 TO 1830'] as $date) {
            self::assertStringContainsString('2 DATE ' . $date, implode("\n", $r));
        }
    }

    public function testGrampsAdapterOnlyChangesUnsupportedEventRestrictionLines(): void
    {
        $source = dirname(__DIR__) . '/fixtures/cft-test.ged';
        $destination = tempnam(sys_get_temp_dir(), 'cft-');
        try {
            $command = [getenv('PYTHON') ?: 'python', dirname(__DIR__) . '/fixtures/prepare-gramps.py', $destination];
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($process);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $stdout . $stderr);
            $expected = preg_replace('/^2 RESN (privacy|confidential)$/m', '2 _PRIV Y', file_get_contents($source));
            self::assertSame($expected, file_get_contents($destination));
            self::assertSame(3, substr_count($expected, '2 _PRIV Y'));
        } finally {
            unlink($destination);
        }
    }
}
