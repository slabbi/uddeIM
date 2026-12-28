<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\Modern;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessageHelper;
use Kunena\Forum\Libraries\Icons\KunenaIcons;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/**
 * The button to write a private message to the author of a post.
 */
final class MessageButton
{
    private const REFERENCE = 'kunena:';

    /** Nothing for guests, for the user self, and for an author who cannot get messages. */
    public static function render(\uddeIMAPI $api, KunenaMessage $message): string
    {
        $authorId = (int) $message->userid;
        $user = Factory::getApplication()->getIdentity();
        if (!$user || $user->guest || $authorId <= 0 || $authorId === (int) $user->id) {
            return '';
        }
        $author = KunenaUserHelper::get($authorId);
        if (!$author->exists() || $author->isBlocked() || !self::canWriteTo($api, (int) $user->id, $authorId)) {
            return '';
        }

        // With these attributes the form opens below the post. Without them the link opens the full form.
        $quick = $api->getQuickMessageAttributes($authorId, 'inline');
        // The message gets the title of the topic, with a link to the post.
        $about = self::REFERENCE . (int) $message->id;
        $title = htmlspecialchars((string) $message->getTopic()->subject, ENT_QUOTES, 'UTF-8');

        return ' <a class="btn btn-outline-primary border udde-forum-button" rel="nofollow" href="' . Route::_($api->getLinkToCompose($authorId) . '&about=' . $about) . '"'
            . ($quick === '' ? '' : $quick . ' data-uddeim-quick-place=".message, .row" data-uddeim-quick-about="' . $about
                . '" data-uddeim-quick-about-title="' . $title . '"') . '>' . KunenaIcons::pm() . ' '
            . Text::_('PLG_SYSTEM_UDDEIMMODERN_WRITE') . '</a>';
    }

    /** Is there any point in a button? For the other reasons the form tells the user why. A topic has many posts of the same author. */
    private static function canWriteTo(\uddeIMAPI $api, int $userId, int $authorId): bool
    {
        static $answers = [];

        return $answers[$userId][$authorId] ??= $api->canSendMessage($userId, $authorId, $reason) || !\in_array($reason, ['banned', 'group'], true);
    }

    /**
     * Title and address of the post that a private message is about.
     *
     * @return array{0: string, 1: string}|null null when it is not a post, or when the user may not read it
     */
    public static function describePost(string $reference): ?array
    {
        if (!preg_match('/\A' . self::REFERENCE . '(\d+)\z/', $reference, $match)) {
            return null;
        }

        $message = KunenaMessageHelper::get((int) $match[1]);
        if (!$message->exists() || !$message->isAuthorised('read')) {
            return null;
        }

        return [
            (string) $message->getTopic()->subject,
            // Without a menu item: Kunena finds the page, also after the menu has changed.
            'index.php?option=com_kunena&view=topic&catid=' . (int) $message->catid . '&id=' . (int) $message->thread
                . '&mesid=' . (int) $message->id . '#' . (int) $message->id,
        ];
    }
}
