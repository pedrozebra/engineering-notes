<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

final class MenuBuilder
{
    private array $byId = [];
    private array $children = [];

    public function __construct(array $categories)
    {
        foreach ($categories as $category) {
            $id = $category['id'];
            if ($id < 1 || isset($this->byId[$id])) {
                throw new InvalidHierarchy('Category IDs must be positive and unique');
            }
            $this->byId[$id] = $category;
        }
        // Inspect every node, including unreachable/hidden branches. At most five
        // parent steps are needed to reject a path outside the four-level contract.
        foreach ($this->byId as $id => $category) {
            $seen = [];
            $cursor = $id;
            while ($cursor !== null) {
                if (!isset($this->byId[$cursor])) {
                    throw new InvalidHierarchy('Missing parent');
                }
                if (isset($seen[$cursor])) {
                    throw new InvalidHierarchy('Cycle or self-parenting');
                }
                $seen[$cursor] = true;
                if (count($seen) > 4) {
                    throw new InvalidHierarchy('Maximum hierarchy depth is four');
                }
                $cursor = $this->byId[$cursor]['parent_id'];
            }
            $this->children[$category['parent_id'] ?? 0][] = $id;
        }
        foreach ($this->children as &$siblings) {
            usort($siblings, fn (int $a, int $b): int =>
                [$this->byId[$a]['sort_order'], $a] <=> [$this->byId[$b]['sort_order'], $b]);
        }
        unset($siblings);
    }

    public function build(array $counts): array
    {
        return $this->branch(0, $counts);
    }

    private function branch(int $parent, array $counts): array
    {
        $nodes = [];
        foreach ($this->children[$parent] ?? [] as $id) {
            $category = $this->byId[$id];
            if (!$category['is_visible'] || ($counts[$id] ?? 0) === 0) {
                continue;
            }
            $nodes[] = [
                'id' => $id,
                'name' => $category['name'],
                'slug' => $category['slug'],
                'imageUrl' => $category['image_url'],
                'productCount' => $counts[$id],
                'children' => $this->branch($id, $counts),
            ];
        }
        return $nodes;
    }
}
