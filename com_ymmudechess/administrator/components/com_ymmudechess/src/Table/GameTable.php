<?php

namespace Ymmude\Component\Chess\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;

\defined('_JEXEC') or die;

class GameTable extends Table
{
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__ymmudechess_games', 'id', $db);
    }
}
