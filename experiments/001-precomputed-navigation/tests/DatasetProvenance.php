<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests;

require_once __DIR__ . '/../bin/catalog.php';

// Diagnostic-only validation of seed.php output; no runtime or schema changes.
final readonly class DatasetProvenance
{
    private function __construct(private array $metadata)
    {
    }

    public static function fromJson(string $json): self
    {
        $metadata = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($metadata) || !is_string($metadata['profile'] ?? null)
            || !isset(\PROFILES[$metadata['profile']])
            || !is_int($metadata['seed'] ?? null) || $metadata['seed'] < 0 || $metadata['seed'] > 999999999
            || !is_string($metadata['revision'] ?? null) || !preg_match('/^(0|[1-9][0-9]*)$/D', $metadata['revision'])
            || !is_array($metadata['counts'] ?? null) || count($metadata['counts']) !== 3
            || !is_string($metadata['sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $metadata['sha256'])) {
            throw new \InvalidArgumentException('Invalid generation metadata');
        }
        $generated = self::generatedDigest($metadata['profile'], $metadata['seed']);
        foreach ($generated['counts'] as $table => $count) {
            if (($metadata['counts'][$table] ?? null) !== $count) {
                throw new \InvalidArgumentException('Generation counts do not match profile/seed');
            }
        }
        if ($metadata['sha256'] !== $generated['sha256']) {
            throw new \InvalidArgumentException('Generation checksum does not match profile/seed');
        }
        return new self($metadata);
    }

    public function assertCatalog(array $actual, string ...$revisions): void
    {
        if (($actual['revision'] ?? null) !== $this->metadata['revision']
            || ($actual['sha256'] ?? null) !== $this->metadata['sha256']) {
            throw new \RuntimeException('Catalog revision/checksum differs from generation metadata');
        }
        foreach ($this->metadata['counts'] as $table => $count) {
            if (($actual['counts'][$table] ?? null) !== $count) {
                throw new \RuntimeException('Catalog counts differ from generation metadata');
            }
        }
        foreach ($revisions as $revision) {
            if ($revision !== $actual['revision']) {
                throw new \RuntimeException('Diagnostic revision differs from dataset revision');
            }
        }
    }

    public function collect(callable $read): array
    {
        $this->assertCatalog(\catalogDigest());
        $report = $read();
        // The final snapshot brackets every diagnostic phase, including plans.
        $dataset = \catalogDigest();
        $this->assertCatalog($dataset, $report['revision'], $report['reference_revision']);
        return ['profile' => $this->metadata['profile'], 'seed' => $this->metadata['seed'],
            'dataset' => $dataset] + $report;
    }

    public static function generatedDigest(string $profile, int $seed): array
    {
        [$products, $categories] = \PROFILES[$profile];
        $hash = hash_init('sha256');
        $counts = [];
        $rows = [
            'categories' => \categoryRows($categories, $seed),
            'products' => \productRows($products, $seed),
            'product_categories' => self::orderedAssociations($products, $categories, $seed),
        ];
        foreach ($rows as $table => $stream) {
            hash_update($hash, "$table\n");
            $counts[$table] = 0;
            foreach ($stream as $row) {
                // Match catalogDigest's PDO-stringified logical stream.
                $row = array_map(static fn ($value) => $value === null ? null : (string) $value, $row);
                hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
                $counts[$table]++;
            }
        }
        return ['counts' => $counts, 'sha256' => hash_final($hash)];
    }

    private static function orderedAssociations(int $products, int $categories, int $seed): \Generator
    {
        $pending = [];
        $product = null;
        foreach (\associationRows($products, $categories, $seed) as $row) {
            if ($product !== $row[0]) {
                usort($pending, static fn (array $a, array $b): int => $a[1] <=> $b[1]);
                yield from $pending;
                $pending = [];
                $product = $row[0];
            }
            $pending[] = $row;
        }
        usort($pending, static fn (array $a, array $b): int => $a[1] <=> $b[1]);
        yield from $pending;
    }
}
