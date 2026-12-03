<?php

namespace Ymmude\Component\Chess\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Ymmude\Component\Chess\Site\Helper\ChessRules;

class BoardModel extends BaseDatabaseModel
{
    private function now(): string
    {
        return Factory::getDate()->toSql();
    }

    private function uuid(): string
    {
        $h = bin2hex(random_bytes(16));

        return sprintf('%s-%s-%s-%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 12, 4), substr($h, 16, 4), substr($h, 20));
    }

    public function getGame(int $id): ?object
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ymmudechess_games'))
            ->where($db->quoteName('id') . ' = ' . (int) $id);
        $db->setQuery($q);

        $game = $db->loadObject();

        if ($game && strtolower($game->current_fen) === 'startpos') {
            $game->current_fen = ChessRules::START_FEN;
        }

        if ($game && strtolower($game->initial_fen) === 'startpos') {
            $game->initial_fen = ChessRules::START_FEN;
        }

        return $game ?: null;
    }

    public function getMoves(int $gameId): array
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select(['id', 'move_number', 'san', 'uci', 'player_color'])
            ->from($db->quoteName('#__ymmudechess_moves'))
            ->where($db->quoteName('game_id') . ' = ' . (int) $gameId)
            ->order($db->quoteName('move_number') . ' ASC, ' . $db->quoteName('id') . ' ASC');
        $db->setQuery($q);

