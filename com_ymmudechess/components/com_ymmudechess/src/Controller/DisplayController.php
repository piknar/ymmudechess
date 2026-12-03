<?php

namespace Ymmude\Component\Chess\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $input = $this->input;
        $view  = $input->getCmd('view', 'games');
        $app   = Factory::getApplication();

        if ($view === 'board' && $input->getInt('new') === 1) {
            $type   = $input->getCmd('type', 'bot');
            $level  = max(1, min(20, (int) $input->getInt('level', 3)));
            $userId = (int) $app->getIdentity()->id;

            /** @var \Ymmude\Component\Chess\Site\Model\BoardModel $model */
            $model = $this->getModel('Board', 'Site', ['ignore_request' => true]);
            $id = $type === 'human' ? $model->createHumanGame($userId) : $model->createBotGame($userId, $level);

            if ($id === 0) {
                throw new \RuntimeException(Text::_('COM_YMMUDECHESS_ERROR_LOGIN_REQUIRED'), 403);
            }

            $this->setRedirect(Route::_('index.php?option=com_ymmudechess&view=board&id=' . $id, false));

            return;
        }

        $viewObj = $this->getView($view, 'html');

        if ($view === 'board') {
            $model = $this->getModel('Board', 'Site', ['ignore_request' => true]);
        } elseif ($view === 'leaderboard') {
            $model = $this->getModel('Leaderboard', 'Site', ['ignore_request' => true]);
        } else {
            $model = $this->getModel('Games', 'Site', ['ignore_request' => true]);
        }

        $viewObj->setModel($model, true);

        if (method_exists($viewObj, 'setDocument')) {
            $viewObj->setDocument($app->getDocument());
        }

        $viewObj->display();
    }
}
