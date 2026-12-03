<?php

namespace Ymmude\Component\Chess\Site\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterInterface;
use Joomla\CMS\Categories\CategoryFactoryInterface;
use Joomla\Database\DatabaseInterface;

class Router implements RouterInterface
{
    private $categoryFactory;
    private $db;

    public function __construct($application, $menu, CategoryFactoryInterface $categoryFactory, DatabaseInterface $db)
    {
        $this->categoryFactory = $categoryFactory;
        $this->db = $db;
    }

    public function build(&$query)
    {
        $segments = [];

        if (isset($query['view'])) {
            $view = $query['view'];
            unset($query['view']);

            if ($view === 'board') {
                if (!empty($query['id'])) {
                    $segments[] = 'game';
                    $segments[] = (int) $query['id'];
                    unset($query['id']);
                } elseif (!empty($query['new'])) {
                    $segments[] = 'play';
                    unset($query['new']);
                } else {
                    $segments[] = 'board';
                }
            } else {
                $segments[] = $view;
            }
        }

        unset($query['option']);

        return $segments;
    }

    public function parse(&$segments)
    {
        if (empty($segments)) {
            return [];
        }

        $vars = [];
        $first = array_shift($segments);

        switch ($first) {
            case 'play':
                $vars['view'] = 'board';
                $vars['new'] = 1;
                break;
            case 'game':
                $vars['view'] = 'board';
                if (isset($segments[0]) && ctype_digit((string) $segments[0])) {
                    $vars['id'] = (int) array_shift($segments);
                }
                break;
            case 'board':
                $vars['view'] = 'board';
                break;
            case 'leaderboard':
                $vars['view'] = 'leaderboard';
                break;
            case 'games':
                $vars['view'] = 'games';
                break;
            default:
                $vars['view'] = 'games';
                break;
        }

        return $vars;
    }

    public function preprocess($query)
    {
        return $query;
    }
}
