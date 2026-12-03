<?php

namespace Ymmude\Plugin\Content\Ymmudechess\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\Event\SubscriberInterface;

class Ymmudechess extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'replaceShortcodes',
        ];
    }

    public function replaceShortcodes(ContentPrepareEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $context = $event->getContext();

        if (!in_array($context, ['com_content.article', 'com_content.featured'], true)) {
            return;
        }

        $item = $event->getItem();

        if (!$item || !isset($item->text)) {
            return;
        }

        $this->loadLanguage();

        $item->text = preg_replace_callback('/\{ymmudechess\s+([^}]*)\}/i', function ($match) {
            $attrs = [];

            if (preg_match_all('/(\w+)="([^"]*)"/', $match[1], $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $pair) {
                    $attrs[strtolower($pair[1])] = $pair[2];
                }
            }

            $mode   = $attrs['mode'] ?? 'link';
            $gameId = (int) ($attrs['game'] ?? 0);
            $width  = preg_replace('/[^0-9a-zA-Z%]/', '', $attrs['width'] ?? '100%');
            $height = preg_replace('/[^0-9a-zA-Z%]/', '', $attrs['height'] ?? '540');

            if ($mode === 'challenge') {
                $url = htmlspecialchars(
                    Route::_('index.php?option=com_ymmudechess&view=board&task=new&type=human'),
                    ENT_QUOTES,
                    'UTF-8'
                );

                return sprintf(
                    '<p><a class="btn btn-primary" href="%s">%s</a></p>',
                    $url,
                    Text::_('PLG_CONTENT_YMMUDECHESS_CHALLENGE')
                );
            }

            if (!$gameId) {
                return sprintf(
                    '<p class="alert alert-warning">%s</p>',
                    Text::_('PLG_CONTENT_YMMUDECHESS_NO_GAME')
                );
            }

            $url = htmlspecialchars(
                Route::_('index.php?option=com_ymmudechess&view=board&id=' . $gameId),
                ENT_QUOTES,
                'UTF-8'
            );

            if ($mode === 'board') {
                return sprintf(
                    '<iframe src="%s" width="%s" height="%s" style="border:0;max-width:100%%" loading="lazy" title="%s"></iframe>',
                    $url,
                    $width,
                    $height,
                    Text::_('PLG_CONTENT_YMMUDECHESS_FRAME_TITLE')
                );
            }

            return sprintf(
                '<p><a class="btn btn-primary" href="%s">%s</a></p>',
                $url,
                Text::sprintf('PLG_CONTENT_YMMUDECHESS_PLAY_GAME', $gameId)
            );
        }, $item->text);
    }
}
