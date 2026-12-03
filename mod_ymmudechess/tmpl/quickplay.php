<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$document = $app->getDocument();
$wa = $document->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('mod_ymmudechess');
$wa->useStyle('mod_ymmudechess.style');
?>
<div class="mod-ymmudechess mod-ymmudechess--quickplay">
    <h4 class="mod-ymmudechess__title"><?php echo Text::_('MOD_YMMUDECHESS_QUICKPLAY_TITLE'); ?></h4>

    <?php if ($player) : ?>
        <p class="mod-ymmudechess__meta">
            <?php echo Text::sprintf('MOD_YMMUDECHESS_RATING', (int) $player->rating); ?>
            <span class="mod-ymmudechess__record"><?php echo Text::sprintf('MOD_YMMUDECHESS_RECORD', (int) $player->wins, (int) $player->losses, (int) $player->draws); ?></span>
        </p>
    <?php endif; ?>

    <a class="btn btn-primary mod-ymmudechess__button" href="<?php echo htmlspecialchars($boardLink, ENT_QUOTES, 'UTF-8'); ?>">
        <?php echo Text::_('MOD_YMMUDECHESS_PLAY_COMPUTER'); ?>
    </a>
</div>
