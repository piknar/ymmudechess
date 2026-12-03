<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$players = $this->players ?? [];
?>
<div class="ymmudechess ymmudechess-leaderboard">
  <h2><?php echo Text::_('COM_YMMUDECHESS_LEADERBOARD'); ?></h2>
  <?php if (empty($players)) : ?>
    <p><?php echo Text::_('COM_YMMUDECHESS_NO_PLAYERS'); ?></p>
  <?php else : ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo Text::_('COM_YMMUDECHESS_PLAYER'); ?></th>
          <th><?php echo Text::_('COM_YMMUDECHESS_RATING'); ?></th>
          <th><?php echo Text::_('COM_YMMUDECHESS_GAMES'); ?></th>
          <th><?php echo Text::_('COM_YMMUDECHESS_WINS'); ?></th>
          <th><?php echo Text::_('COM_YMMUDECHESS_LOSSES'); ?></th>
          <th><?php echo Text::_('COM_YMMUDECHESS_DRAWS'); ?></th>
        </tr>
      </thead>
      <tbody>
      <?php $rank = 1; foreach ($players as $p) : ?>
        <tr>
          <td><?php echo $rank++; ?></td>
          <td><?php echo htmlspecialchars($p->name ?: $p->username ?: Text::_('COM_YMMUDECHESS_UNKNOWN'), ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo (int) $p->rating; ?></td>
          <td><?php echo (int) $p->games_played; ?></td>
          <td><?php echo (int) $p->wins; ?></td>
          <td><?php echo (int) $p->losses; ?></td>
          <td><?php echo (int) $p->draws; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
