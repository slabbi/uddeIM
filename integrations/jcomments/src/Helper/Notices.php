<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJcomments\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Registry\Registry;

/**
 * Puts notices about comments in the inbox of uddeIM: for the author of the comment above it and of the article.
 */
final class Notices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'JComments';

    private const MAX_TEXT = 200;

    /** @param int $actorId the user who writes or publishes the comment, or 0 */
    public function __construct(private \uddeIMAPI $api, private Registry $params, private int $actorId)
    {
    }

    public function send(object $comment): void
    {
        $parentId = (int) $comment->parent_userid;
        $ownerId  = (int) $comment->owner_userid;
        $replies  = (bool) $this->params->get('replies', 1);

        if ($replies) {
            $this->sendTo($parentId, $comment, 'REPLY');
        }

        // One notice is enough for an author who also wrote the comment above it.
        if ($this->params->get('owner', 0) && !($replies && $ownerId === $parentId)) {
            $this->sendTo($ownerId, $comment, 'COMMENT');
        }
    }

    private function sendTo(int $userId, object $comment, string $key): void
    {
        // Nobody needs a notice about the own comment, or about a comment that this person publishes.
        if (!$userId || \in_array($userId, [(int) $comment->userid, $this->actorId], true)) {
            return;
        }

        $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);

        // The article and its category. JComments stores no access level for some extensions.
        $levels = array_filter([(int) $comment->access, (int) $comment->article_access, (int) $comment->category_access]);

        if (!$user->id || array_diff($levels, $user->getAuthorisedViewLevels())) {
            return;
        }

        $language = $this->getLanguage($user);
        $prefix   = 'PLG_SYSTEM_UDDEIM_JCOMMENTS_';
        $anchor   = '#comment-' . (int) $comment->id . ']';

        // uddeIM has no subjects. The title of the article comes first, so that the list of messages shows it.
        $lines = [
            \sprintf(
                $language->_($prefix . $key),
                '[b]' . self::plain((string) $comment->title) . '[/b]',
                $this->getName($comment, $language)
            ),
            '',
        ];
        $text = self::getExcerpt((string) $comment->comment);

        if ($text !== '') {
            array_push($lines, $text, '');
        }

        $lines[] = '[topurl=' . self::getAddress((string) $comment->link) . $anchor . $language->_($prefix . 'OPEN') . '[/topurl]';

        // JComments can tell about the same comment again, for example when it is published for the second time.
        $this->api->sendNotice(
            (int) $user->id,
            self::SENDER,
            implode("\n", $lines),
            (int) $comment->userid,
            24 * max(0, (int) $this->params->get('notice_days', 30)),
            $anchor
        );
    }

    /** JComments stores the address from the root of the domain. */
    private static function getAddress(string $link): string
    {
        $link = strtr(html_entity_decode($link), ['[' => '%5B', ']' => '%5D']);

        return preg_match('~\Ahttps?://~i', $link)
            ? $link
            : Uri::getInstance(Uri::root())->toString(['scheme', 'host', 'port']) . '/' . ltrim($link, '/');
    }

    /** The start of the comment, without quotes, hidden text and BB code. */
    private static function getExcerpt(string $text): string
    {
        // Quotes can be in each other, so begin with the inner one.
        do {
            $text = (string) preg_replace('~\[(quote|hide)\b[^\]]*\](?:(?!\[\1\b).)*?\[/\1\]~isu', ' ', $text, -1, $count);
        } while ($count);

        $text = (string) preg_replace('~<br\s*/?>|\[/?[a-z*][^\]]*\]~iu', ' ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES);

        // The list of forbidden words of JComments. In the administrator it is not always loaded.
        require_once JPATH_SITE . '/components/com_jcomments/classes/text.php';
        $text = self::plain((string) \JCommentsText::censor($text));

        return mb_strlen($text) > self::MAX_TEXT ? rtrim(mb_substr($text, 0, self::MAX_TEXT - 1)) . '…' : $text;
    }

    /** A user as uddeIM shows users, or the name that a visitor typed. */
    private function getName(object $comment, Language $language): string
    {
        $userId = (int) $comment->userid;
        $name   = $userId ? (string) \uddeIMgetNameFromID($userId, $this->api->getConfiguration()) : '';
        $name   = self::plain($name !== '' ? $name : (string) $comment->name);

        return $name !== '' && $name !== 'Guest' ? $name : $language->_('PLG_SYSTEM_UDDEIM_JCOMMENTS_GUEST');
    }

    /** A text on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who writes the comment. */
    private function getLanguage(User $user): Language
    {
        $tag      = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

        // English first, for a language without a translation.
        foreach (array_unique(['en-GB', $tag]) as $name) {
            $language->load('plg_system_uddeim_jcomments', \dirname(__DIR__, 2), $name, true, false);
        }

        return $language;
    }
}
