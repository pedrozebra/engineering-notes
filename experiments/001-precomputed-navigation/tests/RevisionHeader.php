<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests;

final class RevisionHeader
{
    public static function assertMatches(string $headers, string $expected): void
    {
        $values = [];
        $previousWasRevision = false;
        foreach (preg_split('/\r\n|\n|\r/', $headers) as $line) {
            if ($previousWasRevision && preg_match('/^[ \t]/', $line)) {
                throw new \RuntimeException('Ambiguous folded revision header');
            }
            $previousWasRevision = false;
            if (!str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = explode(':', $line, 2);
            if (strcasecmp(trim($name), 'X-Catalog-Revision') === 0) {
                if ($name !== trim($name)) {
                    throw new \RuntimeException('Malformed revision header name');
                }
                $previousWasRevision = true;
                $values[] = trim($value, " \t");
            }
        }
        if (count($values) !== 1 || $values[0] !== $expected) {
            throw new \RuntimeException('Missing, duplicate or incorrect revision header');
        }
    }
}
