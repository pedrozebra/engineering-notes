<?php
declare(strict_types=1);

use EngineeringNotes\Navigation\Database;
use EngineeringNotes\Navigation\Tests\ReferenceMenu;
use EngineeringNotes\Navigation\Tests\RevisionHeader;

require __DIR__ . '/../vendor/autoload.php';

$mode = $argv[1] ?? '';
if (!in_array($mode, ['success', 'database-down'], true)) {
    fwrite(STDERR, "Usage: php tests/http-smoke.php success|database-down\n");
    exit(2);
}
function request(string $method, string $path): array
{
    $curl = curl_init('http://nginx' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60]);
    $raw = curl_exec($curl);
    if ($raw === false) {
        throw new RuntimeException('HTTP transport failed');
    }
    $length = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    return ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'headers' => substr($raw, 0, $length), 'body' => substr($raw, $length)];
}
$get = request('GET', '/api/v1/menu/runtime');
$post = request('POST', '/api/v1/menu/runtime');
$health = request('GET', '/health.json');
if ($post['status'] !== 405 || $post['body'] !== '{"error":"method_not_allowed"}' || $health['status'] !== 200) {
    throw new RuntimeException('Method or health behavior failed');
}
if ($mode === 'success') {
    $reference = ReferenceMenu::read(Database::connect());
    if ($get['status'] !== 200 || $get['body'] !== $reference['body']) {
        throw new RuntimeException('HTTP menu differs from independent reference');
    }
    RevisionHeader::assertMatches($get['headers'], $reference['revision']);
} elseif ($get['status'] !== 503 || $get['body'] !== '{"error":"menu_unavailable"}') {
    throw new RuntimeException('Database outage response was not controlled');
}
if (!str_contains($get['headers'], 'Content-Type: application/json; charset=utf-8')
    || !str_contains($get['headers'], 'Cache-Control: no-store')) {
    throw new RuntimeException('HTTP response headers failed');
}
echo json_encode(['mode' => $mode, 'get_status' => $get['status'], 'post_status' => $post['status'],
    'health_status' => $health['status'], 'body_bytes' => strlen($get['body']),
    'body_sha256' => hash('sha256', $get['body']), 'headers' => $get['headers']],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), PHP_EOL;
