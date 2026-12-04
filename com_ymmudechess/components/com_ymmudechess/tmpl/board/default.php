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

  <?php
  $viewerIsWhite = ($playerColor ?: 'w') === 'w';
  $topName    = $viewerIsWhite ? ($this->blackName ?? 'Computer') : ($this->whiteName ?? 'Guest');
  $bottomName = $viewerIsWhite ? ($this->whiteName ?? 'Guest') : ($this->blackName ?? 'Computer');
  $topColorClass    = $viewerIsWhite ? 'b' : 'w';
  $bottomColorClass = $viewerIsWhite ? 'w' : 'b';
  ?>
  <div class="ymm-table-layout">
   <div class="ymm-table-main">
  <div class="ymm-playerbar top">
    <span class="ymm-pname"><?php echo htmlspecialchars($topName, ENT_QUOTES, 'UTF-8'); ?></span>
    <span class="ymm-clock" id="ymm-clock-<?php echo $topColorClass; ?>"><span class="ymm-clock-time" id="ymm-clock-time-<?php echo $topColorClass; ?>">--:--</span></span>
  </div>
  <div class="ymmudechess-board-wrap">
    <div id="ymmudechess-board"></div>
  </div>
  <div class="ymm-playerbar bottom">
    <span class="ymm-pname"><?php echo htmlspecialchars($bottomName, ENT_QUOTES, 'UTF-8'); ?></span>
    <span class="ymm-clock" id="ymm-clock-<?php echo $bottomColorClass; ?>"><span class="ymm-clock-time" id="ymm-clock-time-<?php echo $bottomColorClass; ?>">--:--</span></span>
  </div>

  <div class="ymmudechess-toolbar">
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="resign" data-statuses="active"><?php echo Text::_('COM_YMMUDECHESS_RESIGN'); ?></button>
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="draw" data-statuses="active"><?php echo Text::_('COM_YMMUDECHESS_DRAW'); ?></button>
    <button type="button" class="ymmudechess-btn secondary" data-ymmudaction="rematch" data-statuses="finished draw"><?php echo Text::_('COM_YMMUDECHESS_REMATCH'); ?></button>
  </div>
   </div>

   <aside class="ymm-chat" id="ymm-chat">
     <div class="ymm-chat-head">
       <span class="ymm-chat-title">&#9822; <?php echo Text::_('COM_YMMUDECHESS_CHAT'); ?></span>
     </div>
     <div class="ymm-chat-log" id="ymm-chat-log" role="log" aria-live="polite" aria-relevant="additions"
          data-empty="<?php echo Text::_('COM_YMMUDECHESS_CHAT_EMPTY'); ?>"
          data-failed="<?php echo Text::_('COM_YMMUDECHESS_CHAT_FAILED'); ?>"></div>
     <div class="ymm-chat-notice" id="ymm-chat-notice" style="display:none"></div>
     <form class="ymm-chat-form" id="ymm-chat-form" autocomplete="off">
       <input type="text" id="ymm-chat-input" class="ymm-chat-input" maxlength="500" disabled
              placeholder="<?php echo Text::_('COM_YMMUDECHESS_CHAT_PLACEHOLDER'); ?>"
              aria-label="<?php echo Text::_('COM_YMMUDECHESS_CHAT_PLACEHOLDER'); ?>">
       <button type="submit" class="ymmudechess-btn ymm-chat-send" id="ymm-chat-send" disabled><?php echo Text::_('COM_YMMUDECHESS_CHAT_SEND'); ?></button>
     </form>
   </aside>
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
