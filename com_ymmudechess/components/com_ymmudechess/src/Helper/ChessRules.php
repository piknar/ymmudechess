<?php

namespace Ymmude\Component\Chess\Site\Helper;

\defined('_JEXEC') or die;

/** Compact server-side chess rules engine. */
final class ChessRules
{
    public const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

    private static function normalizeFen(string $fen): string
    {
        return strtolower($fen) === 'startpos' ? self::START_FEN : $fen;
    }

    public static function squareIndex(string $sq): int
    {
        return (ord($sq[0]) - 97) + (((int) $sq[1] - 1) * 8);
    }

    public static function algebraic(int $idx): string
    {
        return chr(97 + ($idx % 8)) . (intdiv($idx, 8) + 1);
    }

    public static function parseFen(string $fen): array
    {
        $fen = self::normalizeFen($fen);
        $parts = explode(' ', trim($fen));
        $board = array_fill(0, 64, null);
        $rank = 7;
        $file = 0;

        foreach (str_split($parts[0]) as $ch) {
            if ($ch === '/') {
                $rank--;
                $file = 0;
                continue;
            }

            if (ctype_digit($ch)) {
                $file += (int) $ch;
                continue;
            }

            $board[$rank * 8 + $file] = $ch;
            $file++;
        }

        return [
            'board' => $board,
            'turn' => $parts[1] ?? 'w',
            'castling' => $parts[2] ?? '-',
            'ep' => (isset($parts[3]) && $parts[3] !== '-') ? $parts[3] : null,
            'halfmove' => isset($parts[4]) ? (int) $parts[4] : 0,
            'fullmove' => isset($parts[5]) ? (int) $parts[5] : 1,
        ];
    }

    public static function fenFrom(array $state): string
    {
        $fen = '';

        for ($rank = 7; $rank >= 0; $rank--) {
            $empty = 0;

            for ($file = 0; $file < 8; $file++) {
                $piece = $state['board'][$rank * 8 + $file];

                if ($piece === null) {
                    $empty++;
                    continue;
                }

                if ($empty > 0) {
                    $fen .= $empty;
                    $empty = 0;
                }

                $fen .= $piece;
            }

            if ($empty > 0) {
                $fen .= $empty;
            }

            if ($rank > 0) {
                $fen .= '/';
            }
        }

        $castling = $state['castling'] !== '' ? $state['castling'] : '-';
        $fen .= ' ' . $state['turn'];
        $fen .= ' ' . $castling;
        $fen .= ' ' . ($state['ep'] ?? '-');
        $fen .= ' ' . $state['halfmove'];
        $fen .= ' ' . $state['fullmove'];

        return $fen;
    }

    private static function color(string $piece): string
    {
        return ctype_upper($piece) ? 'w' : 'b';
    }

    private static function kind(string $piece): string
    {
        return strtolower($piece);
    }

    private static function findKing(array $board, string $color): ?int
    {
        $king = $color === 'w' ? 'K' : 'k';
        $idx = array_search($king, $board, true);

        return $idx === false ? null : $idx;
    }

    private static function onBoard(int $rank, int $file): bool
    {
        return $rank >= 0 && $rank < 8 && $file >= 0 && $file < 8;
    }

    private static function isAttacked(array $board, int $square, string $by): bool
    {
        $rank = intdiv($square, 8);
        $file = $square % 8;

        $knightMoves = [[1,2],[2,1],[2,-1],[1,-2],[-1,-2],[-2,-1],[-2,1],[-1,2]];

        foreach ($knightMoves as $offset) {
            $dr = $offset[0];
            $df = $offset[1];

            if (!self::onBoard($rank + $dr, $file + $df)) {
                continue;
            }

            $piece = $board[($rank + $dr) * 8 + ($file + $df)];

            if ($piece !== null && self::kind($piece) === 'n' && self::color($piece) === $by) {
                return true;
            }
        }

        for ($dr = -1; $dr <= 1; $dr++) {
            for ($df = -1; $df <= 1; $df++) {
                if ($dr === 0 && $df === 0) {
                    continue;
                }

                if (!self::onBoard($rank + $dr, $file + $df)) {
                    continue;
                }

                $piece = $board[($rank + $dr) * 8 + ($file + $df)];

                if ($piece !== null && self::kind($piece) === 'k' && self::color($piece) === $by) {
                    return true;
                }
            }
        }

        $pawnRank = $by === 'w' ? $rank - 1 : $rank + 1;
        $pawnChar = $by === 'w' ? 'P' : 'p';

        foreach ([-1, 1] as $df) {
            if (!self::onBoard($pawnRank, $file + $df)) {
                continue;
            }

            if ($board[$pawnRank * 8 + ($file + $df)] === $pawnChar) {
                return true;
            }
        }

        $orthogonal = [[1,0],[-1,0],[0,1],[0,-1]];
        $diagonal = [[1,1],[1,-1],[-1,1],[-1,-1]];

        foreach ($orthogonal as $offset) {
            $r = $rank + $offset[0];
            $f = $file + $offset[1];

            while (self::onBoard($r, $f)) {
                $piece = $board[$r * 8 + $f];

                if ($piece === null) {
                    $r += $offset[0];
                    $f += $offset[1];
                    continue;
                }

                if (self::color($piece) === $by && (self::kind($piece) === 'r' || self::kind($piece) === 'q')) {
                    return true;
                }

                break;
            }
        }

        foreach ($diagonal as $offset) {
            $r = $rank + $offset[0];
            $f = $file + $offset[1];

            while (self::onBoard($r, $f)) {
                $piece = $board[$r * 8 + $f];

                if ($piece === null) {
                    $r += $offset[0];
                    $f += $offset[1];
                    continue;
                }

                if (self::color($piece) === $by && (self::kind($piece) === 'b' || self::kind($piece) === 'q')) {
                    return true;
                }

                break;
            }
        }

        return false;
    }

