<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJem\Helper;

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
 * Puts notices about registrations in the inbox of uddeIM: for the attendee and for the organiser of the event.
 */
final class Notices
{
    /** The sender in the inbox. The same for all languages, so that uddeIM recognises earlier notices. */
    private const SENDER = 'JEM';

    /** @param int $actorId the user who causes the notice, or 0 */
    public function __construct(private \uddeIMAPI $api, private Registry $params, private int $actorId)
    {
    }

    /**
     * @param object $row  the registration with its event
     * @param string $text the last part of the language keys YOU_... and USER_...
     */
    public function send(object $row, string $text, bool $attendeeOnly = false): void
    {
        $attendeeId  = (int) $row->uid;
        $organiserId = (int) $row->created_by;
        $when        = $this->params->get('attendee', 'always');

        if ($when === 'always' || ($when === 'others' && $attendeeId !== $this->actorId)) {
            $this->sendTo($attendeeId, $row, 'YOU_' . $text);
        }

        // An organiser who is also the attendee has the other notice, or knows it already.
        if (
            !$attendeeOnly && $this->params->get('organiser', 1)
            && $organiserId !== $attendeeId && $organiserId !== $this->actorId
        ) {
            $this->sendTo($organiserId, $row, 'USER_' . $text);
        }
    }

    private function sendTo(int $userId, object $row, string $key): void
    {
        $user = $userId ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId) : null;

        if (!$user?->id) {
            return;
        }

        $language    = $this->getLanguage($user);
        $forAttendee = $userId === (int) $row->uid;
        $prefix      = 'PLG_SYSTEM_UDDEIM_JEM_';

        // uddeIM has no subjects. The title of the event comes first, so that the list of messages shows it.
        $lines = [
            \sprintf(
                $language->_($prefix . $key),
                '[b]' . self::plain((string) $row->title) . '[/b]',
                $forAttendee ? '' : $this->getName((int) $row->uid, $language)
            ),
            '',
        ];
        $date = $this->getEventDate($row, $language);

        if ($date !== '') {
            $lines[] = \sprintf($language->_($prefix . 'WHEN'), $date);
        }

        if ((int) $row->places > 1) {
            $lines[] = \sprintf($language->_($prefix . 'PLACES'), (int) $row->places);
        }

        // JEM stores the comment ready for HTML, uddeIM does that when it shows the message.
        $comment = self::plain(html_entity_decode((string) $row->comment, ENT_QUOTES));

        if (!$forAttendee && $comment !== '') {
            $lines[] = \sprintf($language->_($prefix . 'COMMENT'), $comment);
        }

        // Someone can cancel and register again, but uddeIM does not store the same text twice.
        $lines[] = \sprintf(
            $language->_($prefix . 'UPDATED'),
            Factory::getDate('now', $user->getParam('timezone', Factory::getApplication()->get('offset', 'UTC')))
                ->format($language->_('DATE_FORMAT_LC4') . ' H:i', true, false)
        );
        $lines[] = '';
        $lines[] = '[topurl=' . Uri::root() . 'index.php?option=com_jem&view=event&id=' . (int) $row->id . ']'
            . $language->_($prefix . 'OPEN') . '[/topurl]';

        // Nobody is named as the cause: a place is too important to miss, also when it comes from a user who is blocked in uddeIM.
        $this->api->sendNotice((int) $user->id, self::SENDER, implode("\n", $lines), 0, 24 * max(0, (int) $this->params->get('notice_days', 30)));
    }

    /** The date as JEM stores it, in the time zone of the event. An event can have no date yet, or no time. */
    private function getEventDate(object $row, Language $language): string
    {
        if (!$row->dates) {
            return '';
        }

        return Factory::getDate($row->dates)->format($language->_('DATE_FORMAT_LC4'), false, false)
            . ($row->times ? ' ' . substr((string) $row->times, 0, 5) : '');
    }

    /** The real name or the username, as uddeIM shows users. */
    private function getName(int $userId, Language $language): string
    {
        $name = $userId ? (string) \uddeIMgetNameFromID($userId, $this->api->getConfiguration()) : '';

        return $name !== '' ? self::plain($name) : $language->_('PLG_SYSTEM_UDDEIM_JEM_GUEST');
    }

    /** A text on one line, without BB code. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($text, '[]', '()')));
    }

    /** The language of the reader, not of the user who causes the notice. */
    private function getLanguage(User $user): Language
    {
        $tag      = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

        // English first, for a language without a translation.
        foreach (array_unique(['en-GB', $tag]) as $name) {
            $language->load('plg_system_uddeim_jem', \dirname(__DIR__, 2), $name, true, false);
        }

        return $language;
    }
}
