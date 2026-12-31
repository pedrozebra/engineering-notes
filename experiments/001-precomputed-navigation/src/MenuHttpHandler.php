<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation;

use PDOException;
use Throwable;

final class MenuHttpHandler
{
    public function handle(string $method, callable $generate): HttpResponse
    {
        $headers = ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'];
        if ($method !== 'GET') {
            return new HttpResponse(405, $headers + ['Allow' => 'GET'], '{"error":"method_not_allowed"}');
        }
        try {
            $result = $generate();
            return new HttpResponse(200, $headers + ['X-Catalog-Revision' => $result->revision], $result->body);
        } catch (Throwable $e) {
            // Neither credentials, SQL text nor exception messages reach clients/logs.
            error_log('Runtime menu generation failed: ' . $e::class);
            return new HttpResponse($e instanceof PDOException ? 503 : 500,
                $headers, '{"error":"menu_unavailable"}');
        }
    }
}
