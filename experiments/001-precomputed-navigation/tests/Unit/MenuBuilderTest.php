<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Unit;

use EngineeringNotes\Navigation\InvalidHierarchy;
use EngineeringNotes\Navigation\MenuBuilder;
use EngineeringNotes\Navigation\MenuSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MenuBuilderTest extends TestCase
{
    private static function category(int $id, ?int $parent = null, bool $visible = true, int $order = 0): array
    {
        return ['id' => $id, 'parent_id' => $parent, 'name' => "Category $id", 'slug' => "category-$id",
            'image_url' => null, 'is_visible' => $visible, 'sort_order' => $order];
    }

    public function testEmptyCatalog(): void
    {
        self::assertSame('{"categories":[]}', (new MenuSerializer())->serialize((new MenuBuilder([]))->build([])));
    }

    public function testSortingAndPruningPreserveAncestors(): void
    {
        $rows = [self::category(7), self::category(3), self::category(4, 3),
            self::category(2, 3), self::category(8, 3, true, 1), self::category(9)];
        $nodes = (new MenuBuilder($rows))->build([3 => 2, 2 => 1, 4 => 1, 7 => 1, 8 => 1]);
        self::assertSame([3, 7], array_column($nodes, 'id'));
        self::assertSame([2, 4, 8], array_column($nodes[0]['children'], 'id'));
        self::assertNull($nodes[0]['imageUrl']);
        self::assertSame(2, $nodes[0]['productCount']);
    }

    public function testHiddenAncestorSuppressesWholeSubtree(): void
    {
        $nodes = (new MenuBuilder([self::category(1, null, false), self::category(2, 1)]))->build([1 => 1, 2 => 1]);
        self::assertSame([], $nodes);
    }

    public function testFourLevels(): void
    {
        $nodes = (new MenuBuilder([self::category(1), self::category(2, 1), self::category(3, 2), self::category(4, 3)]))
            ->build([1 => 1, 2 => 1, 3 => 1, 4 => 1]);
        self::assertSame(4, $nodes[0]['children'][0]['children'][0]['children'][0]['id']);
    }

    public function testCanonicalBytesAndNoNewline(): void
    {
        $category = self::category(1);
        $category['name'] = 'Caffè';
        $category['image_url'] = '/images/one.webp';
        $actual = (new MenuSerializer())->serialize((new MenuBuilder([$category]))->build([1 => 2]));
        self::assertSame('{"categories":[{"id":1,"name":"Caffè","slug":"category-1","imageUrl":"/images/one.webp","productCount":2,"children":[]}]}', $actual);
    }

    public static function invalidHierarchies(): iterable
    {
        yield 'self parent' => [[self::category(1, 1)]];
        yield 'cycle without roots' => [[self::category(1, 2), self::category(2, 1)]];
        yield 'missing parent' => [[self::category(1, 99)]];
        yield 'excessive depth' => [[self::category(1), self::category(2, 1), self::category(3, 2), self::category(4, 3), self::category(5, 4)]];
        yield 'invalid hidden branch' => [[self::category(1, null, false), self::category(2, 9, false)]];
        yield 'duplicate ID' => [[self::category(1), self::category(1)]];
        yield 'nonpositive ID' => [[self::category(0)]];
    }

    #[DataProvider('invalidHierarchies')]
    public function testInvalidHierarchyIsRejected(array $categories): void
    {
        $this->expectException(InvalidHierarchy::class);
        new MenuBuilder($categories);
    }
}
