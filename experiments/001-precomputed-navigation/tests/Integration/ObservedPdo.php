<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Integration;

use PDO;
use PDOStatement;

// Test-only observation/injection at the real PDO boundary; no production hooks.
final class ObservedPdo extends PDO
{
    public array $queries = [];
    public ?\Closure $afterRevision = null;
    public bool $failCategories = false;

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries[] = $query;
        if ($this->failCategories && str_starts_with($query, 'SELECT id,parent_id')) {
            return parent::query('SELECT * FROM deliberately_missing_m02_table');
        }
        $result = $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
        if (str_starts_with($query, 'SELECT revision') && $this->afterRevision !== null) {
            $callback = $this->afterRevision;
            $this->afterRevision = null;
            $callback();
        }
        return $result;
    }

    public static function connectObserved(): self
    {
        return new self('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
            getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
}
