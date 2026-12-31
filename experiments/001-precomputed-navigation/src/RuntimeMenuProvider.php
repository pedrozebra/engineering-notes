<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

final class RuntimeMenuProvider implements MenuProviderInterface
{
    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly MenuSerializer $serializer = new MenuSerializer(),
    ) {
    }

    public function generate(): MenuResult
    {
        $before = $this->catalog->selectCount();
        [$revision, $nodes] = $this->catalog->snapshot(static function (CatalogRepository $catalog): array {
            $revision = $catalog->revision();
            // Validate every category before executing the recursive aggregation.
            $builder = new MenuBuilder($catalog->categories());
            return [$revision, $builder->build($catalog->counts())];
        });
        return new MenuResult($this->serializer->serialize($nodes), $revision,
            $this->catalog->selectCount() - $before);
    }
}
