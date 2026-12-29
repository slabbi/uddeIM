<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/**
 * Message Control Center: messages held for moderation (#__uddeim.delayed <> 0),
 * and the two actions on them, deliver and delete.
 */
class McpModel extends ListModel
{
    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['search', 'username', 'name', 'a.id', 'a.datum'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.username');
        $id .= ':' . $this->getState('filter.name');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select($db->quoteName(['a.id', 'a.fromid', 'a.toid', 'a.message', 'a.datum', 'a.delayed', 'a.publicname',
                'a.publicemail', 'a.cryptmode', 'a.crypthash']))
            ->select($db->quoteName(['a.totrashoutbox', 'a.totrash'], ['trashoutbox', 'trashinbox']))
            ->select($db->quoteName(['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username'],
                ['fromname', 'fromusername', 'toname', 'tousername']))
            ->from($db->quoteName('#__uddeim', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'ufrom'), $db->quoteName('a.fromid') . ' = ' . $db->quoteName('ufrom.id'))
            ->join('LEFT', $db->quoteName('#__users', 'uto'), $db->quoteName('a.toid') . ' = ' . $db->quoteName('uto.id'))
            ->select($db->quoteName('e.moderated'))
            ->join('LEFT', $db->quoteName('#__uddeim_emn', 'e'), $db->quoteName('a.fromid') . ' = ' . $db->quoteName('e.userid'))
            ->where($db->quoteName('a.delayed') . ' <> 0');

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $mid = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :mid')->bind(':mid', $mid, ParameterType::INTEGER);
            } else {
                $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $parts = [];

                foreach (['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username', 'a.publicname', 'a.publicemail'] as $n => $column) {
                    $parts[] = $db->quoteName($column) . ' LIKE :search' . $n;
                    $query->bind(':search' . $n, $like);
                }

                $query->where('(' . implode(' OR ', $parts) . ')');
            }
        }

        // First letter of the sender's username or name, as in the original filters.
        foreach (['username', 'name'] as $column) {
            $letter = (string) $this->getState('filter.' . $column);

            if (preg_match('/^[a-z]$/D', $letter)) {
                $prefix = $letter . '%';
                $query->where($db->quoteName('ufrom.' . $column) . ' LIKE :' . $column . 'letter')
                    ->bind(':' . $column . 'letter', $prefix);
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.id');
        $direction = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        if (!\in_array($ordering, ['a.id', 'a.datum'], true)) {
            $ordering = 'a.id';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        return $query;
    }

    /**
     * Why uddeIM held these messages itself.
     *
     * @param  int[]  $ids  Message ids
     *
     * @return int[]  Message id => signals of MessageFilter
     */
    public function getSignals(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['mid', 'signals']))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('mid'), array_map('intval', $ids))
            ->where($db->quoteName('reason') . ' = ' . $db->quote(Reports::AUTOMATIC));

        return array_map('intval', $db->setQuery($query)->loadAssocList('mid', 'signals'));
    }

    /**
     * Only ids of messages that are held for moderation, each once.
     *
     * @param  array  $ids  Posted message ids
     *
     * @return int[]
     */
    public function heldIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));

        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__uddeim'))
            ->whereIn($db->quoteName('id'), $ids)
            ->where($db->quoteName('delayed') . ' <> 0');

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Release held messages to their recipients, send the e-mail notification
     * the same way as the original code and let the autoresponder answer.
     * A message to a user who blocked the sender in the meantime stays held.
     *
     * @param  int[]   $ids     Held message ids
     * @param  object  $config  uddeIM configuration
     *
     * @return int  Number of delivered messages
     */
    public function deliver(array $ids, $config): int
    {
        $db      = $this->getDatabase();
        $count   = 0;
        $blocked = $this->blockedIds($ids, $config);

        if ($blocked) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('COM_UDDEIM_MCP_N_BLOCKED', \count($blocked)), 'warning');
        }

        foreach (array_diff($ids, $blocked) as $id) {
            $id    = (int) $id;
            $held  = uddeIMgetDelayed($id);
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set($db->quoteName('delayed') . ' = 0')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('delayed') . ' <> 0')
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            if ($db->getAffectedRows() < 1) {
                continue;
            }

            $count++;
            Reports::removeAutomatic([$id]);
            $this->emitApproved($id);
            $this->notify($id, $config);

            // 2 = held without an automatic reply, such as a forwarded copy.
            if ($held !== 2) {
                $this->autorespond($id, $config);
            }
        }

        return $count;
    }

    /**
     * Held messages to a user who blocks the sender.
     *
     * @param  int[]   $ids     Held message ids
     * @param  object  $config  uddeIM configuration
     *
     * @return int[]
     */
    private function blockedIds(array $ids, $config): array
    {
        if (!$ids || !$config->blocksystem) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('a.id'))
            ->from($db->quoteName('#__uddeim', 'a'))
            ->join('INNER', $db->quoteName('#__uddeim_blocks', 'b'), $db->quoteName('b.blocker') . ' = ' . $db->quoteName('a.toid')
                . ' AND ' . $db->quoteName('b.blocked') . ' = ' . $db->quoteName('a.fromid'))
            ->whereIn($db->quoteName('a.id'), array_map('intval', $ids))
            ->where($db->quoteName('a.delayed') . ' <> 0');

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Delete held messages from the database.
     *
     * @param  int[]  $ids  Held message ids
     *
     * @return int  Number of deleted messages
     */
    public function delete(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim'))
            ->whereIn($db->quoteName('id'), array_map('intval', $ids))
            ->where($db->quoteName('delayed') . ' <> 0');
        $db->setQuery($query)->execute();
        $count = (int) $db->getAffectedRows();
        Reports::removeAutomatic($ids);

        return $count;
    }

    /** Tell the Joomla plugins that the recipient can see the message now. */
    private function emitApproved(int $id): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['fromid', 'toid', 'replyid']))
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();

        if ($row) {
            uddeIMemitAfterApprove($id, $row->fromid, $row->toid, $row->replyid);
        }
    }

    /** The autoresponder waits for approval too, so it answers when the message is delivered. */
    private function autorespond(int $id, $config): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['toid', 'fromid', 'publicname', 'publicemail']))
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();

        // The account can be deleted or blocked while the message was held.
        if (!$row || !uddeIMgetUserExists($row->toid) || uddeIMgetUserBlock($row->toid)) {
            return;
        }

        if (!$row->fromid) {
            uddeIMautorespondPublic((int) $row->toid, (string) $row->publicname, (string) $row->publicemail, $config);
        } elseif (uddeIMgetUserExists($row->fromid)) {
            uddeIMautorespond((int) $row->toid, (int) $row->fromid, uddetime($config->timezone), $config);
        }
    }

    /** E-mail notification for a delivered message, for the same users as when it is sent directly. */
    private function notify(int $id, $config): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['toid', 'fromid', 'replyid', 'message', 'cryptmode', 'crypthash', 'publicname']))
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();

        if (!$row) {
            return;
        }

        $toid   = (int) $row->toid;
        $fromid = (int) $row->fromid;

        // The account can be deleted or blocked while the message was held.
        if (!uddeIMgetUserExists($toid) || uddeIMgetUserBlock($toid)) {
            return;
        }

        // The stored mode can differ from the configured one, so use the mode of the message itself.
        $text  = (string) uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey);
        $email = stripslashes($text);

        if ($config->allowemailnotify == 1) {
            $notify = true;
        } elseif ($config->allowemailnotify == 2) {
            $gid    = uddeIMgetGID($toid);
            $notify = uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $config);
        } else {
            return;
        }

        if (!$notify) {
            return;
        }

        $online = uddeIMisOnline($toid);
        $status = uddeIMgetEMNstatus($toid);

        // 10 and 20: not for replies.
        if ($status == 1 || ($status == 2 && !$online) || (!$row->replyid && ($status == 10 || ($status == 20 && !$online)))) {
            uddeIMdispatchEMN($id, uddeIMgetItemid($config), $row->cryptmode, $fromid, $toid, $email, 0, $config, (string) $row->publicname);
        }
    }
}
