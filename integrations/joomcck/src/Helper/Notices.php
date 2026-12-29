<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJoomcck\Helper;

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
 * Puts the notices of JoomCCK in the inbox of uddeIM. JoomCCK chooses who gets a notice, also by the settings of each user.
 */
final class Notices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'JoomCCK';

    private const TYPES = ['comment_new', 'comment_reply', 'comment_approved', 'record_new', 'record_approved', 'record_unpublished', 'record_expired'];

    /** @var Language[] */
    private array $languages = [];

    public function __construct(private \uddeIMAPI $api, private Registry $params, private Records $records)
    {
    }

    /** @param array $notice what JoomCCK stores: type, record_id, comment_id, eventer */
    public function send(int $userId, array $notice): bool
    {
        $type     = (string) ($notice['type'] ?? '');
        $causedBy = (int) ($notice['eventer'] ?? 0);

        if (
            !\in_array($type, self::TYPES, true) || !\in_array($type, (array) $this->params->get('notice_types') ?: self::TYPES, true)
            || $userId < 1 || $userId === $causedBy
        ) {
            return false;
        }

        $users  = Factory::getContainer()->get(UserFactoryInterface::class);
        $user   = $users->loadUserById($userId);
        $record = $this->records->find((int) ($notice['record_id'] ?? 0));

        // The title must not reach a user who may not open the record.
        if (!$user->id || !$record || !$this->records->mayRead($record, $user, $type === 'record_new')) {
            return false;
        }

        $address   = Uri::root() . Records::getLink((int) $record->id);
        $commentId = (int) ($notice['comment_id'] ?? 0);

        // Not every reader of the record sees each comment. The notice would tell who wrote a hidden one.
        if (
            $commentId && \in_array($type, ['comment_new', 'comment_reply'], true)
            && !$this->records->mayReadComment($commentId, $record, $user, $type === 'comment_reply')
        ) {
            return false;
        }

        $link      = $address . ($commentId ? '#comment' . $commentId . '-container' : '');
        $language  = $this->getLanguage($user);
        $name      = $causedBy ? Records::getUserName($record, $users->loadUserById($causedBy)) : '';
        $text      = \sprintf(
            $language->_('PLG_SYSTEM_UDDEIM_JOOMCCK_NOTICE_' . strtoupper($type)),
            self::plain($name) ?: $language->_('PLG_SYSTEM_UDDEIM_JOOMCCK_GUEST'),
            // uddeIM has no subjects. The title comes first, so that the list of messages shows it.
            '[b]' . self::plain((string) $record->title) . '[/b]'
        );

        // uddeIM does not store the same text twice, but the same thing can happen again on another day.
        if ($type !== 'comment_new') {
            $text .= ' (' . Factory::getDate('now', $user->getParam('timezone', Factory::getApplication()->get('offset', 'UTC')))->format('Y-m-d H:i', true) . ')';
        }

        return $this->api->sendNotice(
            $userId,
            self::SENDER,
            $text . "\n\n[topurl=" . $link . ']' . $language->_('PLG_SYSTEM_UDDEIM_JOOMCCK_OPEN') . '[/topurl]',
            $causedBy,
            24 * max(0, (int) $this->params->get('notice_days', 30)),
            // One unread notice is enough for more comments on the same record.
            $type === 'comment_new' && $commentId ? $address . '#comment' : ''
        );
    }

    /** A name or title on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who causes the notice. */
    private function getLanguage(User $user): Language
    {
        $tag = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');

        if (!isset($this->languages[$tag])) {
            $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            // English first, for a language without a translation.
            foreach (array_unique(['en-GB', $tag]) as $name) {
                $language->load('plg_system_uddeim_joomcck', \dirname(__DIR__, 2), $name, true, false);
            }
            $this->languages[$tag] = $language;
        }

        return $this->languages[$tag];
    }
}
