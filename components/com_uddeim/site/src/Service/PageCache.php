<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Factory;

/** The plugin "System - Page Cache" of Joomla, which gives all guests the same copy of a page. */
final class PageCache
{
    /** Keeps the current page out of the cache, for a page that is only right for this guest or this moment. */
    public static function exclude(): void
    {
        Factory::getApplication()->getDispatcher()->addListener(
            'onPageCacheIsExcluded',
            static fn (IsExcludedEvent $event) => $event->addResult(true)
        );
    }
}
