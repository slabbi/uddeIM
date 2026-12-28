<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJem\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

/**
 * What the plugin needs to know from JEM: registrations with the title, date and creator of their event.
 */
final class Registrations
{
    /** The values of JEM. It stores the waiting list as status 1 with a mark, but some of its functions give 2. */
    public const DECLINED  = -1;
    public const INVITED   = 0;
    public const ATTENDING = 1;
    public const WAITING   = 2;

    public function __construct(private DatabaseInterface $db)
    {
    }

    public function get(int $id): ?object
    {
        $db    = $this->db;
        $query = $this->getEventQuery()
            ->select($db->quoteName(['r.uid', 'r.status', 'r.waiting', 'r.places', 'r.comment']))
            ->join('INNER', $db->quoteName('#__jem_register', 'r'), $db->quoteName('r.event') . ' = ' . $db->quoteName('e.id'))
            ->where($db->quoteName('r.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject();
    }

    /** @param object $registration the row that JEM has deleted */
    public function getDeleted(int $eventId, object $registration): ?object
    {
        $db  = $this->db;
        $row = $db->setQuery(
            $this->getEventQuery()->where($db->quoteName('e.id') . ' = :id')->bind(':id', $eventId, ParameterType::INTEGER)
        )->loadObject();

        if ($row) {
            foreach (['uid' => 0, 'status' => self::ATTENDING, 'waiting' => 0, 'places' => 1, 'comment' => ''] as $name => $default) {
                $row->$name = $registration->$name ?? $default;
            }
        }

        return $row;
    }

    public function getState(object $row): int
    {
        return (int) $row->status === self::ATTENDING && $row->waiting ? self::WAITING : (int) $row->status;
    }

    /** The same rules as the e-mails of JEM: no invitation for an event that the user cannot open. */
    public function mayInvite(object $row): bool
    {
        if ((int) $row->published !== 1) {
            return false;
        }

        $file = JPATH_SITE . '/components/com_jem/classes/invitationaccess.class.php';

        if (!is_file($file)) {
            return true;        // an older version of JEM
        }

        require_once $file;

        return (new \JemInvitationAccess($this->db))->message((int) $row->id, (int) $row->uid) === '';
    }

    private function getEventQuery(): QueryInterface
    {
        $db = $this->db;

        return $db->getQuery(true)
            ->select($db->quoteName(['e.id', 'e.title', 'e.dates', 'e.times', 'e.created_by', 'e.published']))
            ->from($db->quoteName('#__jem_events', 'e'));
    }
}
