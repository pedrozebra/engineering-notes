<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

interface MenuProviderInterface
{
    public function generate(): MenuResult;
}
