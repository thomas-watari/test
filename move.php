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

$input = json_decode((string)file_get_contents('php://input'), true);
$row = isset($input['row']) ? (int)$input['row'] : -1;
$col = isset($input['col']) ? (int)$input['col'] : -1;

if (!isset($_SESSION['gomoku'])) {
    $_SESSION['gomoku'] = GomokuGame::newGame()->toSession();
}

$game = GomokuGame::fromSession($_SESSION['gomoku']);
$ok = $game->playerMove($row, $col);
$_SESSION['gomoku'] = $game->toSession();

echo json_encode([
    'ok' => $ok,
    'board' => $game->getBoard(),
    'status' => $game->getStatus(),
    'lastAiMove' => $game->getLastAiMove(),
]);