        return $db->loadObjectList() ?: [];
    }

    public function getMoveCount(int $gameId): int
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select('COUNT(*) AS c')
            ->from($db->quoteName('#__ymmudechess_moves'))
            ->where($db->quoteName('game_id') . ' = ' . (int) $gameId);
        $db->setQuery($q);

        return (int) $db->loadResult();
    }

    public function createBotGame(int $userId, int $level = 3, int $tcMin = 0): int
    {
        $now = $this->now();
        $game = (object) [
            'game_key'        => $this->uuid(),
            'title'           => 'Ymmude Chess vs Bot',
            'alias'           => '',
            'type'            => 'bot',
            'status'          => 'active',
            'initial_fen'     => ChessRules::START_FEN,
            'current_fen'     => ChessRules::START_FEN,
            'pgn'             => '',
            'result'          => '',
            'white_user_id'   => $userId,
            'black_user_id'   => null,
            'white_rating'    => 1200,
            'black_rating'    => 1200,
            'bot_level'       => $level,
            'time_control'    => 'unlimited',
            'created_by'      => $userId,
            'tc_min'          => $tcMin,
            'inc_s'           => $this->incrementFor($tcMin),
            'white_ms'        => $tcMin > 0 ? $tcMin * 60000 : 0,
            'black_ms'        => $tcMin > 0 ? $tcMin * 60000 : 0,
            'last_move_at'    => null,
            'created'         => $now,
            'modified'        => $now,
            'checked_out'     => 0,
            'published'       => 1,
        ];
        $db = $this->getDbo();
        $db->insertObject('#__ymmudechess_games', $game, 'id');

        return (int) $game->id;
    }

    public function createHumanGame(int $userId, int $tcMin = 0): int
    {
        if ($userId === 0) {
            return 0;
        }

        $now = $this->now();
        $game = (object) [
            'game_key'        => $this->uuid(),
            'title'           => 'Ymmude Chess Challenge',
            'alias'           => '',
            'type'            => 'human',
            'status'          => 'waiting',
            'initial_fen'     => ChessRules::START_FEN,
            'current_fen'     => ChessRules::START_FEN,
            'pgn'             => '',
            'result'          => '',
            'white_user_id'   => $userId,
            'black_user_id'   => null,
            'white_rating'    => 1200,
            'black_rating'    => 1200,
            'bot_level'       => 3,
            'time_control'    => 'unlimited',
            'created_by'      => $userId,
            'tc_min'          => $tcMin,
            'inc_s'           => $this->incrementFor($tcMin),
            'white_ms'        => $tcMin > 0 ? $tcMin * 60000 : 0,
            'black_ms'        => $tcMin > 0 ? $tcMin * 60000 : 0,
            'last_move_at'    => null,
            'created'         => $now,
            'modified'        => $now,
            'checked_out'     => 0,
            'published'       => 1,
        ];
        $db = $this->getDbo();
        $db->insertObject('#__ymmudechess_games', $game, 'id');

        return (int) $game->id;
    }

    public function joinGame(int $gameId, int $userId): array
    {
        $game = $this->getGame($gameId);

        if (!$game) {
            return ['ok' => false, 'error' => 'Game not found.', 'code' => 404];
        }

        if ($game->type !== 'human') {
            return ['ok' => false, 'error' => 'This game cannot be joined.', 'code' => 400];
        }

        if ($userId === 0) {
            return ['ok' => false, 'error' => 'Login required to join a game.', 'code' => 403];
        }

        if ((int) $game->black_user_id !== 0) {
            return ['ok' => false, 'error' => 'This game already has two players.', 'code' => 400];
        }

        if ((int) $game->white_user_id === $userId) {
            return ['ok' => false, 'error' => 'You cannot join your own challenge.', 'code' => 400];
        }

        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->update($db->quoteName('#__ymmudechess_games'))
            ->set($db->quoteName('black_user_id') . ' = ' . $userId)
            ->set($db->quoteName('status') . ' = ' . $db->quote('active'))
            ->set($db->quoteName('modified') . ' = ' . $db->quote($this->now()))
            ->where($db->quoteName('id') . ' = ' . (int) $gameId);
        $db->setQuery($q);
        $db->execute();

        return $this->pollGame($gameId, $this->getMoveCount($gameId), $userId);
    }

    public function pollGame(int $gameId, int $after, int $userId): array
    {
        $game = $this->getGame($gameId);

        if (!$game) {
            return ['ok' => false, 'error' => 'Game not found.', 'code' => 404];
        }

        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select(['id', 'move_number', 'san', 'uci', 'player_color', 'created'])
            ->from($db->quoteName('#__ymmudechess_moves'))
            ->where($db->quoteName('game_id') . ' = ' . (int) $gameId)
            ->where($db->quoteName('move_number') . ' > ' . (int) $after)
            ->order($db->quoteName('move_number') . ' ASC, ' . $db->quoteName('id') . ' ASC');
        $db->setQuery($q);
        $moves = $db->loadObjectList() ?: [];

        // Fischer clock state; finalize flag fall lazily on poll.
        $clocks = ['tc_min' => (int) $game->tc_min, 'inc_s' => (int) $game->inc_s,
            'white_ms' => (int) $game->white_ms, 'black_ms' => (int) $game->black_ms];

        if ($clocks['tc_min'] > 0 && $game->status === 'active' && $game->last_move_at) {
            $turn = explode(' ', $game->current_fen)[1] ?? 'w';
            $key  = $turn === 'w' ? 'white_ms' : 'black_ms';
            $left = $clocks[$key] - $this->elapsedSeconds($game->last_move_at) * 1000;
            $clocks[$key] = max(0, $left);

            if ($left <= 0) {
                $game->result = $this->finalizeFlag($game, $turn);
                $game->status = 'finished';
            }
        }

        return [
            'ok'       => true,
            'id'       => (int) $game->id,
            'type'     => $game->type,
            'status'   => $game->status,
            'result'   => $game->result,
            'initial_fen' => $game->initial_fen,
            'current_fen' => $game->current_fen,
            'bot_level'=> (int) $game->bot_level,
            'white_user_id' => (int) $game->white_user_id,
            'black_user_id' => (int) $game->black_user_id,
            'moves'    => $moves,
            'move_count' => $this->getMoveCount($gameId),
            'clock'    => $clocks,
            'my_user_id' => $userId,
        ];
    }

    public function submitMove(int $gameId, string $uci, string $san, int $userId): array
    {
        $game = $this->getGame($gameId);

        if (!$game) {
            return ['ok' => false, 'error' => 'Game not found.', 'code' => 404];
        }

        if ($game->status !== 'active') {
            return ['ok' => false, 'error' => 'This game is not active.', 'code' => 400];
        }

        $fen      = $game->current_fen ?: ChessRules::START_FEN;
        $parts    = explode(' ', $fen);
        $turn     = $parts[1] ?? 'w';
        $newFen   = ChessRules::applyUci($fen, $uci);

        if ($newFen === null) {
            return ['ok' => false, 'error' => 'Invalid move.', 'code' => 400];
        }

        $playerId = $turn === 'w' ? (int) $game->white_user_id : (int) $game->black_user_id;

        if ($game->type === 'human') {
            if ($playerId === 0 || $playerId !== (int) $userId) {
                return ['ok' => false, 'error' => 'It is not your turn in this game.', 'code' => 403];
            }
        }

        // --- Fischer clock: deduct elapsed and catch flag fall ---
        $tcOn    = (int) $game->tc_min > 0;
        $elapsed = $this->elapsedSeconds($game->last_move_at);
        $nowSql  = $this->now();
        $db      = $this->getDbo();

        if ($tcOn && $game->last_move_at) {
            $moverMs = (int) ($turn === 'w' ? $game->white_ms : $game->black_ms) - $elapsed * 1000;

            if ($moverMs <= 0) {
                $result   = $this->finalizeFlag($game, $turn);

                return ['ok' => true, 'id' => $gameId, 'status' => 'finished', 'result' => $result,
                    'reason' => 'timeout', 'current_fen' => $fen, 'turn' => $turn,
                    'moves' => [], 'move_count' => $this->getMoveCount($gameId)];
            }
        }

        $san = preg_replace('/[^a-zA-Z0-9+#=!?\-]/', '', $san);
        if ($san === '' || strlen($san) > 16) {
            $san = $uci;
        }

        $stmt = ChessRules::statusFor($newFen);
        $db   = $this->getDbo();
        $db->transactionStart();

        try {
            $moveCount = $this->getMoveCount($gameId) + 1;
            $move = (object) [
                'game_id'      => $gameId,
                'move_number'  => $moveCount,
                'san'          => $san,
                'uci'          => strtolower($uci),
                'fen_after'    => $newFen,
                'player_color' => $turn,
                'user_id'      => $userId === 0 ? null : $userId,
                'clock_ms'     => 0,
                'created'      => $this->now(),
            ];
            $db->insertObject('#__ymmudechess_moves', $move, 'id');

            $pgn = trim($game->pgn . ' ' . $san);

            if (!$stmt['over']) {
                $q = $db->getQuery(true)
                    ->update($db->quoteName('#__ymmudechess_games'))
                    ->set($db->quoteName('current_fen') . ' = ' . $db->quote($newFen))
                    ->set($db->quoteName('pgn') . ' = ' . $db->quote($pgn))
                    ->set($db->quoteName('modified') . ' = ' . $db->quote($this->now()))
                    ->where($db->quoteName('id') . ' = ' . (int) $gameId);
                $db->setQuery($q);
                $db->execute();
            } else {
                $result = '1/2-1/2';
                $dbStatus = 'draw';

                if ($stmt['result'] === 'checkmate') {
                    $result = $stmt['winner'] === 'white' ? '1-0' : '0-1';
                    $dbStatus = 'finished';
                }

                $q = $db->getQuery(true)
                    ->update($db->quoteName('#__ymmudechess_games'))
                    ->set($db->quoteName('current_fen') . ' = ' . $db->quote($newFen))
                    ->set($db->quoteName('pgn') . ' = ' . $db->quote($pgn))
                    ->set($db->quoteName('status') . ' = ' . $db->quote($dbStatus))
                    ->set($db->quoteName('result') . ' = ' . $db->quote($result))
                    ->set($db->quoteName('modified') . ' = ' . $db->quote($this->now()))
                    ->where($db->quoteName('id') . ' = ' . (int) $gameId);
                $db->setQuery($q);
                $db->execute();

                $this->updateStatsAfterResult($game, $result);
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            return ['ok' => false, 'error' => $e->getMessage(), 'code' => 500];
        }

        if ($tcOn) {
            try {
                $incMs   = (int) $game->inc_s * 1000;
                $whiteMs = (int) $game->white_ms;
                $blackMs = (int) $game->black_ms;

                if ($turn === 'w') {
                    $whiteMs = ($game->last_move_at ? $whiteMs - $elapsed * 1000 : $whiteMs) + $incMs;
                } else {
                    $blackMs = ($game->last_move_at ? $blackMs - $elapsed * 1000 : $blackMs) + $incMs;
                }

                $cq = $db->getQuery(true)
                    ->update($db->quoteName('#__ymmudechess_games'))
                    ->set($db->quoteName('white_ms') . ' = ' . (int) max(0, $whiteMs))
                    ->set($db->quoteName('black_ms') . ' = ' . (int) max(0, $blackMs))
                    ->set($db->quoteName('last_move_at') . ' = ' . $db->quote($nowSql))
                    ->where($db->quoteName('id') . ' = ' . (int) $gameId);
                $db->setQuery($cq);
                $db->execute();
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => 'Clock update failed: ' . $e->getMessage(), 'code' => 500];
            }
        }

        if ($stmt['over']) {
            $this->awardWall3t($game, $result);
        }

        $gameOutcome = ['over' => $stmt['over'], 'result' => $stmt['result'], 'winner' => $stmt['winner']];

        return [
            'ok'          => true,
            'id'          => $gameId,
            'status'      => $stmt['over'] ? ($stmt['result'] === 'checkmate' ? 'finished' : 'draw') : 'active',
            'result'      => $gameOutcome['result'],
            'winner'      => $gameOutcome['winner'],
            'current_fen' => $newFen,
            'turn'        => $turn === 'w' ? 'b' : 'w',
            'moves'       => [$this->getMoveAfterInsert((int) $move->id)],
            'move_count'  => $this->getMoveCount($gameId),
            'clock'       => ['tc_min' => (int) $game->tc_min, 'inc_s' => (int) $game->inc_s,
                'white_ms' => $tcOn ? max(0, $whiteMs) : (int) $game->white_ms,
                'black_ms' => $tcOn ? max(0, $blackMs) : (int) $game->black_ms],
        ];
    }

    private function getMoveAfterInsert(int $id): object
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select(['id', 'move_number', 'san', 'uci', 'player_color'])
            ->from($db->quoteName('#__ymmudechess_moves'))
            ->where($db->quoteName('id') . ' = ' . (int) $id);
        $db->setQuery($q);

        return $db->loadObject();
    }

    private function updateStatsAfterResult(object $game, string $result): void
    {
        $white = (int) $game->white_user_id;
        $black = (int) $game->black_user_id;

        if ($result === '1-0') {
            $this->bumpPlayer($white, 'wins');
            $this->bumpPlayer($black, 'losses');
        } elseif ($result === '0-1') {
            $this->bumpPlayer($black, 'wins');
            $this->bumpPlayer($white, 'losses');
        } else {
            $this->bumpPlayer($white, 'draws');
            $this->bumpPlayer($black, 'draws');
        }
    }

    /**
     * Wall3t reward integration: winner 50,000 / loser 10,000 ymmudE.
     * Human-vs-human decisive games only; 5 rewarded games/day per user.
     * Failures are swallowed so rewards never break gameplay.
     */
    public function sanitizeTc(string $raw): int
    {
        $allowed = [0, 1, 5, 10, 30, 60];

        return in_array((int) $raw, $allowed, true) ? (int) $raw : 0;
    }

    private function incrementFor(int $tcMin): int
    {
        static $map = [1 => 2, 5 => 5, 10 => 10, 30 => 20, 60 => 30];

        return $map[$tcMin] ?? 0;
    }

    private function elapsedSeconds(?string $since): int
    {
        if (!$since) {
            return 0;
        }

        try {
            $d = \Joomla\CMS\Factory::getDate($since);

            return max(0, time() - $d->toUnix());
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function finalizeFlag(object $game, string $moverColor): string
    {
        $db     = $this->getDbo();
        $result = $moverColor === 'w' ? '0-1' : '1-0';
        $key    = $moverColor === 'w' ? 'white_ms' : 'black_ms';

        $q = $db->getQuery(true)
            ->update($db->quoteName('#__ymmudechess_games'))
            ->set($db->quoteName('status') . ' = ' . $db->quote('finished'))
            ->set($db->quoteName('result') . ' = ' . $db->quote($result))
            ->set($db->quoteName($key) . ' = 0')
            ->set($db->quoteName('modified') . ' = ' . $db->quote($this->now()))
            ->where($db->quoteName('id') . ' = ' . (int) $game->id);
        $db->setQuery($q);
        $db->execute();

        $this->updateStatsAfterResult($game, $result);
        $this->awardWall3t($game, $result);

        return $result;
    }

    private function awardWall3t(object $game, string $result): void
    {
        try {
            if (!in_array($result, ['1-0', '0-1'], true)) {
                return;
            }

            $winner = $result === '1-0' ? (int) $game->white_user_id : (int) $game->black_user_id;
            $loser  = $result === '1-0' ? (int) $game->black_user_id : (int) $game->white_user_id;

            // Bot games: only the human side (white) earns ymmudE.
            if ($game->type === 'bot') {
                $humanWon = $result === '1-0';
                $winner   = $humanWon ? (int) $game->white_user_id : 0;
                $loser    = $humanWon ? 0 : (int) $game->white_user_id;
            }

            if ($winner === 0 && $loser === 0) {
                return;
            }

            $db    = $this->getDbo();
            $lid   = (int) $game->id;
            $title = 'Chess game #' . $lid;

            foreach ([[$winner, 50000], [$loser, 10000]] as $payout) {
                $uid    = (int) $payout[0];
                $amount = (int) $payout[1];

                if ($uid === 0) {
                    continue;
                }

                $q = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__wall3t_ledger'))
                    ->where($db->quoteName('user_id') . ' = ' . $uid)
                    ->where($db->quoteName('action') . ' = ' . $db->quote('chess'))
                    ->where($db->quoteName('created') . ' >= CURDATE()');
                $db->setQuery($q);

                if ((int) $db->loadResult() >= 5) {
                    continue;
                }

                $row = (object) [
                    'user_id'     => $uid,
                    'action'      => 'chess',
                    'amount'      => $amount,
                    'track_id'    => $lid,
                    'track_title' => $title,
                    'status'      => 'pending',
                    'created'     => $this->now(),
                ];
                $db->insertObject('#__wall3t_ledger', $row);
            }
        } catch (\Throwable $e) {
            // Reward failure must never break game completion.
        }
    }

    private function bumpPlayer(int $userId, string $stat): void
    {
        if ($userId === 0) {
            return;
        }

        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select('id')
            ->from($db->quoteName('#__ymmudechess_players'))
            ->where($db->quoteName('user_id') . ' = ' . $userId);
        $db->setQuery($q);
        $playerId = (int) $db->loadResult();

        if ($playerId === 0) {
            $player = (object) [
                'user_id'     => $userId,
                'handle'      => 'Player ' . $userId,
                'rating'      => 1200,
                'games_played'=> 0,
                'wins'        => 0,
                'losses'      => 0,
                'draws'       => 0,
                'last_seen'   => $this->now(),
            ];
            $db->insertObject('#__ymmudechess_players', $player, 'id');
        }

        $q = $db->getQuery(true)
            ->update($db->quoteName('#__ymmudechess_players'))
            ->set($db->quoteName('games_played') . ' = ' . $db->quoteName('games_played') . ' + 1')
            ->set($db->quoteName($stat) . ' = ' . $db->quoteName($stat) . ' + 1')
            ->where($db->quoteName('user_id') . ' = ' . $userId);
        $db->setQuery($q);
        $db->execute();
    }

    public function doAction(int $gameId, string $action, int $userId): array
    {
        $game = $this->getGame($gameId);

        if (!$game) {
            return ['ok' => false, 'error' => 'Game not found.', 'code' => 404];
        }

        $white = (int) $game->white_user_id;
        $black = (int) $game->black_user_id;

        if ($action === 'rematch') {
            $newId = $game->type === 'bot' ? $this->createBotGame($userId, (int) $game->bot_level) : $this->createHumanGame($userId);

            return ['ok' => true, 'new_game_id' => $newId];
        }

        if ($game->status !== 'active') {
            return ['ok' => false, 'error' => 'Game is already over.', 'code' => 400];
        }

        $isPlayer = $userId !== 0 && ($userId === $white || $userId === $black);

        if ($game->type === 'bot' && $userId === 0) {
            $isPlayer = true;
        }

        if (!$isPlayer) {
            return ['ok' => false, 'error' => 'You are not a player in this game.', 'code' => 403];
        }

        $db = $this->getDbo();
        $now = $this->now();

        if ($action === 'resign') {
            if ($game->type === 'bot') {
                // In bot games the human is always white; the resignation outcome is deterministic.
                $color = 'white';
            } else {
                $color = $userId === $black ? 'black' : 'white';
            }

            $result = $color === 'white' ? '0-1' : '1-0';
            $dbStatus = 'finished';

            $q = $db->getQuery(true)
                ->update($db->quoteName('#__ymmudechess_games'))
                ->set($db->quoteName('status') . ' = ' . $db->quote($dbStatus))
                ->set($db->quoteName('result') . ' = ' . $db->quote($result))
                ->set($db->quoteName('modified') . ' = ' . $db->quote($now))
                ->where($db->quoteName('id') . ' = ' . (int) $gameId);
            $db->setQuery($q);
            $db->execute();
            $this->updateStatsAfterResult($game, $result);
            $this->awardWall3t($game, $result);

            return ['ok' => true, 'status' => 'finished', 'result' => $result];
        }

        if ($action === 'draw') {
            $q = $db->getQuery(true)
                ->update($db->quoteName('#__ymmudechess_games'))
                ->set($db->quoteName('status') . ' = ' . $db->quote('draw'))
                ->set($db->quoteName('result') . ' = ' . $db->quote('1/2-1/2'))
                ->set($db->quoteName('modified') . ' = ' . $db->quote($now))
                ->where($db->quoteName('id') . ' = ' . (int) $gameId);
            $db->setQuery($q);
            $db->execute();
            $this->updateStatsAfterResult($game, '1/2-1/2');

            return ['ok' => true, 'status' => 'draw', 'result' => '1/2-1/2'];
        }

        return ['ok' => false, 'error' => 'Unknown action.', 'code' => 400];
    }
}
