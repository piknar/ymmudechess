<?php

namespace Ymmude\Module\Ymmudechess\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

class QuickplayHelper
{
    public function getBoardLink(int $level): string
    {
        return Route::_('index.php?option=com_ymmudechess&view=board&task=new&ai=1&level=' . max(1, $level));
    }

    public function getPlayer(int $userId): ?\stdClass
    {
        if (!$userId) {
            return null;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ymmudechess_players'))
            ->where($db->quoteName('user_id') . ' = ' . $userId);

        $db->setQuery($query);

        return $db->loadObject() ?: null;
    }

    public function getLeaderboard(int $limit = 5): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ymmudechess_players'))
            ->order($db->quoteName('rating') . ' DESC')
            ->setLimit(max(1, min(20, $limit)));

        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }
}
