<?php

namespace Ymmude\Component\Chess\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    private const TASK_MAP = ['poll' => 1, 'move' => 1, 'create' => 1, 'action' => 1, 'chat' => 1, 'chatsend' => 1];

    public function display($cachable = false, $urlparams = [])
    {
        $input = $this->input;
        $task  = (string) $input->getCmd('task', '');

        if (isset(self::TASK_MAP[$task])) {
            $app   = Factory::getApplication();
            $ajax  = new GameController([], null, $app, $input);
            $ajax->{$task}();

            return;
        }

        $view  = $input->getCmd('view', 'games');
        $app   = Factory::getApplication();

        if ($view === 'board' && $input->getInt('new') === 1) {
            $type   = $input->getCmd('type', 'bot');
            $level  = max(1, min(20, (int) $input->getInt('level', 3)));
                        $userId = (int) $app->getIdentity()->id;

            /** @var \Ymmude\Component\Chess\Site\Model\BoardModel $model */
            $model = $this->getModel('Board', 'Site', ['ignore_request' => true]);
            $tc = $model->sanitizeTc((string) $input->getCmd('tc', '0'));
            $id = $type === 'human' ? $model->createHumanGame($userId, $tc) : $model->createBotGame($userId, $level, $tc);

            if ($id === 0) {
                throw new \RuntimeException(Text::_('COM_YMMUDECHESS_ERROR_LOGIN_REQUIRED'), 403);
            }

            $this->setRedirect(Route::_('index.php?option=com_ymmudechess&view=board&id=' . $id, false));

            return;
        }

        $viewObj = $this->getView($view, 'html');
        $viewObj->setDocument($app->getDocument());

        if ($view === 'board') {
            $model = $this->getModel('Board', 'Site', ['ignore_request' => true]);
        } elseif ($view === 'leaderboard') {
            $model = $this->getModel('Leaderboard', 'Site', ['ignore_request' => true]);
        } else {
            $model = $this->getModel('Games', 'Site', ['ignore_request' => true]);
        }

        $viewObj->setModel($model, true);
        $viewObj->display();
    }
}
