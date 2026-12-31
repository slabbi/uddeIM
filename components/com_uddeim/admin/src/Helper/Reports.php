<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Reported messages (#__uddeim_spam). A report keeps a copy of the text, so the
 * administrator can still read it when the sender recalls the message.
 */
final class Reports
{
    /** Reasons that uddeIM translates: the last part of the language keys. A site can add its own texts, see reasons(). */
    public const REASONS = ['SPAM', 'INAPPROPRIATE', 'THREAT', 'OTHER'];

    /** Length of the column for the reason. */
    private const MAX_REASON = 100;

    /** Reason of a message that uddeIM holds itself, see MessageFilter. */
    public const AUTOMATIC = '*';

    public const STATUS_NEW     = 0;
    public const STATUS_ACTIVE  = 1;
    public const STATUS_HANDLED = 2;

    /** Statuses: value in the database => last part of the language keys. */
    public const STATUSES = [self::STATUS_NEW => 'NEW', self::STATUS_ACTIVE => 'ACTIVE', self::STATUS_HANDLED => 'HANDLED'];

    /** The reports of one user send at most this many e-mails to the administrators per hour. */
    private const MAILS_PER_HOUR = 5;

    /** The column for the copy of the text holds 65535 bytes. */
    private const MAX_STORED = 65000;

    /**
     * Store a report of the recipient, or of uddeIM itself.
     *
     * @param  object  $message  Row of #__uddeim
     * @param  string  $reason   One of reasons(), or AUTOMATIC
     * @param  object  $config   uddeIM configuration
     * @param  int     $signals  For AUTOMATIC: the signals of MessageFilter
     */
    public static function add(object $message, string $reason, object $config, int $signals = 0): void
    {
        $row = (object) [
            'mid'      => (int) $message->id,
            'datum'    => (int) $message->datum,
            'reported' => (int) uddetime($config->timezone),
            'fromid'   => (int) $message->fromid,
            'toid'     => (int) $message->toid,
            'message'  => $reason === self::AUTOMATIC && !$config->showheldtext ? uddeIMencodeReport('', $message->cryptmode) : self::copyText($message, $config),
            'reason'   => uddeIMcolumnText($reason, '#__uddeim_spam', 'reason'),
            'signals'  => $signals,
        ];
        self::db()->insertObject('#__uddeim_spam', $row);

        if ($reason !== self::AUTOMATIC) {
            Actions::tell('report.add', [$row->fromid], [], $row->toid);
        }
    }

    /**
     * The reasons a user can choose: the setting, for example "SPAM; THREAT; Fake profile". Without a setting all of REASONS.
     *
     * @return string[]  Stored value => text for the user
     */
    public static function reasons(object $config): array
    {
        $reasons = [];

        foreach (explode(';', (string) $config->reportreasons) as $reason) {
            $reason = mb_substr(trim(strip_tags($reason)), 0, self::MAX_REASON, 'UTF-8');

            // capitals make no difference for the standard reasons
            if (\in_array(strtoupper($reason), self::REASONS, true)) {
                $reason = strtoupper($reason);
            }

            if ($reason !== '' && $reason !== self::AUTOMATIC) {
                $reasons[] = $reason;
            }
        }

        $labels = [];

        foreach ($reasons ?: self::REASONS as $reason) {
            $labels[$reason] = self::reasonText($reason);
        }

        return $labels;
    }

    /** The text of a stored reason, not escaped. */
    public static function reasonText(string $reason): string
    {
        return \in_array($reason, self::REASONS, true) ? Text::_('COM_UDDEIM_REPORT_REASON_' . $reason) : $reason;
    }

    /** A message with a password cannot be read by the administrator. */
    public static function isReadable($cryptmode): bool
    {
        return !\in_array((int) $cryptmode, [2, 4], true);
    }

    /**
     * A held message is delivered or deleted: its automatic report is not needed any more.
     *
     * @param  int[]  $messageIds
     */
    public static function removeAutomatic(array $messageIds): void
    {
        if (!$messageIds) {
            return;
        }

        $db    = self::db();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_spam'))
            ->where($db->quoteName('reason') . ' = ' . $db->quote(self::AUTOMATIC))
            ->whereIn($db->quoteName('mid'), array_map('intval', $messageIds));
        $db->setQuery($query)->execute();
    }

    /** Count an e-mail about a report of this user. False when the user reached the maximum of this hour. */
    public static function countMail(int $userId): bool
    {
        // The same table as for the limits of guests; it keeps nothing longer than one hour.
        GuestLimit::deleteOld();

        $db     = self::db();
        $sender = 'report-' . $userId;
        $query  = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim_guests'))
            ->where($db->quoteName('sender') . ' = :sender')
            ->bind(':sender', $sender);

        if ((int) $db->setQuery($query)->loadResult() >= self::MAILS_PER_HOUR) {
            return false;
        }

        $row = (object) ['sender' => $sender, 'sent' => time()];
        $db->insertObject('#__uddeim_guests', $row);

        return true;
    }

    /** Number of handled reports that a clean-up deletes now. */
    public static function countOld(object $config): int
    {
        $db    = self::db();
        $query = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__uddeim_spam'));

        return self::selectOld($query, $config) ? (int) $db->setQuery($query)->loadResult() : 0;
    }

    /** Delete the reports that were handled longer ago than the setting. Open reports stay. */
    public static function deleteOld(object $config): void
    {
        $db    = self::db();
        $query = $db->getQuery(true)->delete($db->quoteName('#__uddeim_spam'));

        if (self::selectOld($query, $config)) {
            $db->setQuery($query)->execute();
        }
    }

    /** Limit a query to the old reports. False when the setting keeps all reports. */
    private static function selectOld($query, object $config): bool
    {
        $days = (int) $config->reportlifespan;

        if ($days <= 0) {
            return false;
        }

        $db      = self::db();
        $handled = self::STATUS_HANDLED;
        $before  = (int) uddetime($config->timezone) - $days * 86400;
        $query->where($db->quoteName('status') . ' = :handled')
            ->where($db->quoteName('changed') . ' < :before')
            ->bind(':handled', $handled, ParameterType::INTEGER)
            ->bind(':before', $before, ParameterType::INTEGER);

        return true;
    }

    /** The text as it is stored: HTML, encrypted when the message is. A very long text is cut off. */
    private static function copyText(object $message, object $config): string
    {
        if (!self::isReadable($message->cryptmode)) {
            return uddeIMencodeReport('', $message->cryptmode);
        }

        $text = stripslashes((string) uddeIMgetMessage($message->message, '', $message->cryptmode, $message->crypthash, $config->cryptkey));
        $end  = '';

        do {
            $html = nl2br(htmlspecialchars($text . $end, ENT_QUOTES, $config->charset));
            $html = str_replace(['&amp;#', '&amp;&lt;/br&gt;'], ['&#', '</br>'], $html);
            $copy = uddeIMencodeReport($html, $message->cryptmode);
            $text = mb_strcut($text, 0, (int) (\strlen($text) * 0.8), 'UTF-8');
            $end  = ' [...]';
        } while (\strlen($copy) > self::MAX_STORED);

        return $copy;
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
