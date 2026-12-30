<?php
declare(strict_types=1);
require __DIR__ . '/../bin/catalog.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: $message\n";
}

function rejects(PDO $db, string $sql, string $message, string $sqlState = '23000', ?int $driverCode = null): void
{
    try {
        $db->exec($sql);
    } catch (PDOException $e) {
        check($e->getCode() === $sqlState && ($driverCode === null || (int) ($e->errorInfo[1] ?? 0) === $driverCode), $message);
        return;
    }
    throw new RuntimeException("Unexpected success: $message");
}

// Pure generation tests, no menu algorithm (M02).
foreach (PROFILES as $profile => [$p, $c]) {
    $rows = iterator_to_array(categoryRows($c, SEED), false);
    check(count($rows) === $c && $rows === iterator_to_array(categoryRows($c, SEED), false), "$profile category repeatability");
    $depths = [];
    foreach ($rows as [$id, $parent]) {
        $depths[$id] = $parent === null ? 1 : $depths[$parent] + 1;
    }
    check(max($depths) === 4, "$profile hierarchy depth");
}
$first = iterator_to_array(associationRows(100, 100, SEED), false);
check($first === iterator_to_array(associationRows(100, 100, SEED), false), 'association repeatability');
check(count($first) === count(array_unique(array_map(static fn ($row) => implode(':', $row), $first))), 'unique associations');
check(max(array_column($first, 1)) <= 90, 'reserved leaves have no direct assignments');

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
$expected = trim(file_get_contents(__DIR__ . '/fixtures/expected-menu.json'));
$decoded = json_decode($expected, true, flags: JSON_THROW_ON_ERROR);
check(json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) === $expected, 'canonical fixture encoding');
check($decoded['categories'][0]['productCount'] === 3, 'manual root count expectation');

if (in_array('--pure', $argv, true)) {
    exit(0);
}
$db = connection();
replaceCatalog($db, $fixture['categories'], $fixture['products'], $fixture['associations']);
$fixtureDigest = catalogDigest();
check($fixtureDigest['counts'] === ['categories' => 11, 'products' => 7, 'product_categories' => 8], 'manual fixture database counts');
rejects($db, "INSERT INTO categories(id,parent_id,name,slug,is_visible,sort_order) VALUES (99,NULL,'Duplicate','electronics',1,0)", 'root slug uniqueness');
rejects($db, "INSERT INTO categories(id,parent_id,name,slug,is_visible,sort_order) VALUES (99,1,'Duplicate','phones',1,0)", 'sibling slug uniqueness');
rejects($db, "INSERT INTO categories(id,parent_id,name,slug,is_visible,sort_order) VALUES (0,NULL,'Zero','zero',1,0)", 'category ID must be positive', 'HY000', 3819);
rejects($db, "INSERT INTO products(id,sku,name,is_published,updated_at) VALUES (0,'ZERO-ID','Zero',1,'2027-01-01 00:00:00')", 'product ID must be positive', 'HY000', 3819);
rejects($db, 'INSERT INTO product_categories VALUES (1,1)', 'duplicate association');
rejects($db, 'INSERT INTO product_categories VALUES (999,1)', 'product foreign key');
replaceCatalog($db, $fixture['categories'], $fixture['products'], $fixture['associations']);
check(catalogDigest()['sha256'] === $fixtureDigest['sha256'], 'fixture digest repeatability');

$profile = getenv('TEST_PROFILE') ?: 'small';
seedCatalog($db, $profile, SEED);
$a = catalogDigest();
seedCatalog($db, $profile, SEED);
$b = catalogDigest();
[$p, $c] = PROFILES[$profile];
check($a['counts']['products'] === $p && $a['counts']['categories'] === $c, 'dataset cardinality');
check($a['counts']['product_categories'] >= $p && $a['counts']['product_categories'] <= $p * 2, 'association cardinality');
check($a['sha256'] === $b['sha256'] && $a['counts'] === $b['counts'], 'database logical digest repeatability');
check((int) $b['revision'] === (int) $a['revision'] + 1, 'revision advances separately from content hash');
echo json_encode($b, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
