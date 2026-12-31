<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Integration;

use EngineeringNotes\Navigation\CatalogRepository;
use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\InvalidHierarchy;
use EngineeringNotes\Navigation\RuntimeMenuProvider;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../bin/catalog.php';

final class RuntimeTest extends TestCase
{
    private PDO $db;
    private array $fixture;

    protected function setUp(): void
    {
        self::assertSame('navigation', getenv('DB_NAME'), 'Use the dedicated synthetic database only');
        self::assertSame('mysql', getenv('DB_HOST'));
        $this->db = Database::connect();
        $this->fixture = json_decode(file_get_contents(__DIR__ . '/../fixtures/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->load($this->fixture);
    }

    private function load(array $fixture): void
    {
        \replaceCatalog($this->db, $fixture['categories'], $fixture['products'], $fixture['associations']);
    }

    private function expected(): string
    {
        return rtrim(file_get_contents(__DIR__ . '/../fixtures/expected-menu.json'), "\r\n");
    }

    public function testManualOracleAndConstantQueryCount(): void
    {
        $pdo = ObservedPdo::connectObserved();
        $provider = new RuntimeMenuProvider(new CatalogRepository($pdo));
        foreach ([1, 2] as $request) {
            $result = $provider->generate();
            self::assertSame($this->expected(), $result->body);
            self::assertSame(3, $result->selectQueries);
        }
        self::assertCount(6, $pdo->queries, 'Each invocation performs all three SELECTs anew');
        self::assertFalse($pdo->inTransaction());
    }

    public function testEmptyCatalog(): void
    {
        $this->load(['categories' => [], 'products' => [], 'associations' => []]);
        self::assertSame('{"categories":[]}', (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testVisibleParentWithOnlyDescendantProduct(): void
    {
        $this->load(['categories' => [[1, null, 'Root', 'root', null, 1, 0], [2, 1, 'Child', 'child', null, 1, 0]],
            'products' => [[1, 'ONE', 'One', 1, '2027-01-01 00:00:00'], [2, 'TWO', 'Two', 0, '2027-01-01 00:00:00']],
            'associations' => [[1, 2], [2, 1]]]);
        self::assertSame('{"categories":[{"id":1,"name":"Root","slug":"root","imageUrl":null,"productCount":1,"children":[{"id":2,"name":"Child","slug":"child","imageUrl":null,"productCount":1,"children":[]}]}]}',
            (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testSingleCategoryKeepsItsOwnNullableImage(): void
    {
        $this->load(['categories' => [[1, null, 'Only', 'only', null, 1, 0]],
            'products' => [[1, 'ONE', 'One', 1, '2027-01-01 00:00:00']], 'associations' => [[1, 1]]]);
        self::assertSame('{"categories":[{"id":1,"name":"Only","slug":"only","imageUrl":null,"productCount":1,"children":[]}]}',
            (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testOneProductAcrossRootAndTwoChildrenIsNotSummed(): void
    {
        $this->load(['categories' => [[1, null, 'Root', 'root', null, 1, 0], [2, 1, 'A', 'a', null, 1, 0], [3, 1, 'B', 'b', null, 1, 0]],
            'products' => [[1, 'ONE', 'One', 1, '2027-01-01 00:00:00']], 'associations' => [[1, 1], [1, 2], [1, 3]]]);
        self::assertSame('{"categories":[{"id":1,"name":"Root","slug":"root","imageUrl":null,"productCount":1,"children":[{"id":2,"name":"A","slug":"a","imageUrl":null,"productCount":1,"children":[]},{"id":3,"name":"B","slug":"b","imageUrl":null,"productCount":1,"children":[]}]}]}',
            (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testHiddenAssignmentDoesNotChangeVisibleCounts(): void
    {
        $this->fixture['associations'][] = [1, 8];
        $this->load($this->fixture);
        self::assertSame($this->expected(), (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testUnpublishedOnlyCatalogIsEmpty(): void
    {
        $this->db->exec('UPDATE products SET is_published=0');
        self::assertSame('{"categories":[]}', (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate()->body);
    }

    public function testSnapshotRemainsConsistentAcrossCommittedUpdate(): void
    {
        $before = (string) $this->db->query('SELECT revision FROM catalog_revision WHERE id=1')->fetchColumn();
        $reader = ObservedPdo::connectObserved();
        $writer = $this->db;
        $reader->afterRevision = static function () use ($writer): void {
            $writer->beginTransaction();
            $writer->exec('UPDATE catalog_revision SET revision=revision+1 WHERE id=1');
            $writer->exec("UPDATE categories SET name='Changed concurrently' WHERE id=1");
            $writer->exec('UPDATE products SET is_published=0');
            $writer->commit();
        };
        $provider = new RuntimeMenuProvider(new CatalogRepository($reader));
        $result = $provider->generate();
        self::assertSame($before, $result->revision);
        self::assertSame($this->expected(), $result->body, 'No new names/counts mixed into old revision');
        $next = $provider->generate();
        self::assertSame((string) ((int) $before + 1), $next->revision);
        self::assertSame('{"categories":[]}', $next->body);
    }

    public function testSqlFailureRollsBackReader(): void
    {
        $reader = ObservedPdo::connectObserved();
        $reader->failCategories = true;
        try {
            (new RuntimeMenuProvider(new CatalogRepository($reader)))->generate();
            self::fail('Expected SQL failure');
        } catch (PDOException $e) {
            self::assertSame('42S02', $e->getCode());
        }
        self::assertFalse($reader->inTransaction());
    }

    public function testInvalidHierarchyIsRejectedBeforeAggregationAndRolledBack(): void
    {
        $this->db->exec('UPDATE categories SET parent_id=1 WHERE id=1');
        $reader = ObservedPdo::connectObserved();
        try {
            (new RuntimeMenuProvider(new CatalogRepository($reader)))->generate();
            self::fail('Expected invalid hierarchy');
        } catch (InvalidHierarchy) {
            self::assertCount(2, $reader->queries);
            self::assertFalse($reader->inTransaction());
        } finally {
            $this->db->exec('UPDATE categories SET parent_id=NULL WHERE id=1');
        }
    }

    public function testDoesNotCommitAnExistingCallerTransaction(): void
    {
        $this->db->beginTransaction();
        try {
            $this->expectException(\LogicException::class);
            (new RuntimeMenuProvider(new CatalogRepository($this->db)))->generate();
        } finally {
            self::assertTrue($this->db->inTransaction());
            $this->db->rollBack();
        }
    }

    private function request(string $method = 'GET', string $path = '/api/v1/menu/runtime'): array
    {
        $curl = curl_init('http://nginx' . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60]);
        $raw = curl_exec($curl);
        self::assertNotFalse($raw, curl_error($curl));
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $headerBytes = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        return [$status, substr($raw, 0, $headerBytes), substr($raw, $headerBytes)];
    }

    public function testHttpEndpointAndHealth(): void
    {
        [$status, $headers, $body] = $this->request();
        self::assertSame(200, $status);
        self::assertSame($this->expected(), $body);
        self::assertStringContainsString('Content-Type: application/json; charset=utf-8', $headers);
        self::assertStringContainsString('Cache-Control: no-store', $headers);
        self::assertStringContainsString('X-Catalog-Revision: ', $headers);
        self::assertSame(200, $this->request('GET', '/health.json')[0]);
        self::assertSame(404, $this->request('GET', '/runtime.php')[0], 'No PHP source/static file exposure');
    }

    public function testHttpMethodAndInvalidCatalogResponses(): void
    {
        [$status, $headers, $body] = $this->request('POST');
        self::assertSame(405, $status);
        self::assertStringContainsString('Allow: GET', $headers);
        self::assertSame('{"error":"method_not_allowed"}', $body);
        $this->db->exec('UPDATE categories SET parent_id=1 WHERE id=1');
        try {
            [$status, , $body] = $this->request();
            self::assertSame(500, $status);
            self::assertSame('{"error":"menu_unavailable"}', $body);
        } finally {
            $this->db->exec('UPDATE categories SET parent_id=NULL WHERE id=1');
        }
    }

    public function testHttpRequestsReflectNewCatalogRatherThanCache(): void
    {
        [$status, , $first] = $this->request();
        self::assertSame(200, $status);
        $this->db->beginTransaction();
        $this->db->exec('UPDATE catalog_revision SET revision=revision+1 WHERE id=1');
        $this->db->exec('UPDATE products SET is_published=0');
        $this->db->commit();
        [$status, , $second] = $this->request();
        self::assertSame(200, $status);
        self::assertNotSame($first, $second);
        self::assertSame('{"categories":[]}', $second);
    }
}
