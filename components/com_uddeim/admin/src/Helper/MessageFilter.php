<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Uddeim\Component\Uddeim\Site\Service\MessageReference;

/**
 * Finds suspicious messages before they are delivered. Such a message is not refused or deleted: it waits until
 * an administrator delivers or deletes it. Everything happens on this site, no text goes to another service.
 */
final class MessageFilter
{
    /** Why a message is suspicious; more than one is possible. The value is stored in #__uddeim_spam.signals. */
    public const WORD  = 1;
    public const LINKS = 2;
    public const SAME  = 4;
    public const REPORTED = 8;

    /** Signal => last part of the language keys. */
    public const SIGNALS = [self::WORD => 'WORD', self::LINKS => 'LINKS', self::SAME => 'SAME', self::REPORTED => 'REPORTED'];

    /** Short texts such as "Thank you!" are often the same. */
    private const MIN_SAME_LENGTH = 20;

    /** At most this many recent messages are compared. */
    private const MAX_COMPARED = 500;

    /**
     * Check the text of a new message.
     *
     * @param  string  $text    What the sender typed
     * @param  int     $fromId  Sender, 0 for a guest
     * @param  int[]   $toIds   Recipients
     * @param  object  $config  uddeIM configuration
     *
     * @return int  Signals, 0 when nothing is suspicious
     */
    public static function check(string $text, int $fromId, array $toIds, object $config): int
    {
        if ($fromId) {
            $gid = uddeIMgetGID($fromId);

            if (uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $config)) {
                return 0;
            }
        }

        $signals = 0;

        if ((int) $config->badwordshold && uddeIMreplaceBadwords($text, $config) !== $text) {
            $signals |= self::WORD;
        }

        if ((int) $config->holdlinks > 0 && self::countLinks($text) > (int) $config->holdlinks) {
            $signals |= self::LINKS;
        }

        if ((int) $config->holdsame > 0 && self::countRecipients($text, $fromId, $toIds, $config) > (int) $config->holdsame) {
            $signals |= self::SAME;
        }

        if ((int) $config->holdreports > 0 && $fromId && self::countReporters($fromId) >= (int) $config->holdreports) {
            $signals |= self::REPORTED;
        }

        return $signals;
    }

    /** Show a held message on the page with reported messages. */
    public static function report(int $messageId, int $signals, object $config): void
    {
        $db    = self::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $messageId, ParameterType::INTEGER);
        $message = $db->setQuery($query)->loadObject();

        if ($message) {
            Reports::add($message, Reports::AUTOMATIC, $config, $signals);
        }
    }

    /** Different addresses in the text; [url=address]address[/url] is one link. */
    private static function countLinks(string $text): int
    {
        preg_match_all('~(?:https?://|\bwww\.)[^\s\[\]<>"\']+~i', $text, $links);

        return \count(array_unique(array_map(static fn ($link) => rtrim(strtolower($link), '/.,;:!?)'), $links[0])));
    }

    /**
     * Number of users who reported a message of this sender. Handled reports do not count, so the messages
     * are delivered again when an administrator has looked at the reports.
     */
    private static function countReporters(int $fromId): int
    {
        $db    = self::db();
        $query = $db->getQuery(true)
            ->select('COUNT(DISTINCT ' . $db->quoteName('toid') . ')')
            ->from($db->quoteName('#__uddeim_spam'))
            ->where($db->quoteName('fromid') . ' = :fromid')
            ->where($db->quoteName('reason') . ' <> ' . $db->quote(Reports::AUTOMATIC))
            ->where($db->quoteName('status') . ' <> ' . Reports::STATUS_HANDLED)
            ->bind(':fromid', $fromId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    /** Number of users who get this text from the same sender within one hour. All guests count as one sender. */
    private static function countRecipients(string $text, int $fromId, array $toIds, object $config): int
    {
        // The text as it will be stored: without HTML and not longer than allowed
        $stored = clone $config;
        $stored->cryptmode = 1;
        $text = self::comparable(stripslashes(uddeIMprepareMessage($text, $stored, !$config->allowbb, (int) $config->maxlength)));

        if (mb_strlen($text, 'UTF-8') < self::MIN_SAME_LENGTH) {
            return 0;
        }

        $db    = self::db();
        $since = (int) uddetime($config->timezone) - 3600;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['toid', 'message', 'cryptmode', 'crypthash']))
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('fromid') . ' = :fromid')
            ->where($db->quoteName('toid') . ' <> :self')
            ->where($db->quoteName('datum') . ' >= :since')
            ->where($db->quoteName('systemflag') . ' = 0')
            ->order($db->quoteName('id') . ' DESC')
            ->bind(':fromid', $fromId, ParameterType::INTEGER)
            ->bind(':self', $fromId, ParameterType::INTEGER)
            ->bind(':since', $since, ParameterType::INTEGER);

        foreach ($db->setQuery($query, 0, self::MAX_COMPARED)->loadObjectList() as $row) {
            if (!Reports::isReadable($row->cryptmode)) {
                continue;
            }

            // The link to the item that a message is about is different each time, the user did not write it.
            $sent = stripslashes((string) uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey));
            $sent = self::comparable(MessageReference::remove($sent));

            // uddeIM can add a line with the names of all recipients
            if ($sent === $text || preg_match('/^' . preg_quote($text, '/') . ' (?:\[i\])?' . preg_quote(self::comparable(_UDDEIM_CC), '/') . '/u', $sent)) {
                $toIds[] = (int) $row->toid;
            }
        }

        return \count(array_unique(array_filter(array_map('intval', $toIds))));
    }

    /** Capitals, spaces and line breaks make no difference. */
    private static function comparable(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($text, 'UTF-8')));
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
