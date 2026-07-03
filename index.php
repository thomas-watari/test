<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/src/GomokuGame.php';

if (!isset($_SESSION['gomoku'])) {
    $_SESSION['gomoku'] = GomokuGame::newGame()->toSession();
}

$game = GomokuGame::fromSession($_SESSION['gomoku']);
$board = $game->getBoard();
$status = $game->getStatus();
$size = GomokuGame::SIZE;

$statusLabels = [
    'player_win' => 'あなたの勝ちです！',
    'ai_win' => 'コンピュータの勝ちです。',
    'draw' => '引き分けです。',
    'playing' => 'あなたの番です（黒番）',
];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>五目並べ</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
<h1>五目並べ</h1>
<p id="status-message" class="status status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
<?= htmlspecialchars($statusLabels[$status] ?? '', ENT_QUOTES, 'UTF-8') ?>
</p>

<div id="board" class="board" data-size="<?= $size ?>" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
<?php for ($r = 0; $r < $size; $r++): ?>
<?php for ($c = 0; $c < $size; $c++): ?>
<?php $v = $board[$r][$c]; ?>
<div class="cell<?= $v === 1 ? ' stone-black' : ($v === 2 ? ' stone-white' : '') ?>" data-row="<?= $r ?>" data-col="<?= $c ?>"></div>
<?php endfor; ?>
<?php endfor; ?>
</div>

<button id="reset-button" type="button">新しく対局する</button>
<p class="note">あなたが黒番で先手です。石を置きたいマスをクリックしてください。</p>
</div>
<script src="assets/app.js"></script>
</body>
</html>
