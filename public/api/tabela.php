<?php

declare(strict_types=1);

use App\\Database;
use App\\Repositories\\TemporadaRepository;
use App\\Services\\StandingsService;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['status' => 'error', 'message' => 'Método não permitido.']);
    exit;
}

try {
    $pdo = (new Database())->getConnection();
    $temporada = (new TemporadaRepository($pdo))->findActiveByCompetitionCode('BSA');

    if ($temporada === null) {
        http_response_code(503);
        echo json_encode(['status' => 'unavailable', 'reason' => 'season_not_found', 'data' => null]);
        exit;
    }

    $tabela = (new StandingsService($pdo))->getStandingsByTemporada((int) $temporada['id']);
    if ($tabela === []) {
        http_response_code(503);
        echo json_encode([
            'status' => 'unavailable',
            'reason' => 'standings_not_loaded',
            'temporada' => ['id' => (int) $temporada['id'], 'ano' => (int) $temporada['ano']],
            'data' => [],
        ]);
        exit;
    }

    http_response_code(200);
    echo json_encode([
        'status' => 'ok',
        'temporada' => ['id' => (int) $temporada['id'], 'ano' => (int) $temporada['ano']],
        'data' => $tabela,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable) {
    http_response_code(503);
    echo json_encode(['status' => 'unavailable', 'reason' => 'service_unavailable', 'data' => null]);
}
