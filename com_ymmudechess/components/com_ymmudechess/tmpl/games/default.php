<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$games = $this->games ?? [];
?>
<div class="ymmudechess">
  <h2><?php echo Text::_('COM_YMMUDECHESS_GAMES'); ?></h2>

  <div class="ymmudechess-card">
    <form class="ymmudechess-form" method="get" action="<?php echo Route::_('index.php?option=com_ymmudechess&view=board&new=1', false); ?>">
      <input type="hidden" name="option" value="com_ymmudechess">
      <input type="hidden" name="view" value="board">
      <input type="hidden" name="new" value="1">
      <input type="hidden" name="type" value="bot">
      <label for="ymmudechess-level"><?php echo Text::_('COM_YMMUDECHESS_DIFFICULTY'); ?></label>
      <select id="ymmudechess-level" name="level">
        <option value="1"><?php echo Text::_('COM_YMMUDECHESS_LEVEL_EASY'); ?></option>
        <option value="3" selected><?php echo Text::_('COM_YMMUDECHESS_LEVEL_MEDIUM'); ?></option>
        <option value="8"><?php echo Text::_('COM_YMMUDECHESS_LEVEL_HARD'); ?></option>
      </select>
      <label for="ymmudechess-tc"><?php echo Text::_('COM_YMMUDECHESS_TIME_CONTROL'); ?></label>
      <select id="ymmudechess-tc" name="tc">
        <option value="60"><?php echo Text::_('COM_YMMUDECHESS_TC_60'); ?></option>
        <option value="30"><?php echo Text::_('COM_YMMUDECHESS_TC_30'); ?></option>
        <option value="10" selected><?php echo Text::_('COM_YMMUDECHESS_TC_10'); ?></option>
        <option value="5"><?php echo Text::_('COM_YMMUDECHESS_TC_5'); ?></option>
        <option value="1"><?php echo Text::_('COM_YMMUDECHESS_TC_1'); ?></option>
        <option value="0"><?php echo Text::_('COM_YMMUDECHESS_TC_UNLIMITED'); ?></option>
      </select>
      <button type="submit" class="ymmudechess-btn"><?php echo Text::_('COM_YMMUDECHESS_PLAY_VS_BOT'); ?></button>
    </form>
  </div>

  <div class="ymmudechess-card">
    <form class="ymmudechess-form" method="get" action="<?php echo Route::_('index.php?option=com_ymmudechess&view=board&new=1', false); ?>">
      <input type="hidden" name="option" value="com_ymmudechess">
      <input type="hidden" name="view" value="board">
      <input type="hidden" name="new" value="1">
      <input type="hidden" name="type" value="human">
      <button type="submit" class="ymmudechess-btn"><?php echo Text::_('COM_YMMUDECHESS_PLAY_VS_HUMAN'); ?></button>
    </form>
    <p class="ymmudechess-hint"><?php echo Text::_('COM_YMMUDECHESS_LOGIN_NOTICE'); ?></p>
  </div>

  <div class="ymmudechess-games-list">
    <h3><?php echo Text::_('COM_YMMUDECHESS_RECENT_GAMES'); ?></h3>
    <?php if (empty($games)) : ?>
      <p><?php echo Text::_('COM_YMMUDECHESS_NO_GAMES'); ?></p>
    <?php else :
      $pending = 0;
      $played  = 0;
      foreach ($games as $g) {
          if (in_array($g->status, ['waiting', 'active'], true)) { $pending++; } else { $played++; }
      }
    ?>
    <div class="ymm-games-tabs" role="tablist">
      <button type="button" class="ymm-games-tab is-active" data-ymm-tab="pending" role="tab" aria-selected="true">
        <?php echo Text::_('COM_YMMUDECHESS_TAB_PENDING'); ?> (<span id="ymm-count-pending"><?php echo (int) $pending; ?></span>)
      </button>
      <button type="button" class="ymm-games-tab" data-ymm-tab="played" role="tab" aria-selected="false">
        <?php echo Text::_('COM_YMMUDECHESS_TAB_PLAYED'); ?> (<span id="ymm-count-played"><?php echo (int) $played; ?></span>)
      </button>
    </div>
    <table class="ymm-games-table" id="ymm-games-table">
        <thead>
          <tr><th>ID</th><th><?php echo Text::_('COM_YMMUDECHESS_TYPE'); ?></th><th><?php echo Text::_('COM_YMMUDECHESS_STATUS'); ?></th><th><?php echo Text::_('COM_YMMUDECHESS_RESULT'); ?></th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($games as $g) :
            $bucket = in_array($g->status, ['waiting', 'active'], true) ? 'pending' : 'played';
        ?>
          <tr data-bucket="<?php echo $bucket; ?>">
            <td><?php echo (int) $g->id; ?></td>
            <td><?php echo $g->type === 'bot' ? Text::_('COM_YMMUDECHESS_BOT') : Text::_('COM_YMMUDECHESS_HUMAN'); ?></td>
            <td><span class="ymmudechess-badge"><?php echo htmlspecialchars($g->status, ENT_QUOTES, 'UTF-8'); ?></span></td>
            <td><?php echo htmlspecialchars($g->result ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
            <td><a class="ymmudechess-btn" href="<?php echo Route::_('index.php?option=com_ymmudechess&view=board&id=' . (int) $g->id, false); ?>"><?php echo Text::_('COM_YMMUDECHESS_OPEN'); ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <noscript><style>.ymm-games-tabs{display:none!important}</style></noscript>
    <?php endif; ?>
  </div>
</div>
<script>
(function () {
  var tabs = document.querySelectorAll('.ymm-games-tab');
  if (!tabs.length) { return; }
  function activate(name) {
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-ymm-tab') === name;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    document.querySelectorAll('#ymm-games-table tbody tr').forEach(function (tr) {
      tr.style.display = tr.getAttribute('data-bucket') === name ? '' : 'none';
    });
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function () { activate(t.getAttribute('data-ymm-tab')); });
  });
  activate('pending');
})();
</script>
