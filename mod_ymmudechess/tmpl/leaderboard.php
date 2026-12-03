<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$document = $app->getDocument();
$wa = $document->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('mod_ymmudechess');
$wa->useStyle('mod_ymmudechess.style');
?>
<div class="mod-ymmudechess mod-ymmudechess--leaderboard">
    <h4 class="mod-ymmudechess__title"><?php echo Text::_('MOD_YMMUDECHESS_LEADERBOARD_TITLE'); ?></h4>

    <?php if (!$leaderboard) : ?>
        <p class="mod-ymmudechess__empty"><?php echo Text::_('MOD_YMMUDECHESS_NO_PLAYERS'); ?></p>
    <?php else : ?>
        <ol class="mod-ymmudechess__list">
            <?php foreach ($leaderboard as $rank => $entry) : ?>
                <li>
                    <span class="mod-ymmudechess__rank"><?php echo (int) $rank + 1; ?>.</span>
                    <span class="mod-ymmudechess__name"><?php echo htmlspecialchars($entry->handle, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="mod-ymmudechess__rating"><?php echo (int) $entry->rating; ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>
