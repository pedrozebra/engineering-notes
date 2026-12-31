<?php
declare(strict_types=1);

use EngineeringNotes\Navigation\CatalogRepository;
use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\MenuHttpHandler;
use EngineeringNotes\Navigation\RuntimeMenuProvider;

require __DIR__ . '/../vendor/autoload.php';

$response = (new MenuHttpHandler())->handle($_SERVER['REQUEST_METHOD'], static fn () =>
    (new RuntimeMenuProvider(new CatalogRepository(Database::connect())))->generate());
http_response_code($response->status);
foreach ($response->headers as $name => $value) {
    header("$name: $value");
}
echo $response->body;
