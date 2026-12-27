<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\Modern;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Kunena\Forum\Libraries\Icons\KunenaIcons;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/**
 * The button to write a private message to the author of a post.
 */
final class MessageButton
{
    /** Nothing for guests, for the user self, and for an author who cannot get messages. */
    public static function render(\uddeIMAPI $api, int $authorId): string
    {
        $user = Factory::getApplication()->getIdentity();
        if (!$user || $user->guest || $authorId <= 0 || $authorId === (int) $user->id) {
            return '';
        }
        $author = KunenaUserHelper::get($authorId);
        if (!$author->exists() || $author->isBlocked()) {
            return '';
        }

        // With these attributes the form opens below the post. Without them the link opens the full form.
        $quick = $api->getQuickMessageAttributes($authorId, 'inline');

        return ' <a class="btn btn-outline-primary border udde-forum-button" rel="nofollow" href="' . Route::_($api->getLinkToCompose($authorId)) . '"'
            . ($quick === '' ? '' : $quick . ' data-uddeim-quick-place=".message, .row"') . '>' . KunenaIcons::pm() . ' '
            . Text::_('PLG_SYSTEM_UDDEIMMODERN_WRITE') . '</a>';
    }
}
