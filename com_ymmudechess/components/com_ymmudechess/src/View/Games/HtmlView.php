<?php

namespace Ymmude\Component\Chess\Site\View\Games;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        if (!($this->getDocument() instanceof \Joomla\CMS\Document\HtmlDocument)) {
            return;
        }

        /** @var \Ymmude\Component\Chess\Site\Model\GamesModel $model */
        $model = $this->getModel();
        $this->games = $model->getRecentGames(20);

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->useStyle('com_ymmudechess.site');
        $wa->useScript('com_ymmudechess.board');

        $this->getDocument()->addScriptOptions('com_ymmudechess.games', [
            'root'      => Uri::root(true) . '/index.php',
            'csrfToken' => Session::getFormToken(),
        ]);

        parent::display($tpl);
    }
}
