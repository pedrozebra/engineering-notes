<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Unit;

use EngineeringNotes\Navigation\Tests\DatasetProvenance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatasetProvenanceTest extends TestCase
{
    private static function metadata(): array
    {
        return ['profile' => 'small', 'seed' => 20270101, 'revision' => '5',
            'counts' => ['categories' => 100, 'products' => 10000, 'product_categories' => 12541],
            'sha256' => '25e1ff8e036e0f98bac9a44e482625b70ff30869f081eb0e36a2617850024d99'];
    }

    public function testMatchingGenerationMetadataAndRevisions(): void
    {
        $metadata = self::metadata();
        DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR))->assertCatalog($metadata, '5', '5');
        $this->addToAssertionCount(1);
    }

    public static function incorrectMetadata(): iterable
    {
        $metadata = self::metadata();
        foreach (['missing seed' => null, 'incorrect seed' => 42, 'string seed' => '20270101', 'negative seed' => -1] as $name => $seed) {
            yield $name => [array_replace($metadata, ['seed' => $seed])];
        }
        yield 'incorrect logical checksum' => [array_replace($metadata, ['sha256' => str_repeat('0', 64)])];
        yield 'incorrect counts' => [array_replace($metadata, ['counts' => ['categories' => 100, 'products' => 10000, 'product_categories' => 12540]])];
        yield 'unknown profile' => [array_replace($metadata, ['profile' => 'unknown'])];
        yield 'invalid revision' => [array_replace($metadata, ['revision' => '05'])];
    }

    #[DataProvider('incorrectMetadata')]
    public function testIncorrectProvenanceIsRejected(array $metadata): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR));
    }

    public static function changedCatalog(): iterable
    {
        $metadata = self::metadata();
        yield 'dataset revision changed' => [array_replace($metadata, ['revision' => '52']), ['5', '5']];
        yield 'runtime revision changed' => [$metadata, ['52', '5']];
        yield 'reference revision changed' => [$metadata, ['5', '52']];
        yield 'dataset content changed' => [array_replace($metadata, ['sha256' => str_repeat('f', 64)]), ['5', '5']];
        yield 'association counts changed' => [array_replace($metadata, ['counts' => ['categories' => 100, 'products' => 10000, 'product_categories' => 12542]]), ['5', '5']];
    }

    #[DataProvider('changedCatalog')]
    public function testCatalogOrDiagnosticRevisionMismatchIsRejected(array $actual, array $revisions): void
    {
        $provenance = DatasetProvenance::fromJson(json_encode(self::metadata(), JSON_THROW_ON_ERROR));
        $this->expectException(\RuntimeException::class);
        $provenance->assertCatalog($actual, ...$revisions);
    }

    public function testAlternateSeedRequiresItsOwnCountsAndChecksum(): void
    {
        $generated = DatasetProvenance::generatedDigest('small', 42);
        self::assertNotSame(self::metadata()['sha256'], $generated['sha256']);
        $metadata = ['profile' => 'small', 'seed' => 42, 'revision' => '9'] + $generated;
        DatasetProvenance::fromJson(json_encode($metadata, JSON_THROW_ON_ERROR))->assertCatalog($metadata, '9', '9');
        $this->addToAssertionCount(1);
    }

    public static function recordedProfiles(): iterable
    {
        $recorded = json_decode(file_get_contents(__DIR__ . '/../../docs/validation/m02/summary.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($recorded as $entry) {
            yield $entry['profile'] => [$entry['profile'], $entry['dataset']['counts'], $entry['dataset']['sha256']];
        }
    }

    #[DataProvider('recordedProfiles')]
    public function testGeneratedStreamMatchesPreviousDefaultSeedEvidence(string $profile, array $counts, string $sha256): void
    {
        self::assertSame(['counts' => $counts, 'sha256' => $sha256], DatasetProvenance::generatedDigest($profile, 20270101));
    }
}
