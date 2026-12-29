<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Privacy\Uddeim\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Privacy\CollectCapabilitiesEvent;
use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Component\Privacy\Administrator\Export\Domain;
use Joomla\Component\Privacy\Administrator\Plugin\PrivacyPlugin;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Component\Uddeim\Site\Service\UserData;

/**
 * The uddeIM data of a user or guest in the privacy requests of Joomla. Joomla finds the person by the e-mail
 * address. With a removal it keeps the account, without its name and address, so the plugin for deleted
 * accounts does not run.
 */
final class Uddeim extends PrivacyPlugin implements SubscriberInterface
{
    /** The seconds that uddeIM adds to the times in its tables. */
    private int $offset = 0;

    public static function getSubscribedEvents(): array
    {
        return [
            'onPrivacyExportRequest'            => 'export',
            'onPrivacyRemoveData'               => 'remove',
            'onPrivacyCollectAdminCapabilities' => 'describe',
        ];
    }

    /** What uddeIM stores, for the page Capabilities of Joomla. */
    public function describe(CollectCapabilitiesEvent $event): void
    {
        $event->addResult([
            'uddeIM' => [
                Text::_('PLG_PRIVACY_UDDEIM_STORES_MESSAGES'),
                Text::_('PLG_PRIVACY_UDDEIM_STORES_SETTINGS'),
                Text::_('PLG_PRIVACY_UDDEIM_STORES_GUESTS'),
            ],
        ]);
    }

    public function export(ExportRequestEvent $event): void
    {
        $userId = (int) $event->getUser()?->id;
        $data   = new UserData($this->getDatabase());
        // This also loads the functions of uddeIM that read encrypted messages.
        $config = $this->getApplication()->bootComponent('com_uddeim')->getApi()->getConfiguration();
        $this->offset = (int) round((float) $config->timezone * 3600);
        $result = [$this->exportMessages($data, $userId, (string) $event->getRequest()->email, $config)];

        if ($userId) {
            $settings = $this->createDomain('uddeim_settings', 'uddeim_settings_data');
            $lists    = $this->createDomain('uddeim_contact_lists', 'uddeim_contact_lists_data');
            $blocks   = $this->createDomain('uddeim_blocked_users', 'uddeim_blocked_users_data');
            $reports  = $this->createDomain('uddeim_reports', 'uddeim_reports_data');

            if ($row = $data->getSettings($userId)) {
                $this->addItem($settings, $row, (int) $row['id']);
            }

            foreach ($data->getContactLists($userId) as $list) {
                $this->addItem($lists, ['members' => implode(', ', $list['members'])] + $list);
            }

            foreach ($data->getBlockedUsers($userId) as $username) {
                $this->addItem($blocks, ['username' => $username]);
            }

            foreach ($data->getReports($userId) as $report) {
                $this->addItem($reports, ['date' => $this->getDate($report['reported']), 'message_id' => $report['mid'], 'reason' => $report['reason']], (int) $report['id']);
            }

            array_push($result, $settings, $lists, $blocks, $reports);
        }

        $event->addResult($result);
    }

    public function remove(RemoveDataEvent $event): void
    {
        $userId = (int) $event->getUser()?->id;

        try {
            $data = new UserData($this->getDatabase());

            if ($userId) {
                $data->removeSettings($userId);
                $data->emptyMailbox($userId);
            }

            $data->removeGuest((string) $event->getRequest()->email);
        } catch (\Throwable $e) {
            // The other plugins must still remove their data, but the administrator has to know.
            // Joomla changes the address of the account, so repeating the request only helps for a guest.
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_privacy_uddeim');
            }

            $text = $userId ? Text::sprintf('PLG_PRIVACY_UDDEIM_FAILED_USER', $userId) : Text::_('PLG_PRIVACY_UDDEIM_FAILED');
            $this->getApplication()->enqueueMessage($text, 'error');
        }
    }

    private function exportMessages(UserData $data, int $userId, string $email, object $config): Domain
    {
        $domain = $this->createDomain('uddeim_messages', 'uddeim_messages_data');

        foreach ($data->getMessages($userId, $email) as $row) {
            $sent = $userId ? (int) $row->fromid === $userId : (int) $row->fromid === 0;
            // What this person wrote as a guest, although there is an account with the address now.
            $sent = $sent || ((int) $row->fromid === 0 && !$row->systemflag && strcasecmp((string) $row->publicemail, $email) === 0);

            $this->addItem($domain, [
                'date'      => $this->getDate($row->datum),
                'direction' => $sent ? 'sent' : 'received',
                'from'      => $this->getName($row, 'from', $config),
                'to'        => $this->getName($row, 'to', $config),
                'message'   => $this->getText($row, $config),
                'files'     => implode(', ', $row->files),
                'read'      => (int) $row->toread,
                'archived'  => (int) $row->archived,
                'in_trash'  => (int) ($sent ? $row->totrashoutbox : $row->totrash),
            ], (int) $row->id);
        }

        return $domain;
    }

    private function getDate(mixed $time): string
    {
        return $time ? Factory::getDate((int) $time - $this->offset)->toISO8601() : '';
    }

    /** The name as uddeIM shows it, without the e-mail address of a guest. */
    private function getName(object $row, string $side, object $config): string
    {
        if ($side === 'from' && $row->systemflag) {
            return (string) $row->systemmessage;
        }

        $id   = (int) $row->{$side . 'id'};
        $name = (string) $row->{$side . ($config->realnames ? 'name' : 'username')};

        return $name !== '' ? $name : ($id ? 'User ID ' . $id : ((string) $row->publicname ?: 'Guest'));
    }

    private function getText(object $row, object $config): string
    {
        if (\in_array((int) $row->cryptmode, [2, 4], true)) {
            return '(protected with a password, uddeIM cannot read it)';
        }

        $text = uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey, $read);

        return $read ? stripslashes((string) $text) : '(uddeIM cannot read this message)';
    }

    /** One wrong character would make the whole file of Joomla unreadable, so only keep what XML allows. */
    private function addItem(Domain $domain, array $fields, ?int $id = null): void
    {
        $fields = array_map(static fn (mixed $value): string => (string) preg_replace(
            '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',
            '',
            mb_scrub((string) $value, 'UTF-8')
        ), $fields);
        $domain->addItem($this->createItemFromArray($fields, $id));
    }
}
