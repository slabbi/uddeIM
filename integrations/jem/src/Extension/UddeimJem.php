<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJem\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\UddeimJem\Helper\Notices;
use Uddeim\Plugin\System\UddeimJem\Helper\Registrations;

/**
 * JEM with uddeIM: notices in the inbox about registrations, cancellations and the waiting list of an event.
 * JEM tells the same events to its own plugin for e-mails.
 */
final class UddeimJem extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return [
            'onEventUserRegistered'    => 'announceRegistration',
            'onUserOnOffWaitinglist'   => 'announceWaitingList',
            'onEventUserUnregistered'  => 'announceCancellation',
            'onJemAfterAttendeeDelete' => 'announceOwnCancellation',
        ];
    }

    /** Arguments of JEM: ID of the registration, places, and whether only the attendee must be told. */
    public function announceRegistration(EventInterface $event): void
    {
        $this->announceState($event, (bool) $this->getArgument($event, 2), false);
    }

    /** A place on the waiting list, or from the waiting list to another status. Arguments: ID, only the attendee. */
    public function announceWaitingList(EventInterface $event): void
    {
        $this->announceState($event, (bool) $this->getArgument($event, 1), true);
    }

    /** Arguments of JEM: ID of the event and the deleted registration. */
    public function announceCancellation(EventInterface $event): void
    {
        $eventId      = (int) $this->getArgument($event, 0);
        $registration = $this->getArgument($event, 1);

        if (\is_object($registration)) {
            $this->sendCancellation($eventId, $registration);
        }
    }

    /**
     * JEM 5.0.2 does not call onEventUserUnregistered when users cancel their own registration, because the
     * registration that it has at hand does not name the event. It still calls this event, with the same row.
     */
    public function announceOwnCancellation(EventInterface $event): void
    {
        $registration = $this->getArgument($event, 0);
        $app          = $this->getApplication();

        if (\is_object($registration) && empty($registration->event) && $app->isClient('site')) {
            $registration        = clone $registration;
            $registration->uid ??= (int) $app->getIdentity()?->id;
            $this->sendCancellation($app->getInput()->getInt('rdid', 0), $registration);
        }
    }

    private function sendCancellation(int $eventId, object $registration): void
    {
        $this->notify(static function (Notices $notices, Registrations $registrations) use ($eventId, $registration): void {
            $row = $registrations->getDeleted($eventId, $registration);

            if ($row) {
                match ($registrations->getState($row)) {
                    Registrations::ATTENDING => $notices->send($row, 'CANCELLED'),
                    Registrations::WAITING   => $notices->send($row, 'LEFT_WAITING'),
                    Registrations::INVITED   => $notices->send($row, 'UNINVITED', true),
                    default                  => null,
                };
            }
        });
    }

    private function announceState(EventInterface $event, bool $attendeeOnly, bool $waitingList): void
    {
        $id = (int) $this->getArgument($event, 0);

        $this->notify(static function (Notices $notices, Registrations $registrations) use ($id, $attendeeOnly, $waitingList): void {
            $row = $registrations->get($id);

            if ($row) {
                match ($registrations->getState($row)) {
                    Registrations::ATTENDING => $notices->send($row, $waitingList ? 'PROMOTED' : 'ATTENDING', $attendeeOnly),
                    Registrations::WAITING   => $notices->send($row, 'WAITING', $attendeeOnly),
                    Registrations::DECLINED  => $notices->send($row, 'DECLINED', $attendeeOnly),
                    Registrations::INVITED   => $registrations->mayInvite($row) ? $notices->send($row, 'INVITED', true) : null,
                    default                  => null,
                };
            }
        });
    }

    /** JEM leaves out the last arguments when they have their default. */
    private function getArgument(EventInterface $event, int $index): mixed
    {
        return $event->getArguments()[$index] ?? null;
    }

    /** After a fault JEM goes on, so that a registration is never lost. The reason is in the log of Joomla. */
    private function notify(callable $send): void
    {
        try {
            $api = $this->getApi();

            if ($api) {
                $userId = (int) $this->getApplication()->getIdentity()?->id;        // no user on the command line
                $send(new Notices($api, $this->params, $userId), new Registrations($this->getDatabase()));
            }
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_system_uddeim_jem');
            }
        }
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        return $api && method_exists($api, 'sendNotice') ? $api : null;
    }
}
