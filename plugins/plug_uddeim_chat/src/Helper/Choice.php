<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * What a user chose: is there a chat window, and which messages are in it? Only users who chose something have a row, in
 * the table of Joomla for user profiles.
 */
final class Choice
{
    private const KEY = 'uddeim_chat.off';
    private const MESSAGES = 'uddeim_chat.messages';

    public function __construct(private DatabaseInterface $db)
    {
    }

    public function isOn(int $userId): bool
    {
        return $this->read($userId, self::KEY) === null;
    }

    public function set(int $userId, bool $isOn): void
    {
        $this->write($userId, self::KEY, $isOn ? null : '1');
    }

    /** 'all', 'chat' (only messages from the window), or null if the user did not choose. */
    public function getMessages(int $userId): ?string
    {
        return $this->read($userId, self::MESSAGES);
    }

    public function setMessages(int $userId, bool $chatOnly): void
    {
        $this->write($userId, self::MESSAGES, $chatOnly ? 'chat' : 'all');
    }

    /** Everything that the plugin keeps of this user, also of the open conversations, see Presence. */
    public function forget(int $userId): void
    {
        $query = $this->db->getQuery(true)->delete($this->db->quoteName('#__user_profiles'))
            ->where('(' . $this->db->quoteName('user_id') . ' = ' . $userId . ' AND ' . $this->db->quoteName('profile_key') . " LIKE 'uddeim\\_chat.%')"
                . ' OR ' . $this->db->quoteName('profile_key') . ' = ' . $this->db->quote('uddeim_chat.open.' . $userId));
        $this->db->setQuery($query)->execute();
    }

    private function read(int $userId, string $key): ?string
    {
        $query = $this->db->getQuery(true)->select($this->db->quoteName('profile_value'))->from($this->db->quoteName('#__user_profiles'));

        return $this->db->setQuery($this->where($query, $userId, $key))->loadResult();
    }

    private function write(int $userId, string $key, ?string $value): void
    {
        $this->db->setQuery($this->where($this->db->getQuery(true)->delete($this->db->quoteName('#__user_profiles')), $userId, $key))->execute();

        if ($value !== null) {
            $row = (object) ['user_id' => $userId, 'profile_key' => $key, 'profile_value' => $value, 'ordering' => 0];
            $this->db->insertObject('#__user_profiles', $row);
        }
    }

    private function where(object $query, int $userId, string $key): object
    {
        return $query->where($this->db->quoteName('user_id') . ' = :user')
            ->where($this->db->quoteName('profile_key') . ' = ' . $this->db->quote($key))
            ->bind(':user', $userId, ParameterType::INTEGER);
    }
}