    private static function inCheck(array $board, string $color): bool
    {
        $king = self::findKing($board, $color);

        if ($king === null) {
            return false;
        }

        $opp = $color === 'w' ? 'b' : 'w';

        return self::isAttacked($board, $king, $opp);
    }

    private static function pseudoMoves(array $state, string $color): array
    {
        $board = $state['board'];
        $moves = [];
        $dir = $color === 'w' ? 1 : -1;
        $startRank = $color === 'w' ? 1 : 6;
        $promoRank = $color === 'w' ? 7 : 0;
        $opp = $color === 'w' ? 'b' : 'w';

        for ($idx = 0; $idx < 64; $idx++) {
            $piece = $board[$idx];

            if ($piece === null || self::color($piece) !== $color) {
                continue;
            }

            $rank = intdiv($idx, 8);
            $file = $idx % 8;
            $kind = self::kind($piece);

            if ($kind === 'p') {
                $one = $idx + ($dir * 8);

                if (self::onBoard(intdiv($one, 8), $one % 8) && $board[$one] === null) {
                    if (intdiv($one, 8) === $promoRank) {
                        foreach (['q', 'r', 'b', 'n'] as $promo) {
                            $moves[] = [$idx, $one, $promo];
                        }
                    } else {
                        $moves[] = [$idx, $one, null];
                        $two = $one + ($dir * 8);

                        if (intdiv($one, 8) === $startRank + $dir && $board[$two] === null) {
                            $moves[] = [$idx, $two, null];
                        }
                    }
                }

                foreach ([-1, 1] as $df) {
                    $toFile = $file + $df;

                    if (!self::onBoard($rank + $dir, $toFile)) {
                        continue;
                    }

                    $to = ($rank + $dir) * 8 + $toFile;
                    $target = $board[$to];

                    if ($target !== null && self::color($target) === $opp) {
                        if (($rank + $dir) === $promoRank) {
                            foreach (['q', 'r', 'b', 'n'] as $promo) {
                                $moves[] = [$idx, $to, $promo];
                            }
                        } else {
                            $moves[] = [$idx, $to, null];
                        }
                    }

                    if ($state['ep'] !== null) {
                        $epIdx = self::squareIndex($state['ep']);

                        if ($to === $epIdx && intdiv($epIdx, 8) === ($rank + $dir)) {
                            $moves[] = [$idx, $to, 'ep'];
                        }
                    }
                }

                continue;
            }

            if ($kind === 'n') {
                foreach ([[1,2],[2,1],[2,-1],[1,-2],[-1,-2],[-2,-1],[-2,1],[-1,2]] as $offset) {
                    $dr = $offset[0];
                    $df = $offset[1];

                    if (!self::onBoard($rank + $dr, $file + $df)) {
                        continue;
                    }

                    $to = ($rank + $dr) * 8 + ($file + $df);
                    $target = $board[$to];

                    if ($target === null || self::color($target) === $opp) {
                        $moves[] = [$idx, $to, null];
                    }
                }

                continue;
            }

            if ($kind === 'b' || $kind === 'r' || $kind === 'q') {
                $dirs = [];

                if ($kind === 'b' || $kind === 'q') {
                    $dirs = array_merge($dirs, [[1,1],[1,-1],[-1,1],[-1,-1]]);
                }

                if ($kind === 'r' || $kind === 'q') {
                    $dirs = array_merge($dirs, [[1,0],[-1,0],[0,1],[0,-1]]);
                }

                foreach ($dirs as $offset) {
                    $r = $rank + $offset[0];
                    $f = $file + $offset[1];

                    while (self::onBoard($r, $f)) {
                        $to = $r * 8 + $f;
                        $target = $board[$to];

                        if ($target === null) {
                            $moves[] = [$idx, $to, null];
                        } else {
                            if (self::color($target) === $opp) {
                                $moves[] = [$idx, $to, null];
                            }
                            break;
                        }

                        $r += $offset[0];
                        $f += $offset[1];
                    }
                }

                continue;
            }

            if ($kind === 'k') {
                for ($dr = -1; $dr <= 1; $dr++) {
                    for ($df = -1; $df <= 1; $df++) {
                        if ($dr === 0 && $df === 0) {
                            continue;
                        }

                        if (!self::onBoard($rank + $dr, $file + $df)) {
                            continue;
                        }

                        $to = ($rank + $dr) * 8 + ($file + $df);
                        $target = $board[$to];

                        if ($target === null || self::color($target) === $opp) {
                            $moves[] = [$idx, $to, null];
                        }
                    }
                }

                $rights = $state['castling'];

                if ($color === 'w') {
                    if (strpos($rights, 'K') !== false
                        && ($board[4] ?? null) === 'K'
                        && ($board[5] ?? null) === null
                        && ($board[6] ?? null) === null
                        && ($board[7] ?? null) === 'R'
                        && !self::inCheck($board, 'w')
                        && !self::isAttacked($board, 5, 'b')
                        && !self::isAttacked($board, 6, 'b')) {
                        $moves[] = [4, 6, 'castling'];
                    }

                    if (strpos($rights, 'Q') !== false
                        && ($board[4] ?? null) === 'K'
                        && ($board[3] ?? null) === null
                        && ($board[2] ?? null) === null
                        && ($board[1] ?? null) === null
                        && ($board[0] ?? null) === 'R'
                        && !self::inCheck($board, 'w')
                        && !self::isAttacked($board, 3, 'b')
                        && !self::isAttacked($board, 2, 'b')) {
                        $moves[] = [4, 2, 'castling'];
                    }
                } else {
                    if (strpos($rights, 'k') !== false
                        && ($board[60] ?? null) === 'k'
                        && ($board[61] ?? null) === null
                        && ($board[62] ?? null) === null
                        && ($board[63] ?? null) === 'r'
                        && !self::inCheck($board, 'b')
                        && !self::isAttacked($board, 61, 'w')
                        && !self::isAttacked($board, 62, 'w')) {
                        $moves[] = [60, 62, 'castling'];
                    }

                    if (strpos($rights, 'q') !== false
                        && ($board[60] ?? null) === 'k'
                        && ($board[59] ?? null) === null
                        && ($board[58] ?? null) === null
                        && ($board[57] ?? null) === null
                        && ($board[56] ?? null) === 'r'
                        && !self::inCheck($board, 'b')
                        && !self::isAttacked($board, 59, 'w')
                        && !self::isAttacked($board, 58, 'w')) {
                        $moves[] = [60, 58, 'castling'];
                    }
                }
            }
        }

        return $moves;
    }

