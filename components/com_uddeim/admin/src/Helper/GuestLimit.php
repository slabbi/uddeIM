<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Utilities\IpHelper;

/**
 * Limits how many messages a guest can send: a pause between two messages and a maximum per hour.
 *
 * A guest is recognised by the IP address. #__uddeim_guests does not contain the address, only a code
 * made from it with the secret key of the site, and only for one hour.
 */
final class GuestLimit
{
    /** Errors of the form, see MessageForm::getErrorText() and GuestForm::getErrorText(). */
    public const PAUSE   = 14;
    public const MAXIMUM = 23;

    private const HOUR = 3600;

    private int $pause;
    private int $maximum;

    public function __construct(object $config)
    {
        $this->pause   = (int) $config->pubtimedelay;
        $this->maximum = (int) $config->pubmaxperhour;
    }

    /** 0 when the guest can send a message now, otherwise the error to show. */
    public function check(): int
    {
        return $this->isActive() ? $this->findError(null) : 0;
    }

    /** Count the message that is sent now. Returns the same as check(). */
    public function add(): int
    {
        if (!$this->isActive()) {
            return 0;
        }

        self::deleteOld();

        $db  = self::db();
        $row = (object) ['sender' => self::sender(), 'sent' => time()];
        $db->insertObject('#__uddeim_guests', $row);
        $id = (int) $db->insertid();

        // Messages sent at the same moment all pass check(). Only the ones stored first are allowed.
        $error = $this->findError($id);

        if ($error) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim_guests'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }

        return $error;
    }

    /** Delete the codes that are no longer needed. */
    public static function deleteOld(): void
    {
        $db    = self::db();
        $limit = time() - self::HOUR;
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_guests'))
            ->where($db->quoteName('sent') . ' <= :limit')
            ->bind(':limit', $limit, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    private function isActive(): bool
    {
        return $this->pause > 0 || $this->maximum > 0;
    }

    /** @param int|null $before Only look at messages stored before this one */
    private function findError(?int $before): int
    {
        $db     = self::db();
        $sender = self::sender();
        $limit  = time() - self::HOUR;
        $query  = $db->getQuery(true)
            ->select(['COUNT(*) AS total', 'MAX(' . $db->quoteName('sent') . ') AS latest'])
            ->from($db->quoteName('#__uddeim_guests'))
            ->where($db->quoteName('sender') . ' = :sender')
            ->where($db->quoteName('sent') . ' > :limit')
            ->bind(':sender', $sender)
            ->bind(':limit', $limit, ParameterType::INTEGER);

        if ($before !== null) {
            $query->where($db->quoteName('id') . ' < :before')
                ->bind(':before', $before, ParameterType::INTEGER);
        }

        $sent = $db->setQuery($query)->loadObject();

        if ($this->maximum > 0 && $sent->total >= $this->maximum) {
            return self::MAXIMUM;
        }

        return $this->pause > 0 && $sent->total && time() - $sent->latest < $this->pause ? self::PAUSE : 0;
    }

    /** The code for the IP address of the guest. */
    private static function sender(): string
    {
        $address = (string) @inet_pton(IpHelper::getIp());

        if (strlen($address) === 16) {
            // An IPv4 address can be written as IPv6. With real IPv6, one connection has a whole range of addresses (/64).
            $address = str_starts_with($address, str_repeat("\0", 10) . "\xff\xff") ? substr($address, 12) : substr($address, 0, 8);
        }

        return hash_hmac('sha256', 'uddeim-guest:' . bin2hex($address), (string) Factory::getApplication()->get('secret'));
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
