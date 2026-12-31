<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Unit;

use EngineeringNotes\Navigation\Tests\RevisionHeader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RevisionHeaderTest extends TestCase
{
    public function testCaseInsensitiveNameAndOptionalWhitespace(): void
    {
        RevisionHeader::assertMatches("HTTP/1.1 200 OK\r\nx-CaTaLoG-rEvIsIoN:\t5 \t\r\n\r\n", '5');
        $this->addToAssertionCount(1);
    }

    public static function invalidHeaders(): iterable
    {
        yield '5 does not match 52' => ["X-Catalog-Revision: 52\r\n"];
        yield 'missing' => ["Content-Type: application/json\r\n"];
        yield 'empty' => ["X-Catalog-Revision: \r\n"];
        yield 'identical duplicates' => ["X-Catalog-Revision: 5\r\nx-catalog-revision: 5\r\n"];
        yield 'conflicting duplicates' => ["X-Catalog-Revision: 5\r\nX-CATALOG-REVISION: 52\r\n"];
        yield 'comma list' => ["X-Catalog-Revision: 5, 52\r\n"];
        yield 'folded continuation' => ["X-Catalog-Revision: 5\r\n 2\r\n"];
        yield 'malformed field name' => ["X-Catalog-Revision : 5\r\n"];
        yield 'leading zero is not exact' => ["X-Catalog-Revision: 05\r\n"];
    }

    #[DataProvider('invalidHeaders')]
    public function testMissingAmbiguousAndIncorrectValuesAreRejected(string $headers): void
    {
        $this->expectException(\RuntimeException::class);
        RevisionHeader::assertMatches($headers, '5');
    }
}
