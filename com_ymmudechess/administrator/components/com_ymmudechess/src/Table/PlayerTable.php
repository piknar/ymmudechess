<?php

namespace Ymmude\Component\Chess\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;

\defined('_JEXEC') or die;

class PlayerTable extends Table
{
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__ymmudechess_players', 'id', $db);
    }
}
