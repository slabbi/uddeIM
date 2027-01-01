<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;

/**
 * One row of #__uddeim_emn: the uddeIM settings of one user
 * (notification, popup, public frontend, autoresponder, autoforward,
 * moderated, locked, limit of the mailbox).
 */
class EmnTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__uddeim_emn', 'id', $db, $dispatcher);
    }

    /**
     * Same rules as the former legacy save handlers: switches are 0 or 1,
     * the autoresponder text has no HTML, and a forward target must be an
     * existing, unblocked other user.
     */
    public function check()
    {
        foreach (['autoresponder', 'autoforward', 'popup', 'public', 'moderated', 'locked'] as $switch) {
            $this->$switch = (int) $this->$switch ? 1 : 0;
        }

        $this->status            = (int) $this->status;
        $this->autorespondertext = uddeIMstripTags($this->autorespondertext);
        $this->autoforwardid     = (int) $this->autoforwardid;

        // Empty: the limit of the group or the general setting.
        $limit              = trim((string) $this->mailboxlimit);
        $this->mailboxlimit = $limit === '' ? null : $limit;

        if ($limit !== '' && !MailboxLimit::isValid($limit)) {
            $this->setError(Text::_('COM_UDDEIM_CONFIG_ERROR_MAILBOXLIMIT'));

            return false;
        }

        if ($this->autoforward) {
            $db    = $this->_db;
            $id    = $this->autoforwardid;
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('block') . ' = 0')
                ->bind(':id', $id, ParameterType::INTEGER);

            if ($id <= 0 || (int) $db->setQuery($query)->loadResult() !== 1) {
                $this->setError(Text::_('COM_UDDEIM_EMN_FORWARD_INVALID'));

                return false;
            }

            if ($id === (int) $this->userid) {
                $this->setError(Text::_('COM_UDDEIM_EMN_FORWARD_SELF'));

                return false;
            }
        }

        return parent::check();
    }

    /** Also store an empty limit, which is NULL. */
    public function store($updateNulls = true)
    {
        return parent::store($updateNulls);
    }
}
