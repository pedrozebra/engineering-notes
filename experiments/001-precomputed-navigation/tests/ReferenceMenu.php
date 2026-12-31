<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests;

use PDO;

// Diagnostic oracle only. Stream flat published assignments, deduplicating one
// product at a time in PHP. Deliberately independent of the runtime SQL/builder.
final class ReferenceMenu
{
    public static function read(PDO $db): array
    {
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        $db->beginTransaction();
        try {
            $revision = (string) $db->query('SELECT revision FROM catalog_revision WHERE id=1')->fetchColumn();
            $categories = [];
            foreach ($db->query('SELECT * FROM categories') as $row) {
                $categories[(int) $row['id']] = $row;
            }
            $db->setAttribute(\Pdo\Mysql::ATTR_USE_BUFFERED_QUERY, false);
            $cursor = $db->query('SELECT pc.product_id,pc.category_id FROM product_categories pc JOIN products p ON p.id=pc.product_id WHERE p.is_published=1 ORDER BY pc.product_id,pc.category_id');
            $counts = [];
            $lastProduct = null;
            $seen = [];
            while ($row = $cursor->fetch()) {
                if ($lastProduct !== $row['product_id']) {
                    $lastProduct = $row['product_id'];
                    $seen = [];
                }
                $path = [];
                $id = (int) $row['category_id'];
                while ($id !== null) {
                    $category = $categories[$id];
                    if (!(bool) $category['is_visible']) {
                        $path = [];
                        break;
                    }
                    $path[] = $id;
                    if (count($path) > 4) {
                        throw new \RuntimeException('Reference requires a valid four-level hierarchy');
                    }
                    $id = $category['parent_id'] === null ? null : (int) $category['parent_id'];
                }
                foreach ($path as $ancestor) {
                    if (!isset($seen[$ancestor])) {
                        $counts[$ancestor] = ($counts[$ancestor] ?? 0) + 1;
                        $seen[$ancestor] = true;
                    }
                }
            }
            $cursor->closeCursor();
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        $walk = static function (?int $parent) use (&$walk, $categories, $counts): array {
            $siblings = array_filter($categories, static fn (array $c): bool =>
                ($c['parent_id'] === null ? null : (int) $c['parent_id']) === $parent);
            usort($siblings, static fn (array $a, array $b): int =>
                [(int) $a['sort_order'], (int) $a['id']] <=> [(int) $b['sort_order'], (int) $b['id']]);
            $nodes = [];
            foreach ($siblings as $category) {
                $id = (int) $category['id'];
                if (!(bool) $category['is_visible'] || !isset($counts[$id])) {
                    continue;
                }
                $nodes[] = ['id' => $id, 'name' => $category['name'], 'slug' => $category['slug'],
                    'imageUrl' => $category['image_url'], 'productCount' => $counts[$id], 'children' => $walk($id)];
            }
            return $nodes;
        };
        return ['revision' => $revision, 'body' => json_encode(['categories' => $walk(null)],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    }
}
