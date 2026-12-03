<?php

namespace Ymmude\Component\Chess\Site\View\Games;

\defined('_JEXEC') or die;

use Joomla\CMS\Document\DocumentAwareInterface;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class HtmlView extends BaseHtmlView implements DocumentAwareInterface
{
    public function display($tpl = null)
    {
        /** @var \Ymmude\Component\Chess\Site\Model\GamesModel $model */
        $model = $this->getModel();
        $this->games = $model->getRecentGames(20);

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->useStyle('com_ymmudechess.site');
        $wa->useScript('com_ymmudechess.site');

        $this->getDocument()->addScriptOptions('com_ymmudechess.games', [
            'root'      => Uri::root(true) . '/index.php',
            'csrfToken' => Session::getFormToken(),
        ]);

        parent::display($tpl);
    }
}