    private static function applyMoveState(array $state, array $move): array
    {
        [$from, $to, $special] = [$move[0], $move[1], $move[2] ?? null];
        $board = $state['board'];
        $piece = $board[$from];
        $myColor = self::color($piece);
        $opp = $myColor === 'w' ? 'b' : 'w';
        $captured = $board[$to];
        $newBoard = $board;
        $newBoard[$from] = null;

        if ($special === 'castling') {
            $newBoard[$to] = $piece;

            if ($to > $from) {
                $newBoard[$to - 1] = $newBoard[$to + 1];
                $newBoard[$to + 1] = null;
            } else {
                $newBoard[$to + 1] = $newBoard[$to - 2];
                $newBoard[$to - 2] = null;
            }
        } elseif ($special === 'ep') {
            $newBoard[$to] = $piece;
            $captureIdx = $to - ($myColor === 'w' ? 8 : -8);
            $captured = $board[$captureIdx];
            $newBoard[$captureIdx] = null;
        } elseif ($special !== null && in_array($special, ['q', 'r', 'b', 'n'], true)) {
            $newBoard[$to] = $myColor === 'w' ? strtoupper($special) : $special;
        } else {
            $newBoard[$to] = $piece;
        }

        $castling = $state['castling'];

        if (self::kind($piece) === 'k') {
            $castling = $myColor === 'w' ? str_replace(['K', 'Q'], '', $castling) : str_replace(['k', 'q'], '', $castling);
        } elseif (self::kind($piece) === 'r') {
            if ($from === 0) {
                $castling = str_replace('Q', '', $castling);
            } elseif ($from === 7) {
                $castling = str_replace('K', '', $castling);
            } elseif ($from === 56) {
                $castling = str_replace('q', '', $castling);
            } elseif ($from === 63) {
                $castling = str_replace('k', '', $castling);
            }
        }

        if ($captured !== null && self::kind($captured) === 'r') {
            if ($to === 0) {
                $castling = str_replace('Q', '', $castling);
            } elseif ($to === 7) {
                $castling = str_replace('K', '', $castling);
            } elseif ($to === 56) {
                $castling = str_replace('q', '', $castling);
            } elseif ($to === 63) {
                $castling = str_replace('k', '', $castling);
            }
        }

        $ep = null;

        if (self::kind($piece) === 'p' && abs(intdiv($to, 8) - intdiv($from, 8)) === 2) {
            $ep = self::algebraic(intdiv($from + $to, 2));
        }

        $halfmove = (self::kind($piece) === 'p' || $captured !== null) ? 0 : $state['halfmove'] + 1;
        $fullmove = $myColor === 'b' ? $state['fullmove'] + 1 : $state['fullmove'];

        return [
            'board' => $newBoard,
            'turn' => $opp,
            'castling' => $castling,
            'ep' => $ep,
            'halfmove' => $halfmove,
            'fullmove' => $fullmove,
        ];
    }

