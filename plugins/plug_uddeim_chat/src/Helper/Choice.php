<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** Does a user want the chat window? Only users who turned it off have a row, in the table of Joomla for user profiles. */
final class Choice
{
    private const KEY = 'uddeim_chat.off';

    public function __construct(private DatabaseInterface $db)
    {
    }

    public function isOn(int $userId): bool
    {
        $query = $this->where($this->db->getQuery(true)->select('COUNT(*)')->from($this->db->quoteName('#__user_profiles')), $userId);

        return !$this->db->setQuery($query)->loadResult();
    }

    public function set(int $userId, bool $isOn): void
    {
        $this->remove($userId);

        if (!$isOn) {
            $row = (object) ['user_id' => $userId, 'profile_key' => self::KEY, 'profile_value' => '1', 'ordering' => 0];
            $this->db->insertObject('#__user_profiles', $row);
        }
    }

    public function remove(int $userId): void
    {
        $this->db->setQuery($this->where($this->db->getQuery(true)->delete($this->db->quoteName('#__user_profiles')), $userId))->execute();
    }

    private function where(object $query, int $userId): object
    {
        return $query->where($this->db->quoteName('user_id') . ' = :user')
            ->where($this->db->quoteName('profile_key') . ' = ' . $this->db->quote(self::KEY))
            ->bind(':user', $userId, ParameterType::INTEGER);
    }
}
