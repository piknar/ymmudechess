<?php

namespace Ymmude\Component\Chess\Site\View\Board;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Ymmude\Component\Chess\Site\Helper\ChessRules;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        if (!($this->getDocument() instanceof \Joomla\CMS\Document\HtmlDocument)) {
            return;
        }

        $app    = Factory::getApplication();
        $input  = $app->getInput();
        $id     = (int) $input->getInt('id', 0);
        $user   = $app->getIdentity();
        $userId = (int) $user->id;

        /** @var \Ymmude\Component\Chess\Site\Model\BoardModel $model */
        $model = $this->getModel();
        $this->game = $model->getGame($id);

        if (!$this->game) {
            $app->enqueueMessage(Text::_('COM_YMMUDECHESS_ERROR_GAME_NOT_FOUND'), 'error');
            $app->redirect(Route::_('index.php?option=com_ymmudechess&view=games', false));

            return;
        }

        $this->moves = $model->getMoves($id);

        // Resolve display names for both sides (bot/guest aware).
        $names = [0 => 'Guest'];
        $uids = array_filter([(int) $this->game->white_user_id, (int) $this->game->black_user_id]);

        if ($uids) {
            $db   = $model->getDbo();
            $nq   = $db->getQuery(true)
                ->select(['id', 'username'])
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $uids)) . ')');
            $db->setQuery($nq);

            foreach ((array) $db->loadObjectList() as $u) {
                $names[(int) $u->id] = $u->username;
            }
        }

        if ($this->game->type === 'bot') {
            // Bot games: white is the human, black is the computer.
            $this->whiteName = $names[(int) $this->game->white_user_id] ?? 'Guest';
            $this->blackName = 'Computer';
        } else {
            $this->whiteName = $names[(int) $this->game->white_user_id] ?? 'Guest';
            $this->blackName = $names[(int) $this->game->black_user_id] ?? 'Guest';
        }

        if (strtolower($this->game->current_fen) === 'startpos') {
            $this->game->current_fen = ChessRules::START_FEN;
        }

        if (strtolower($this->game->initial_fen) === 'startpos') {
            $this->game->initial_fen = ChessRules::START_FEN;
        }

        $fenParts = explode(' ', trim($this->game->current_fen));
        $turn     = $fenParts[1] ?? 'w';

        if ($this->game->type === 'bot') {
            $this->playerColor = 'w';
            $this->orientation = 'w';
            $this->isPlayer = true;
        } else {
            $this->playerColor = null;
            $this->orientation = 'w';

            if ($userId !== 0) {
                if ($userId === (int) $this->game->white_user_id) {
                    $this->playerColor = 'w';
                    $this->orientation = 'w';
                } elseif ($userId === (int) $this->game->black_user_id) {
                    $this->playerColor = 'b';
                    $this->orientation = 'b';
                }
            }

            $this->isPlayer = $this->playerColor !== null;
        }

        $this->isTurn = $this->game->status === 'active' && ($turn === $this->playerColor);
        $this->canJoin = $this->game->type === 'human'
            && $this->game->status === 'waiting'
            && $userId !== 0
            && $userId !== (int) $this->game->white_user_id
            && (int) $this->game->black_user_id === 0;

        $this->shareUrl = Route::_('index.php?option=com_ymmudechess&view=board&id=' . $id, false, -1, true);

        $botLevels = [
            1 => 300, 2 => 550, 3 => 900, 4 => 1200, 5 => 1500,
            6 => 1800, 7 => 2200, 8 => 2800, 9 => 3500, 10 => 4500,
            11 => 5500, 12 => 6500, 13 => 7500, 14 => 8500, 15 => 9500,
            16 => 11000, 17 => 13000, 18 => 15000, 19 => 18000, 20 => 22000,
        ];
        $level = (int) $this->game->bot_level;
        $this->botMovetime = $botLevels[$level] ?? 900;

        $wa   = $this->getDocument()->getWebAssetManager();
        $base = '/media/com_ymmudechess';
        $assetBase = Uri::root(true) . $base;

        $wa->useStyle('com_ymmudechess.chessboard');
        $wa->useStyle('com_ymmudechess.site');
        $wa->useScript('com_ymmudechess.board');

        $this->getDocument()->addScriptOptions('com_ymmudechess.board', [
            'gameId'       => $id,
            'type'         => $this->game->type,
            'status'       => $this->game->status,
            'initialFen'   => $this->game->initial_fen,
            'currentFen'   => $this->game->current_fen,
            'playerColor'  => $this->playerColor,
            'orientation'  => $this->orientation,
            'base'         => $base,
            'assetBase'    => $assetBase,
            'root'         => Uri::root(true) . '/index.php',
            'csrfToken'    => Session::getFormToken(),
            'botLevel'     => $level,
            'botMovetime'  => $this->botMovetime,
            'pollMs'       => 2500,
            'texts' => [
                'yourTurn'      => Text::_('COM_YMMUDECHESS_STATUS_YOUR_TURN'),
                'opponentTurn'  => Text::_('COM_YMMUDECHESS_STATUS_OPPONENT_TURN'),
                'botThinking'   => Text::_('COM_YMMUDECHESS_STATUS_BOT_THINKING'),
                'waitingTitle'  => Text::_('COM_YMMUDECHESS_STATUS_WAITING_TITLE'),
                'waitingBody'   => Text::_('COM_YMMUDECHESS_STATUS_WAITING_BODY'),
                'gameOver'      => Text::_('COM_YMMUDECHESS_STATUS_GAME_OVER'),
                'invalidMove'   => Text::_('COM_YMMUDECHESS_ERROR_INVALID_MOVE'),
                'loginRequired' => Text::_('COM_YMMUDECHESS_ERROR_LOGIN_REQUIRED'),
                'whiteWin'      => Text::_('COM_YMMUDECHESS_RESULT_WHITE_WIN'),
                'blackWin'      => Text::_('COM_YMMUDECHESS_RESULT_BLACK_WIN'),
                'draw'          => Text::_('COM_YMMUDECHESS_RESULT_DRAW'),
            ],
        ]);

        parent::display($tpl);
    }
}
