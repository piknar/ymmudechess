<?php

namespace Ymmude\Module\Ymmudechess\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\Registry\Registry;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        /** @var Registry $params */
        $params = $data['params'];
        $helper = $this->getHelperFactory()->getHelper('QuickplayHelper');

        $userId = (int) ($this->app->getIdentity()->id ?? 0);

        $data['player']      = $helper->getPlayer($userId);
        $data['boardLink']   = $helper->getBoardLink((int) $params->get('difficulty', 3));
        $data['leaderboard'] = $helper->getLeaderboard((int) $params->get('limit', 5));
        $data['layout']      = $params->get('layout', 'quickplay');

        return $data;
    }
}
