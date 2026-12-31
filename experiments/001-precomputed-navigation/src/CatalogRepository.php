<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

use LogicException;
use PDO;
use RuntimeException;
use Throwable;

final class CatalogRepository
{
    private int $selects = 0;

    public function __construct(private readonly PDO $db)
    {
    }

    public function snapshot(callable $read): mixed
    {
        if ($this->db->inTransaction()) {
            throw new LogicException('Runtime generation requires its own transaction');
        }
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        $this->db->beginTransaction();
        try {
            $result = $read($this);
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function revision(): string
    {
        // This first consistent SELECT establishes the snapshot for all reads.
        $this->selects++;
        $value = $this->db->query('SELECT revision FROM catalog_revision WHERE id = 1')->fetchColumn();
        if ($value === false) {
            throw new RuntimeException('Missing catalog revision');
        }
        return (string) $value;
    }

    public function categories(): array
    {
        $this->selects++;
        $rows = $this->db->query('SELECT id,parent_id,name,slug,image_url,is_visible,sort_order FROM categories ORDER BY id')->fetchAll();
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'parent_id' => $row['parent_id'] === null ? null : (int) $row['parent_id'],
            'name' => $row['name'], 'slug' => $row['slug'], 'image_url' => $row['image_url'],
            'is_visible' => (bool) $row['is_visible'], 'sort_order' => (int) $row['sort_order'],
        ], $rows);
    }

    public function counts(): array
    {
        $this->selects++;
        $cursor = $this->db->query(self::countsSql());
        $counts = [];
        while ($row = $cursor->fetch()) {
            $counts[(int) $row['ancestor_id']] = (int) $row['product_count'];
        }
        return $counts;
    }

    public static function countsSql(): string
    {
        return file_get_contents(__DIR__ . '/../database/runtime-counts.sql');
    }

    public function selectCount(): int
    {
        return $this->selects;
    }
}
