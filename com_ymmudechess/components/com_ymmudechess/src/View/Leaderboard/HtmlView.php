<?php

namespace Ymmude\Component\Chess\Site\View\Leaderboard;

\defined('_JEXEC') or die;

use Joomla\CMS\Document\DocumentAwareInterface;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView implements DocumentAwareInterface
{
    public function display($tpl = null)
    {
        /** @var \Ymmude\Component\Chess\Site\Model\LeaderboardModel $model */
        $model = $this->getModel();
        $this->players = $model->getTopPlayers(25);

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->useStyle('com_ymmudechess.site');

        parent::display($tpl);
    }
}
