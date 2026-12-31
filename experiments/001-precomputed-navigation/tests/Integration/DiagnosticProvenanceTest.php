<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Integration;

use EngineeringNotes\Navigation\CatalogRepository;
use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\RuntimeMenuProvider;
use EngineeringNotes\Navigation\Tests\DatasetProvenance;
use EngineeringNotes\Navigation\Tests\ReferenceMenu;
use PDO;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../bin/catalog.php';

final class DiagnosticProvenanceTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        self::assertSame('navigation', getenv('DB_NAME'));
        self::assertSame('mysql', getenv('DB_HOST'));
        $this->db = Database::connect();
    }

    private function seed(int $seed): array
    {
        \seedCatalog($this->db, 'small', $seed);
        return ['profile' => 'small', 'seed' => $seed] + \catalogDigest();
    }

    private function read(): array
    {
        $result = (new RuntimeMenuProvider(new CatalogRepository(Database::connect())))->generate();
        $reference = ReferenceMenu::read(Database::connect());
        self::assertSame($reference['body'], $result->body);
        return ['revision' => $result->revision, 'reference_revision' => $reference['revision']];
    }

    public function testMatchingAlternateSeedMetadata(): void
    {
        $metadata = $this->seed(42);
        $provenance = DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR));
        $report = $provenance->collect(fn () => $this->read());
        self::assertSame(42, $report['seed']);
        self::assertSame($metadata['sha256'], $report['dataset']['sha256']);
        self::assertSame($metadata['revision'], $report['revision']);
    }

    public function testCommittedUpdateBetweenMenuAndFinalDigestIsRejected(): void
    {
        $metadata = $this->seed(20270101);
        $provenance = DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Catalog revision/checksum differs');
        $provenance->collect(function (): array {
            $report = $this->read();
            $this->db->beginTransaction();
            $this->db->exec('UPDATE catalog_revision SET revision=revision+1 WHERE id=1');
            $this->db->exec("UPDATE products SET name='Changed during diagnostics' WHERE id=1");
            $this->db->commit();
            return $report;
        });
    }

    public function testIdenticalReseedWithNewRevisionIsRejected(): void
    {
        $metadata = $this->seed(20270101);
        $provenance = DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Catalog revision/checksum differs');
        $provenance->collect(function (): array {
            $report = $this->read();
            \seedCatalog($this->db, 'small', 20270101);
            return $report;
        });
    }
}
