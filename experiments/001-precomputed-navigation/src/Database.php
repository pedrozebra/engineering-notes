<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $values = [];
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $name) {
            $value = getenv($name);
            if ($value === false || $value === '') {
                throw new RuntimeException('Database configuration is incomplete');
            }
            $values[$name] = $value;
        }
        return new PDO(
            "mysql:host={$values['DB_HOST']};dbname={$values['DB_NAME']};charset=utf8mb4",
            $values['DB_USER'], $values['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
        );
    }
}
