<?php

namespace Ymmude\Component\Chess\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Ymmude\Component\Chess\Site\Model\BoardModel;

class GameController extends BaseController
{
    /** @var BoardModel */
    protected $model;

    public function __construct($config = [], ?\Joomla\CMS\MVC\Factory\MVCFactoryInterface $factory = null, ?\Joomla\CMS\Application\CMSApplicationInterface $app = null, ?\Joomla\Input\Input $input = null)
    {
        try {
            parent::__construct($config, $factory, $app, $input);
            $this->model = $this->getModel('Board', 'Site', ['ignore_request' => true]);

            if (!$this->model instanceof BoardModel) {
                $this->model = new BoardModel(['ignore_request' => true]);
            }
        } catch (\Throwable $e) {
            file_put_contents('/tmp/chess_ctor_err.log', date('c').' '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine()."
".$e->getTraceAsString()."

", FILE_APPEND);
            throw $e;
        }
    }

    private function respond(array $data): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        echo json_encode($data);
        $app = Factory::getApplication();
        $app->close();
    }

    private function fail(string $error, int $code = 400): void
    {
        $this->respond(['ok' => false, 'error' => $error, 'code' => $code]);
    }

    private function requireToken(): bool
    {
        if (!Session::checkToken('json')) {
            $this->fail(Text::_('COM_YMMUDECHESS_ERROR_INVALID_TOKEN'), 403);

            return false;
        }

        return true;
    }

    private function inputJson(): array
    {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);

        return is_array($data) ? $data : [];
    }

    public function create(): void
    {
        if (!$this->requireToken()) {
            return;
        }

        $app    = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;
        $type   = (string) $app->getInput()->getCmd('type', 'bot');
        $level  = max(1, min(20, (int) $app->getInput()->getInt('level', 3)));
        $tc = $this->model->sanitizeTc((string) $app->getInput()->getCmd('tc', '0'));

        if ($type === 'human') {
            if ($userId === 0) {
                $this->fail(Text::_('COM_YMMUDECHESS_ERROR_LOGIN_REQUIRED'), 403);

                return;
            }

            $id = $this->model->createHumanGame($userId, $tc);
        } else {
            $id = $this->model->createBotGame($userId, $level, $tc);
        }

        $game = $this->model->getGame($id);
        $this->respond(['ok' => true, 'id' => $id, 'status' => $game->status ?? 'active']);
    }

    public function join(): void
    {
        if (!$this->requireToken()) {
            return;
        }

        $app    = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;
        $gameId = (int) $app->getInput()->getInt('id');

        $result = $this->model->joinGame($gameId, $userId);

        if (!$result['ok']) {
            $this->fail($result['error'], $result['code'] ?? 400);

            return;
        }

        $this->respond($result);
    }

    public function move(): void
    {
        if (!$this->requireToken()) {
            return;
        }

        $app    = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;
        $gameId = (int) $app->getInput()->getInt('id');
        $data   = $this->inputJson();
        $uci    = (string) ($data['uci'] ?? '');
        $san    = (string) ($data['san'] ?? '');

        if ($gameId === 0 || $uci === '') {
            $this->fail(Text::_('COM_YMMUDECHESS_ERROR_INVALID_MOVE'));

            return;
        }

        $result = $this->model->submitMove($gameId, $uci, $san, $userId);

        if (!$result['ok']) {
            $this->fail($result['error'], $result['code'] ?? 400);

            return;
        }

        $this->respond($result);
    }

    public function poll(): void
    {
        try {
            $this->pollInner();
        } catch (\Throwable $e) {
            file_put_contents('/tmp/chess_poll_err.log', date('c').' '.$e->getMessage()."
".$e->getTraceAsString()."

", FILE_APPEND);
            throw $e;
        }
    }

    private function pollInner(): void
    {
        $app    = Factory::getApplication();
        $gameId = (int) $app->getInput()->getInt('id');
        $after  = (int) $app->getInput()->getInt('after', 0);
        $userId = (int) $app->getIdentity()->id;

        if ($gameId === 0) {
            $this->fail(Text::_('COM_YMMUDECHESS_ERROR_GAME_NOT_FOUND'), 404);

            return;
        }

        $this->respond($this->model->pollGame($gameId, $after, $userId));
    }

    public function action(): void
    {
        if (!$this->requireToken()) {
            return;
        }

        $app    = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;
        $gameId = (int) $app->getInput()->getInt('id');
        $data   = $this->inputJson();
        $action = (string) ($data['action'] ?? $app->getInput()->getCmd('action', ''));

        $result = $this->model->doAction($gameId, $action, $userId);

        if (!$result['ok']) {
            $this->fail($result['error'], $result['code'] ?? 400);

            return;
        }

        $this->respond($result);
    }

    public function chat(): void
    {
        $app    = Factory::getApplication();
        $gameId = (int) $app->getInput()->getInt('id');
        $after  = (int) $app->getInput()->getInt('after', 0);
        $userId = (int) $app->getIdentity()->id;

        if ($gameId === 0) {
            $this->fail(Text::_('COM_YMMUDECHESS_ERROR_GAME_NOT_FOUND'), 404);

            return;
        }

        $this->respond($this->model->getChat($gameId, $after, $userId));
    }

    public function chatsend(): void
    {
        if (!$this->requireToken()) {
            return;
        }

        $app     = Factory::getApplication();
        $gameId  = (int) $app->getInput()->getInt('id');
        $userId  = (int) $app->getIdentity()->id;
        $data    = $this->inputJson();
        $message = (string) ($data['message'] ?? '');

        if ($gameId === 0) {
            $this->fail(Text::_('COM_YMMUDECHESS_ERROR_GAME_NOT_FOUND'), 404);

            return;
        }

        $result = $this->model->postChat($gameId, $message, $userId);

        if (!$result['ok']) {
            $this->fail($result['error'], $result['code'] ?? 400);

            return;
        }

        $this->respond($result);
    }
}
