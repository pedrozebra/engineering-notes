<?php
declare(strict_types=1);
require __DIR__ . '/catalog.php';

if ($argc < 2 || $argc > 3 || !isset(PROFILES[$argv[1]])
    || (isset($argv[2]) && !preg_match('/^[0-9]{1,9}$/D', $argv[2]))) {
    fwrite(STDERR, "Usage: php bin/seed.php small|medium|large [seed: 0-999999999]\n");
    exit(2);
}
$seed = isset($argv[2]) ? (int) $argv[2] : SEED;
seedCatalog(connection(), $argv[1], $seed);
echo json_encode(['profile' => $argv[1], 'seed' => $seed] + catalogDigest(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
