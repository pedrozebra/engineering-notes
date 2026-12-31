<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

final readonly class MenuResult
{
    public function __construct(public string $body, public string $revision, public int $selectQueries)
    {
    }
}
