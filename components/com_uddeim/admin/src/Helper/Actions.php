<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\Event;

/**
 * Tells the Joomla plugins what an administrator or a user did, see onUddeimAfterAction in DEVELOPER/API.md.
 * The plugin plug_uddeim_actionlog writes it to the action log of Joomla.
 */
final class Actions
{
    /**
     * The action is done already, so a fault in a plugin must not look like a failed action.
     *
     * @param  string  $action  Name of the action, such as 'messages.deliver'
     * @param  int[]   $users   The users it is about, 0 = visitor
     * @param  array   $data    Numbers and short texts. Never the text of a message, a password or a key
     * @param  ?int    $userId  Who did it. Default: the user who is logged in
     */
    public static function tell(string $action, array $users = [], array $data = [], ?int $userId = null): void
    {
        try {
            $app = Factory::getApplication();
            $app->getDispatcher()->dispatch('onUddeimAfterAction', new Event('onUddeimAfterAction', [
                'action' => $action,
                'userid' => $userId ?? (int) $app->getIdentity()?->id,
                'users'  => array_values(array_unique(array_map('intval', $users))),
                'data'   => $data,
            ]));
        } catch (\Throwable $e) {
            Log::add('onUddeimAfterAction: ' . $e->getMessage(), Log::ERROR, 'com_uddeim');
        }
    }

    /**
     * The senders of messages. Ask this before the messages are deleted.
     *
     * @param  int[]  $messageIds
     *
     * @return int[]
     */
    public static function sendersOfMessages(array $messageIds): array
    {
        return self::senders('#__uddeim', $messageIds);
    }

    /**
     * The senders of reported messages. Ask this before the reports are removed.
     *
     * @param  int[]  $reportIds
     *
     * @return int[]
     */
    public static function sendersOfReports(array $reportIds): array
    {
        return self::senders('#__uddeim_spam', $reportIds);
    }

    private static function senders(string $table, array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('fromid'))
            ->from($db->quoteName($table))
            ->whereIn($db->quoteName('id'), array_map('intval', $ids));

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }
}
