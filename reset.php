<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/src/GomokuGame.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
    exit;
}

$game = GomokuGame::newGame();
$_SESSION['gomoku'] = $game->toSession();

echo json_encode([
    'ok' => true,
    'board' => $game->getBoard(),
    'status' => $game->getStatus(),
]);
