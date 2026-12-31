<?php
declare(strict_types=1);

use EngineeringNotes\Navigation\CatalogRepository;
use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\MenuBuilder;
use EngineeringNotes\Navigation\MenuSerializer;
use EngineeringNotes\Navigation\RuntimeMenuProvider;
use EngineeringNotes\Navigation\Tests\ReferenceMenu;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/catalog.php';

if ($argc < 2 || $argc > 3 || !isset(PROFILES[$argv[1]]) || ($argc === 3 && $argv[2] !== '--plans')) {
    fwrite(STDERR, "Usage: php bin/diagnose-runtime.php small|medium|large [--plans]\n");
    exit(2);
}
$profile = $argv[1];
$db = Database::connect();
$beforeSelects = (int) $db->query("SHOW SESSION STATUS LIKE 'Com_select'")->fetch()['Value'];
memory_reset_peak_usage();
$start = hrtime(true);
$result = (new RuntimeMenuProvider(new CatalogRepository($db)))->generate();
$milliseconds = (hrtime(true) - $start) / 1e6;
$peak = memory_get_peak_usage(true);
$afterSelects = (int) $db->query("SHOW SESSION STATUS LIKE 'Com_select'")->fetch()['Value'];
$reference = ReferenceMenu::read(Database::connect());
if ($reference['body'] !== $result->body || $reference['revision'] !== $result->revision
    || $result->selectQueries !== 3 || $afterSelects - $beforeSelects !== 3) {
    throw new RuntimeException('Runtime/reference content, provenance or query-count mismatch');
}
$dataset = catalogDigest();
[$products, $categories] = PROFILES[$profile];
if ($dataset['counts']['products'] !== $products || $dataset['counts']['categories'] !== $categories) {
    throw new RuntimeException('Dataset does not match profile label');
}
$alternative = file_get_contents(__DIR__ . '/../database/alternative-counts.sql');
$alternativeCounts = [];
foreach ($db->query($alternative) as $row) {
    $alternativeCounts[(int) $row['ancestor_id']] = (int) $row['product_count'];
}
$altBody = (new MenuSerializer())->serialize((new MenuBuilder((new CatalogRepository($db))->categories()))->build($alternativeCounts));
if ($altBody !== $result->body) {
    throw new RuntimeException('Alternative SQL is not functionally equivalent');
}
$report = [
    'profile' => $profile, 'seed' => SEED, 'dataset' => $dataset,
    'revision' => $result->revision, 'menu_sha256' => hash('sha256', $result->body),
    'menu_bytes' => strlen($result->body), 'reference_byte_equivalent' => true,
    'alternative_sql_byte_equivalent' => true, 'select_queries' => $result->selectQueries,
    'mysql_com_select_delta' => $afterSelects - $beforeSelects,
    'preliminary_cli_generation_ms' => $milliseconds, 'php_peak_allocated_bytes' => $peak,
    'memory_limit' => ini_get('memory_limit'),
];
if ($argc === 3) {
    foreach (['selected' => CatalogRepository::countsSql(), 'alternative' => $alternative] as $name => $sql) {
        $report[$name . '_explain'] = json_decode($db->query('EXPLAIN FORMAT=JSON ' . $sql)->fetchColumn(), true, flags: JSON_THROW_ON_ERROR);
        $report[$name . '_analyze'] = $db->query('EXPLAIN ANALYZE FORMAT=TREE ' . $sql)->fetchColumn();
    }
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
