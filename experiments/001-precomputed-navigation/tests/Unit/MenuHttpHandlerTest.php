<?php
declare(strict_types=1);

namespace EngineeringNotes\Navigation\Tests\Unit;

use EngineeringNotes\Navigation\InvalidHierarchy;
use EngineeringNotes\Navigation\MenuHttpHandler;
use EngineeringNotes\Navigation\MenuResult;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MenuHttpHandlerTest extends TestCase
{
    public function testGetReturnsCanonicalBodyAndSeparateProvenance(): void
    {
        $response = (new MenuHttpHandler())->handle('GET', static fn () => new MenuResult('{"categories":[]}', '42', 3));
        self::assertSame(200, $response->status);
        self::assertSame('{"categories":[]}', $response->body);
        self::assertSame('application/json; charset=utf-8', $response->headers['Content-Type']);
        self::assertSame('42', $response->headers['X-Catalog-Revision']);
        self::assertSame('no-store', $response->headers['Cache-Control']);
    }

    public function testUnsupportedMethodDoesNotGenerate(): void
    {
        $response = (new MenuHttpHandler())->handle('POST', static fn () => throw new \LogicException('Must not connect'));
        self::assertSame(405, $response->status);
        self::assertSame('GET', $response->headers['Allow']);
        self::assertSame('{"error":"method_not_allowed"}', $response->body);
    }

    public static function failures(): iterable
    {
        yield 'database' => [new PDOException('private password and DSN'), 503];
        yield 'hierarchy' => [new InvalidHierarchy('private catalog details'), 500];
        yield 'unexpected' => [new \RuntimeException('private configuration'), 500];
    }

    #[DataProvider('failures')]
    public function testErrorsDoNotExposeExceptionDetails(\Throwable $error, int $status): void
    {
        $response = (new MenuHttpHandler())->handle('GET', static fn () => throw $error);
        self::assertSame($status, $response->status);
        self::assertSame('{"error":"menu_unavailable"}', $response->body);
        self::assertArrayNotHasKey('X-Catalog-Revision', $response->headers);
    }
}
