<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Who has a conversation open and in view, so that a message there needs no e-mail.
 *
 * There is a row in the table of Joomla for user profiles for each open conversation, but only of users who want an e-mail
 * for every message. The value is "time:quiet". "quiet" is the first message without an e-mail that the user has not seen
 * yet. If the user turns out to be gone, there is an e-mail for that message after all.
 */
final class Presence
{
    private const KEY = 'uddeim_chat.open.';

    /** The message that is sent now has no e-mail, because the user looks at the conversation. */
    private bool $isQuiet = false;

    /** @param int $fresh Seconds that a conversation counts as open after the last sign of the browser. 0: never */
    public function __construct(private \uddeIMAPI $api, private DatabaseInterface $db, private int $fresh)
    {
    }

    /** The user looks at the conversation now. Call this before reading the messages, so that none is missed. */
    public function see(int $userId, int $partner): void
    {
        if ($this->fresh && $this->wantsEmail($userId)) {
            $this->write($userId, $partner, time(), 0);
        }
    }

    /** The user does not look at the conversation any more. */
    public function leave(int $userId, int $partner): void
    {
        $row = $this->read($userId, $partner);

        if ($row && $row->quiet) {
            $this->announce($userId, $partner, $row, $userId);
        } elseif ($row) {
            $this->remove($userId, $partner, $row);
        }
    }

    /** Is there a message without an e-mail for a user who is gone, for example because the connection failed? */
    public function check(int $userId, int $partner): void
    {
        $row = $this->read($userId, $partner);

        if ($row && $row->quiet && !$this->isFresh($row)) {
            $this->announce($userId, $partner, $row, $partner);
        }
    }

    /**
     * Before a message to the user is sent.
     *
     * @return bool must there be an e-mail? One is enough while the user has not read the earlier messages.
     */
    public function needsEmail(int $userId, int $partner): bool
    {
        $this->check($userId, $partner);
        $row = $this->read($userId, $partner);

        $isUnread      = (bool) $this->api->getInboxUnreadMessages($userId, $partner);
        $this->isQuiet = !$isUnread && $row && $this->isFresh($row);

        return !$isUnread && !$this->isQuiet;
    }

    /** After the message was sent. */
    public function afterSending(int $userId, int $partner, int $messageId): void
    {
        if (!$this->isQuiet) {
            return;
        }

        $row = $this->read($userId, $partner);

        if ($row && $this->isFresh($row)) {
            $this->write($userId, $partner, $row->time, $messageId);
        } else {
            // The user left while the message was sent.
            $this->sendEmail($userId, $partner, $messageId, $partner);
        }
    }

    private function isFresh(object $row): bool
    {
        return $row->time > time() - $this->fresh;
    }

    /** The settings with which uddeIM sends an e-mail to somebody who is online: "always", with or without answers. */
    private function wantsEmail(int $userId): bool
    {
        $config = $this->api->getConfiguration();
        $group  = \uddeIMgetGID($userId);

        return $config->emailtrafficenabled
            && ((int) $config->allowemailnotify === 1
                || ((int) $config->allowemailnotify === 2 && (\uddeIMisAdmin($group) || \uddeIMisAdmin2($group, $config))))
            && \in_array(\uddeIMgetEMNstatus($userId), [1, 10], true);
    }

    /** @param int $reader The user of this request: uddeIM can allow only this user to read the message */
    private function announce(int $userId, int $partner, object $row, int $reader): void
    {
        // Two requests can come here at the same time, only one of them removes the row.
        if ($this->remove($userId, $partner, $row)) {
            $this->sendEmail($userId, $partner, $row->quiet, $reader);
        }
    }

    private function sendEmail(int $userId, int $partner, int $messageId, int $reader): void
    {
        $message = $this->wantsEmail($userId) ? $this->api->getMessage($reader, $messageId) : null;

        if (!$message || $message->read || $message->held || $message->text === null) {
            return;
        }

        $config = $this->api->getConfiguration();

        // Without answers: only a message that starts a conversation. That is the rule of uddeIM.
        if (\uddeIMgetEMNstatus($userId) === 10 && $message->replyid) {
            return;
        }

        \uddeIMdispatchEMN($message->id, \uddeIMgetItemid($config), 0, $partner, $userId, $message->text, 0, $config);
    }

    private function read(int $userId, int $partner): ?object
    {
        $key   = self::KEY . $partner;
        $query = $this->db->getQuery(true)->select($this->db->quoteName('profile_value'))->from($this->db->quoteName('#__user_profiles'))
            ->where($this->db->quoteName('user_id') . ' = :user')->where($this->db->quoteName('profile_key') . ' = :key')
            ->bind(':user', $userId, ParameterType::INTEGER)->bind(':key', $key);
        $value = (string) $this->db->setQuery($query)->loadResult();

        if ($value === '') {
            return null;
        }

        [$time, $quiet] = array_map('intval', explode(':', $value . ':0'));

        return (object) ['time' => $time, 'quiet' => $quiet, 'value' => $value];
    }

    private function write(int $userId, int $partner, int $time, int $quiet): void
    {
        $key   = $this->db->quote(self::KEY . $partner);
        $value = $this->db->quote($time . ':' . $quiet);

        $this->db->setQuery('INSERT INTO ' . $this->db->quoteName('#__user_profiles') . ' (user_id, profile_key, profile_value, ordering)'
            . " VALUES ($userId, $key, $value, 0) ON DUPLICATE KEY UPDATE profile_value = $value")->execute();
    }

    /** @return bool false if the row has changed or is gone already */
    private function remove(int $userId, int $partner, object $row): bool
    {
        $key   = self::KEY . $partner;
        $query = $this->db->getQuery(true)->delete($this->db->quoteName('#__user_profiles'))
            ->where($this->db->quoteName('user_id') . ' = :user')->where($this->db->quoteName('profile_key') . ' = :key')
            ->where($this->db->quoteName('profile_value') . ' = :value')
            ->bind(':user', $userId, ParameterType::INTEGER)->bind(':key', $key)->bind(':value', $row->value);
        $this->db->setQuery($query)->execute();

        return $this->db->getAffectedRows() > 0;
    }
}
