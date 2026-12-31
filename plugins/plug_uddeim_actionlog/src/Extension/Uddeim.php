<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Actionlog\Uddeim\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\Component\Actionlogs\Administrator\Plugin\ActionLogPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

/**
 * Writes what administrators and users do in uddeIM to the action log of Joomla. The text of a message is never in
 * the log, and of the settings only the names.
 */
final class Uddeim extends ActionLogPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** Actions of users, by the first part of their name, with the option of this plugin. All others are of administrators. */
    private const OPTIONS = [
        'report'    => 'reports',
        'block'     => 'reports',
        'forward'   => 'forwarding',
        'responder' => 'forwarding',
        'message'   => 'messages',
    ];

    /** With more users than this the log only tells how many others there were. */
    private const MAX_NAMES = 50;

    /** The language is only needed when there is something to log. */
    protected $autoloadLanguage = false;

    public static function getSubscribedEvents(): array
    {
        return [
            'onUddeimAfterAction'      => 'logAction',
            'onUddeimAfterSaveMessage' => 'logMessage',
        ];
    }

    public function logAction(Event $event): void
    {
        $this->log(
            (string) $event->getArgument('action'),
            (int) $event->getArgument('userid'),
            (array) $event->getArgument('users', []),
            (array) $event->getArgument('data', [])
        );
    }

    /** A message to many users at once is one action of the administrator, not one for each recipient. */
    public function logMessage(Event $event): void
    {
        if ($event->getArgument('system', false)) {
            return;
        }

        $action = $event->getArgument('held', false) ? 'hold' : 'send';
        $this->log('message.' . $action, (int) $event->getArgument('fromid'), [(int) $event->getArgument('toid')], ['id' => (int) $event->getArgument('id')]);
    }

    private function log(string $action, int $userId, array $users, array $data): void
    {
        $option = self::OPTIONS[strtok($action, '.')] ?? 'admin';

        if (!$this->params->get($option, $option === 'messages' ? 0 : 1) || !$this->isLoggable()) {
            return;
        }

        $this->loadLanguage();
        $names = $this->getNames([$userId, ...\array_slice($users, 0, self::MAX_NAMES)]);
        $about = array_map(fn ($id): string => $this->describe((int) $id, $names), \array_slice($users, 0, self::MAX_NAMES));

        if (\count($users) > self::MAX_NAMES) {
            $about[] = '+' . (\count($users) - self::MAX_NAMES);
        }

        $key = 'PLG_ACTIONLOG_UDDEIM_' . strtoupper(str_replace('.', '_', $action));

        // A guest has no account to link to.
        if (!$userId && $option === 'messages') {
            $key .= '_GUEST';
        }

        $this->addLog([[
            'action'      => $action,
            'userid'      => $userId,
            'username'    => $names[$userId] ?? '?',
            'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $userId,
            'users'       => implode(', ', $about),
        ] + $data], $key, 'com_uddeim.' . $action, $userId);
    }

    /** The choice under "Events To Log" in the options of the action log. */
    private function isLoggable(): bool
    {
        $extensions = ComponentHelper::getParams('com_actionlogs')->get('loggable_extensions');

        return $extensions === null || \in_array('com_uddeim', (array) $extensions, true);
    }

    /** The ID stays the same when a user gets another name. */
    private function describe(int $userId, array $names): string
    {
        return $userId ? ($names[$userId] ?? '?') . ' (' . $userId . ')' : Text::_('PLG_ACTIONLOG_UDDEIM_VISITOR');
    }

    /** @return string[]  User ID => username, without users that no longer exist */
    private function getNames(array $userIds): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'username']))
            ->from($db->quoteName('#__users'))
            ->whereIn($db->quoteName('id'), array_map('intval', $userIds));

        return $db->setQuery($query)->loadAssocList('id', 'username');
    }
}
