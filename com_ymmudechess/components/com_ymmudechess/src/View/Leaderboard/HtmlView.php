<?php

namespace Ymmude\Component\Chess\Site\View\Leaderboard;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        if (!($this->getDocument() instanceof \Joomla\CMS\Document\HtmlDocument)) {
            return;
        }

        /** @var \Ymmude\Component\Chess\Site\Model\LeaderboardModel $model */
        $model = $this->getModel();
        $this->players = $model->getTopPlayers(25);

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->useStyle('com_ymmudechess.site');

        parent::display($tpl);
    }
}
