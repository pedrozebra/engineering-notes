<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

final readonly class HttpResponse
{
    public function __construct(public int $status, public array $headers, public string $body)
    {
    }
}
