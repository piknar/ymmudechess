<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

if ($layout === 'leaderboard') {
    include __DIR__ . '/leaderboard.php';

    return;
}

include __DIR__ . '/quickplay.php';
