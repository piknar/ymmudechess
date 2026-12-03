<?php

namespace Ymmude\Component\Chess\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class LeaderboardModel extends BaseDatabaseModel
{
    public function getTopPlayers(int $limit = 20): array
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select(['p.user_id', 'p.rating', 'p.games_played', 'p.wins', 'p.losses', 'p.draws', 'u.username', 'u.name'])
            ->from($db->quoteName('#__ymmudechess_players', 'p'))
            ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('p.user_id'))
            ->order($db->quoteName('p.rating') . ' DESC')
            ->setLimit($limit);
        $db->setQuery($q);

        return $db->loadObjectList() ?: [];
    }
}
