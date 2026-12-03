<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var object $game */
$game = $this->game ?? null;
$moves = $this->moves ?? [];
$playerColor = $this->playerColor ?? null;
$isPlayer = $this->isPlayer ?? false;
$canJoin = $this->canJoin ?? false;
$isTurn = $this->isTurn ?? false;
$shareUrl = $this->shareUrl ?? '';
?>

<div class="ymmudechess" data-game-id="<?php echo (int) $game->id; ?>">
  <h2><?php echo $game->type === 'bot' ? Text::_('COM_YMMUDECHESS_PLAY_VS_BOT') : Text::_('COM_YMMUDECHESS_GAME'); ?></h2>

  <div class="ymmudechess-status" id="ymmudechess-status">
    <?php
    if ($game->status === 'waiting') :
      echo Text::_('COM_YMMUDECHESS_STATUS_WAITING');
    elseif ($game->status === 'finished') :
      echo Text::_('COM_YMMUDECHESS_GAME_OVER');
    elseif ($game->status === 'draw') :
      echo Text::_('COM_YMMUDECHESS_DRAW');
    else :
      echo $isTurn ? Text::_('COM_YMMUDECHESS_YOUR_TURN') : Text::_('COM_YMMUDECHESS_OPPONENT_TURN');
    endif;
    ?>
  </div>

  <?php if ($game->status === 'waiting') : ?>
    <div class="ymmudechess-card">
      <p><?php echo Text::_('COM_YMMUDECHESS_WAITING_FOR_PLAYER'); ?></p>
      <?php if ($shareUrl) : ?>
        <p><strong><?php echo Text::_('COM_YMMUDECHESS_SHARE_LINK'); ?></strong></p>
        <input type="text" readonly value="<?php echo htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8'); ?>" class="ymmudechess-share-input" onclick="this.select();">
      <?php endif; ?>
      <?php if ($canJoin) : ?>
        <button type="button" class="ymmudechess-btn" data-ymmudaction="join"><?php echo Text::_('COM_YMMUDECHESS_JOIN'); ?></button>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="ymmudechess-clocks" id="ymmudechess-clocks">
    <div class="ymm-clock" id="ymm-clock-b"><span class="ymm-clock-time" id="ymm-clock-time-b">--:--</span></div>
    <div class="ymm-clock" id="ymm-clock-w"><span class="ymm-clock-time" id="ymm-clock-time-w">--:--</span></div>
  </div>
  <div class="ymmudechess-board-wrap">
    <div id="ymmudechess-board"></div>
  </div>

  <div class="ymmudechess-toolbar">
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="resign" data-statuses="active"><?php echo Text::_('COM_YMMUDECHESS_RESIGN'); ?></button>
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="draw" data-statuses="active"><?php echo Text::_('COM_YMMUDECHESS_DRAW'); ?></button>
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="rematch" data-statuses="finished draw"><?php echo Text::_('COM_YMMUDECHESS_REMATCH'); ?></button>
  </div>

  <div class="ymmudechess-moves" id="ymmudechess-moves-wrap">
    <h3><?php echo Text::_('COM_YMMUDECHESS_MOVE_LIST'); ?></h3>
    <table id="ymmudechess-moves-table">
      <thead>
        <tr><th>#</th><th><?php echo Text::_('COM_YMMUDECHESS_WHITE'); ?></th><th><?php echo Text::_('COM_YMMUDECHESS_BLACK'); ?></th></tr>
      </thead>
      <tbody id="ymmudechess-moves-body"></tbody>
    </table>
  </div>
</div>
