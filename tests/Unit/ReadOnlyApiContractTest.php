<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadOnlyApiContractTest extends TestCase
{
    public static function responses(): iterable
    {
        $methodError = ['status' => 'error', 'message' => 'Método não permitido.'];

        yield 'health rejects POST' => ['health.php', 'POST', 405, $methodError];
        yield 'standings rejects POST' => ['api/tabela.php', 'POST', 405, $methodError];
        yield 'health without database' => [
            'health.php',
            'GET',
            503,
            ['status' => 'unavailable', 'database' => 'unavailable'],
        ];
        yield 'standings without database' => [
            'api/tabela.php',
            'GET',
            503,
            ['status' => 'unavailable', 'reason' => 'service_unavailable', 'data' => null],
        ];
    }

    #[DataProvider('responses')]
    public function testEndpointResponse(string $path, string $method, int $status, array $body): void
    {
        $entryPoint = dirname(__DIR__, 2) . '/public/' . $path;
        $script = <<<'PHP'
            putenv('DB_HOST');
            $_SERVER['REQUEST_METHOD'] = $argv[1];
            register_shutdown_function(static function (): void {
                echo "\n", http_response_code();
            });
            require $argv[2];
            PHP;

        $process = proc_open(
            [PHP_BINARY, '-r', $script, $method, $entryPoint],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        self::assertIsResource($process);

        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(0, proc_close($process), $errors);
        self::assertSame('', $errors);
        [$json, $actualStatus] = explode("\n", $output, 2);
        self::assertSame((string) $status, $actualStatus);
        self::assertSame($body, json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }
}
