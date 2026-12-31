<?php
declare(strict_types=1);

const PROFILES = ['small' => [10000, 100], 'medium' => [100000, 500], 'large' => [1000000, 2000]];
const SEED = 20270101;

function connection(bool $buffered = true): PDO
{
    $password = getenv('DB_PASSWORD');
    if ($password === false || $password === '') {
        throw new RuntimeException('DB_PASSWORD must be set');
    }
    return new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
        getenv('DB_USER'), $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
         PDO::ATTR_STRINGIFY_FETCHES => true, Pdo\Mysql::ATTR_USE_BUFFERED_QUERY => $buffered]
    );
}

// Stable independent draws; no dependency on PHP's random engine or iteration state.
function draw(int $seed, string $domain, int $id, int $bound): int
{
    return unpack('N', substr(hash('sha256', "$seed:$domain:$id", true), 0, 4))[1] % $bound;
}

function categoryRows(int $n, int $seed): Generator
{
    $ends = [0, intdiv($n, 10), intdiv($n * 3, 10), intdiv($n * 6, 10), $n];
    for ($level = 1; $level <= 4; $level++) {
        for ($id = $ends[$level - 1] + 1; $id <= $ends[$level]; $id++) {
            $parent = $level === 1 ? null : $ends[$level - 2] + 1
                + draw($seed, 'parent', $id, $ends[$level - 1] - $ends[$level - 2]);
            yield [$id, $parent, "Category $id", "category-$id",
                draw($seed, 'image', $id, 10) === 0 ? null : "/images/category-$id.webp",
                draw($seed, 'visibility', $id, 10) === 0 ? 0 : 1,
                draw($seed, 'order', $id, 20)];
        }
    }
}

function productRows(int $n, int $seed): Generator
{
    for ($id = 1; $id <= $n; $id++) {
        yield [$id, "SKU-$id", "Product $id", draw($seed, 'published', $id, 5) === 0 ? 0 : 1,
            '2027-01-01 00:00:00'];
    }
}

function associationRows(int $products, int $categories, int $seed): Generator
{
    // Reserve the final 10% (all leaves) as intentionally unassigned categories.
    $eligible = $categories - intdiv($categories, 10);
    for ($id = 1; $id <= $products; $id++) {
        $first = 1 + min(draw($seed, 'category-a', $id, $eligible),
            draw($seed, 'category-b', $id, $eligible));
        yield [$id, $first];
        if (draw($seed, 'multi', $id, 4) === 0) {
            $second = 1 + draw($seed, 'category-c', $id, $eligible - 1);
            if ($second >= $first) {
                $second++;
            }
            yield [$id, $second];
        }
    }
}

function insertRows(PDO $db, string $table, string $columns, iterable $rows, int $width): void
{
    // Table/column identifiers come exclusively from hard-coded calls below.
    $batch = [];
    $flush = static function (array $batch) use ($db, $table, $columns, $width): void {
        if (!$batch) {
            return;
        }
        $tuple = '(' . implode(',', array_fill(0, $width, '?')) . ')';
        $sql = "INSERT INTO $table ($columns) VALUES " . implode(',', array_fill(0, count($batch), $tuple));
        $db->prepare($sql)->execute(array_merge(...$batch));
    };
    foreach ($rows as $row) {
        $batch[] = $row;
        if (count($batch) === 500) {
            $flush($batch);
            $batch = [];
        }
    }
    $flush($batch);
}

function replaceCatalog(PDO $db, iterable $categories, iterable $products, iterable $associations): void
{
    // Only owned synthetic data, never a production database. Parents have lower IDs.
    $db->beginTransaction();
    try {
        $db->exec('UPDATE catalog_revision SET revision = revision + 1 WHERE id = 1');
        $db->exec('DELETE FROM product_categories');
        $db->exec('DELETE FROM products');
        $db->exec('DELETE FROM categories ORDER BY id DESC');
        insertRows($db, 'categories', 'id,parent_id,name,slug,image_url,is_visible,sort_order', $categories, 7);
        insertRows($db, 'products', 'id,sku,name,is_published,updated_at', $products, 5);
        insertRows($db, 'product_categories', 'product_id,category_id', $associations, 2);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function seedCatalog(PDO $db, string $profile, int $seed): void
{
    [$p, $c] = PROFILES[$profile] ?? throw new InvalidArgumentException('Unknown profile');
    replaceCatalog($db, categoryRows($c, $seed), productRows($p, $seed), associationRows($p, $c, $seed));
}

function catalogDigest(): array
{
    $db = connection(false);
    // Single consistent snapshot for the revision, counts and logical content.
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->beginTransaction();
    $revisionCursor = $db->query('SELECT revision FROM catalog_revision WHERE id=1');
    $revision = $revisionCursor->fetchColumn();
    $revisionCursor->closeCursor();
    $queries = [
        'categories' => 'SELECT id,parent_id,name,slug,image_url,is_visible,sort_order FROM categories ORDER BY id',
        'products' => 'SELECT id,sku,name,is_published,updated_at FROM products ORDER BY id',
        'product_categories' => 'SELECT product_id,category_id FROM product_categories ORDER BY product_id,category_id',
    ];
    $hash = hash_init('sha256');
    $counts = [];
    foreach ($queries as $table => $query) {
        hash_update($hash, "$table\n");
        $count = 0;
        $cursor = $db->query($query);
        while ($row = $cursor->fetch(PDO::FETCH_NUM)) {
            hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
            $count++;
        }
        $cursor->closeCursor();
        $counts[$table] = $count;
    }
    $db->commit();
    return ['revision' => $revision, 'counts' => $counts, 'sha256' => hash_final($hash)];
}
