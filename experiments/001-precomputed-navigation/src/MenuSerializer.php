<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

final class MenuSerializer
{
    public function serialize(array $categories): string
    {
        return json_encode(['categories' => $categories],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
