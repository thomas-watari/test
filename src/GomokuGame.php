<?php
declare(strict_types=1);

final class GomokuGame
{
    public const SIZE = 15;
    public const EMPTY = 0;
    public const PLAYER = 1;
    public const AI = 2;

    private const DIRECTIONS = [
        [0, 1],
        [1, 0],
        [1, 1],
        [1, -1],
    ];

    /** @var array<int, array<int, int>> */
    private array $board;
    private string $status = 'playing';
    private ?array $lastAiMove = null;

    private function __construct()
    {
    }

    public static function newGame(): self
    {
        $game = new self();
        $game->board = array_fill(0, self::SIZE, array_fill(0, self::SIZE, self::EMPTY));
        $game->status = 'playing';
        $game->lastAiMove = null;
        return $game;
    }

    /** @param array<string, mixed> $state */
    public static function fromSession(array $state): self
    {
        $game = new self();
        $game->board = $state['board'];
        $game->status = $state['status'];
        $game->lastAiMove = $state['lastAiMove'] ?? null;
        return $game;
    }

    /** @return array<string, mixed> */
    public function toSession(): array
    {
        return [
            'board' => $this->board,
            'status' => $this->status,
            'lastAiMove' => $this->lastAiMove,
        ];
    }

    /** @return array<int, array<int, int>> */
    public function getBoard(): array
    {
        return $this->board;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getLastAiMove(): ?array
    {
        return $this->lastAiMove;
    }

    public function playerMove(int $row, int $col): bool
    {
        if ($this->status !== 'playing') {
            return false;
        }
        if (!$this->isInBounds($row, $col) || $this->board[$row][$col] !== self::EMPTY) {
            return false;
        }

        $this->board[$row][$col] = self::PLAYER;

        if ($this->checkWin($row, $col, self::PLAYER)) {
            $this->status = 'player_win';
            return true;
        }
        if ($this->isBoardFull()) {
            $this->status = 'draw';
            return true;
        }

        $this->aiMove();

        return true;
    }

    private function aiMove(): void
    {
        $best = $this->pickBestMove();
        if ($best === null) {
            $this->status = 'draw';
            return;
        }

        [$row, $col] = $best;
        $this->board[$row][$col] = self::AI;
        $this->lastAiMove = ['row' => $row, 'col' => $col];

        if ($this->checkWin($row, $col, self::AI)) {
            $this->status = 'ai_win';
            return;
        }
        if ($this->isBoardFull()) {
            $this->status = 'draw';
        }
    }

    /** @return array{0:int,1:int}|null */
    private function pickBestMove(): ?array
    {
        $candidates = $this->candidateCells();
        if (empty($candidates)) {
            return null;
        }

        $center = intdiv(self::SIZE, 2);
        $bestScore = null;
        $bestCell = null;

        foreach ($candidates as [$row, $col]) {
            $offense = $this->evaluateCell($row, $col, self::AI);
            $defense = $this->evaluateCell($row, $col, self::PLAYER);
            $distance = abs($row - $center) + abs($col - $center);
            $score = ($offense + (int)round($defense * 0.9)) * 1000 - $distance;

            if ($bestScore === null || $score > $bestScore) {
                $bestScore = $score;
                $bestCell = [$row, $col];
            }
        }

        return $bestCell;
    }

    /** @return array<int, array{0:int,1:int}> */
    private function candidateCells(): array
    {
        $hasStone = false;
        $candidates = [];
        $seen = [];

        for ($r = 0; $r < self::SIZE; $r++) {
            for ($c = 0; $c < self::SIZE; $c++) {
                if ($this->board[$r][$c] === self::EMPTY) {
                    continue;
                }
                $hasStone = true;
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $nr = $r + $dr;
                        $nc = $c + $dc;
                        if (!$this->isInBounds($nr, $nc) || $this->board[$nr][$nc] !== self::EMPTY) {
                            continue;
                        }
                        $key = $nr . '_' . $nc;
                        if (!isset($seen[$key])) {
                            $seen[$key] = true;
                            $candidates[] = [$nr, $nc];
                        }
                    }
                }
            }
        }

        if (!$hasStone) {
            $center = intdiv(self::SIZE, 2);
            return [[$center, $center]];
        }

        return $candidates;
    }

    private function evaluateCell(int $row, int $col, int $player): int
    {
        $total = 0;
        foreach (self::DIRECTIONS as [$dr, $dc]) {
            $total += $this->lineScore($row, $col, $dr, $dc, $player);
        }
        return $total;
    }

    private function lineScore(int $row, int $col, int $dr, int $dc, int $player): int
    {
        $count = 1;
        $openEnds = 0;

        $r = $row + $dr;
        $c = $col + $dc;
        while ($this->isInBounds($r, $c) && $this->board[$r][$c] === $player) {
            $count++;
            $r += $dr;
            $c += $dc;
        }
        if ($this->isInBounds($r, $c) && $this->board[$r][$c] === self::EMPTY) {
            $openEnds++;
        }

        $r = $row - $dr;
        $c = $col - $dc;
        while ($this->isInBounds($r, $c) && $this->board[$r][$c] === $player) {
            $count++;
            $r -= $dr;
            $c -= $dc;
        }
        if ($this->isInBounds($r, $c) && $this->board[$r][$c] === self::EMPTY) {
            $openEnds++;
        }

        return $this->scoreForPattern($count, $openEnds);
    }

    private function scoreForPattern(int $count, int $openEnds): int
    {
        if ($count >= 5) {
            return 100000;
        }

        return match (true) {
            $count === 4 && $openEnds >= 1 => 10000,
            $count === 4 => 1000,
            $count === 3 && $openEnds === 2 => 1000,
            $count === 3 && $openEnds === 1 => 200,
            $count === 2 && $openEnds === 2 => 100,
            $count === 2 && $openEnds === 1 => 20,
            $count === 1 && $openEnds === 2 => 10,
            default => 1,
        };
    }

    private function checkWin(int $row, int $col, int $player): bool
    {
        foreach (self::DIRECTIONS as [$dr, $dc]) {
            $count = 1;

            $r = $row + $dr;
            $c = $col + $dc;
            while ($this->isInBounds($r, $c) && $this->board[$r][$c] === $player) {
                $count++;
                $r += $dr;
                $c += $dc;
            }

            $r = $row - $dr;
            $c = $col - $dc;
            while ($this->isInBounds($r, $c) && $this->board[$r][$c] === $player) {
                $count++;
                $r -= $dr;
                $c -= $dc;
            }

            if ($count >= 5) {
                return true;
            }
        }

        return false;
    }

    private function isBoardFull(): bool
    {
        foreach ($this->board as $row) {
            if (in_array(self::EMPTY, $row, true)) {
                return false;
            }
        }
        return true;
    }

    private function isInBounds(int $row, int $col): bool
    {
        return $row >= 0 && $row < self::SIZE && $col >= 0 && $col < self::SIZE;
    }
}
