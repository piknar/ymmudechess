<?php

namespace Ymmude\Component\Chess\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class GamesModel extends BaseDatabaseModel
{
    public function getRecentGames(int $limit = 12): array
    {
        $db = $this->getDbo();
        $q  = $db->getQuery(true)
            ->select(['g.id', 'g.title', 'g.type', 'g.status', 'g.result', 'g.white_user_id', 'g.black_user_id', 'g.created'])
            ->from($db->quoteName('#__ymmudechess_games', 'g'))
            ->order($db->quoteName('g.created') . ' DESC')
            ->setLimit($limit);
        $db->setQuery($q);

        return $db->loadObjectList() ?: [];
    }
}