    public static function legalMoves(string $fen, ?string $fromSquare = null): array
    {
        $state = self::parseFen($fen);
        $color = $state['turn'];
        $legal = [];

        foreach (self::pseudoMoves($state, $color) as $move) {
            if ($fromSquare !== null && $move[0] !== self::squareIndex($fromSquare)) {
                continue;
            }

            $next = self::applyMoveState($state, $move);

            if (!self::inCheck($next['board'], $color)) {
                $legal[] = $move;
            }
        }

        return $legal;
    }

    public static function applyUci(string $fen, string $uci): ?string
    {
        $state = self::parseFen($fen);
        $from = self::squareIndex(substr($uci, 0, 2));
        $to = self::squareIndex(substr($uci, 2, 2));
        $promo = isset($uci[4]) ? strtolower($uci[4]) : null;
        $color = $state['turn'];

        foreach (self::pseudoMoves($state, $color) as $move) {
            if ($move[0] !== $from || $move[1] !== $to) {
                continue;
            }

            $special = $move[2] ?? null;

            if ($special === 'castling' || $special === 'ep') {
                // No promotion suffix is valid for these moves.
            } elseif (in_array($special, ['q', 'r', 'b', 'n'], true)) {
                if ($promo !== $special) {
                    continue;
                }
            } elseif ($promo !== null) {
                continue;
            }

            $next = self::applyMoveState($state, $move);

            if (!self::inCheck($next['board'], $color)) {
                return self::fenFrom($next);
            }
        }

        return null;
    }

    public static function statusFor(string $fen): array
    {
        $state = self::parseFen($fen);
        $color = $state['turn'];
        $hasMove = false;

        foreach (self::pseudoMoves($state, $color) as $move) {
            $next = self::applyMoveState($state, $move);

            if (!self::inCheck($next['board'], $color)) {
                $hasMove = true;
                break;
            }
        }

        if (!$hasMove) {
            if (self::inCheck($state['board'], $color)) {
                return ['over' => true, 'result' => 'checkmate', 'winner' => $color === 'w' ? 'black' : 'white'];
            }

            return ['over' => true, 'result' => 'stalemate', 'winner' => null];
        }

        $counts = [];

        foreach ($state['board'] as $piece) {
            if ($piece === null) {
                continue;
            }

            $kind = self::kind($piece);
            $counts[$kind] = ($counts[$kind] ?? 0) + 1;
        }

        $majorPawn = ($counts['q'] ?? 0) + ($counts['r'] ?? 0) + ($counts['p'] ?? 0);
        $minor = ($counts['b'] ?? 0) + ($counts['n'] ?? 0);

        if ($majorPawn === 0 && $minor <= 1) {
            return ['over' => true, 'result' => 'draw', 'winner' => null];
        }

        if ($state['halfmove'] >= 100) {
            return ['over' => true, 'result' => 'draw50', 'winner' => null];
        }

        return ['over' => false, 'result' => null, 'winner' => null];
    }
}
