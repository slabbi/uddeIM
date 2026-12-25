<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Inbox;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The inbox. The properties below are the values for the templates in tmpl/inbox. */
class HtmlView extends MailboxHtmlView
{
    /** @var string password for encrypted messages */
    public $cryptpass = '';

    /**
     * @var object[] messages on this page: id, unread, flagged, encrypted, attachments (number),
     *               url, text (first words), date, sender (HTML), senderStyle (attribute),
     *               readStatus and flagStatus (HTML), actions (forward, archive, delete: url, label, icon)
     *               An icon is a file name, $this->icon() gives its address.
     */
    public $items = [];

    /** @var string HTML of the filter above the list */
    public $filterTop = '';

    /** @var string HTML of the filter below the list */
    public $filterBottom = '';

    /** @var string HTML of the search bar */
    public $searchBar = '';

    /** @var string HTML shown instead of the list when there are no messages */
    public $emptyMessage = '';

    /** @var string address the list is sent to */
    public $formAction = '';

    /** @var string address that moves the checked messages to the trash can */
    public $deleteUrl = '';

    /** @var array<string, array{url: string, label: string, icon: string}> sort links for "sender" and "date", empty when sorting is off */
    public $sortLinks = [];

    /** @var string HTML of the page numbers, empty for one page */
    public $pagination = '';

    /** @var string address that shows all messages on one page */
    public $showAllUrl = '';

    /** @var string[] lines below the list about messages that are deleted automatically */
    public $notes = [];

    /** @var string warning that there are too many messages */
    public $limitWarning = '';

    public function display($tpl = null)
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\InboxModel $model */
        $model  = $this->getModel();
        $config = $this->config;
        $state  = $model->getState();
        $total  = $model->getTotal($config);
        $sort   = (int) $state->get('list.sort');
        $filter = [$state->get('filter.user'), $state->get('filter.unread'), $state->get('filter.flagged')];

        $filterQuery = \uddeIMmailboxListQuery(array_combine(['filter_user', 'filter_unread', 'filter_flagged'], $filter));
        $listQuery   = $filterQuery . \uddeIMmailboxListQuery(['sort_mode' => $sort]);

        [$storedMessages, $this->limitWarning] = $this->describeLimit($model->getStored($config));
        $rows = $model->getItems($config);

        $this->menu = $this->capture('uddeIMprintMenu', $this->userId, 'inbox', $this->itemId, $config);

        $printFilter = fn () => $this->capture(
            'uddeIMprintFilter', $this->userId, 'inbox', $total, $this->itemId, $config, ...[...$filter, $sort]
        );
        $this->filterTop = in_array($config->enablefilter, [1, 3]) ? $printFilter() : '';

        $search = $model->getSearch($config);
        $this->searchBar = $this->capture('uddeIMprintSearch', $search, 'inbox', $this->itemId, $total, $listQuery, ['inbox']);

        if (!$rows) {
            $this->emptyMessage = $this->capture(
                'uddeIMshowNoMessage', 'inbox', $filter[0] || $search?->isActive(), $filter[1], $filter[2]
            );
            $this->footer = \uddeIMcontentBottomborder($this->userId, $this->itemId, 'standard', 'none', $config);
            parent::display($tpl);

            return;
        }

        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/uddeimtools.js');

        $limit = $model->getLimit($config);
        $start = $model->getStart($config);

        foreach ($rows as $row) {
            $this->items[] = $this->prepareItem($row, '&limit=' . $limit . '&limitstart=' . $start, $listQuery);
        }

        $this->formAction = $this->link('inboxfork');
        $this->deleteUrl  = $this->link('muldelete', '&limitstart=0&limit=' . $limit . $listQuery);
        $this->sortLinks  = $config->enablesort ? $this->prepareSortLinks($sort, $filterQuery) : [];

        $pageNav = new \uddeIMmosPageNav($total, $start, $limit);

        if ($total > $limit) {
            $links = $pageNav->writePagesLinks('index.php?option=com_uddeim&task=inbox&Itemid=' . $this->itemId . $listQuery);
            $this->pagination = \uddeIMarrowReplace($links, $config->templatedir);
            $this->showAllUrl = $this->link('inbox', '&limitstart=0&limit=' . $total . $listQuery);
        }

        if ($config->ReadMessagesLifespanNote) {
            $this->notes[] = _UDDEIM_READ_INFO_1 . $config->ReadMessagesLifespan * 1 . _UDDEIM_READ_INFO_2;
        }
        if ($config->UnreadMessagesLifespanNote) {
            $this->notes[] = _UDDEIM_UNREAD_INFO_1 . $config->UnreadMessagesLifespan * 1 . _UDDEIM_UNREAD_INFO_2;
        }

        $this->filterBottom = in_array($config->enablefilter, [2, 3]) ? $printFilter() : '';
        $this->footer = \uddeIMcontentBottomborder($this->userId, $this->itemId, 'standard', $storedMessages, $config);

        parent::display($tpl);
    }

    /**
     * How many messages are stored, and the warning when that is more than allowed.
     *
     * @return array{string, string}
     */
    private function describeLimit(int $stored): array
    {
        $config = $this->config;
        $text = _UDDEIM_INBOX_LIMIT_1 . ' ' . $stored . ' '
            . ($stored == 1 ? _UDDEIM_INBOX_LIMIT_2_SINGULAR : _UDDEIM_INBOX_LIMIT_2) . ' '
            . ($config->inboxlimit && $config->allowarchive ? _UDDEIM_ARC_UNIVERSE_BOTH : _UDDEIM_ARC_UNIVERSE_INBOX);

        // Without a limit for the inbox, only the archive has one.
        if (!$config->inboxlimit) {
            return [$text . '.', ''];
        }

        if (\uddeIMisAdmin($config->usergid) || \uddeIMisAdmin2($config->usergid, $config)) {
            return [$text, ''];
        }

        $text .= ' ' . _UDDEIM_SHOWINBOXLIMIT_2 . ' ' . $config->maxarchive . ').';

        return [$text, $stored > $config->maxarchive ? $text . ' ' . _UDDEIM_INBOX_LIMIT_4 : ''];
    }

    /** A click on the active column reverses the order, the other column starts with its default order. */
    private function prepareSortLinks(int $sort, string $filterQuery): array
    {
        $links = [];

        foreach (['date' => 0, 'sender' => 2] as $column => $descending) {
            [$mode, $icon, $label] = match ($sort) {
                $descending     => [$descending + 1, 'icon_down.gif', _UDDEIM_UP],
                $descending + 1 => [$descending, 'icon_up.gif', _UDDEIM_DOWN],
                default         => [$descending, 'icon_updown.gif', _UDDEIM_UPDOWN],
            };
            $links[$column] = [
                'url'   => \uddeIMsefRelToAbs(
                    'index.php?option=com_uddeim&task=inbox&sort_mode=' . $mode . '&Itemid=' . $this->itemId . $filterQuery
                ),
                'label' => $label,
                'icon'  => $icon,
            ];
        }

        return $links;
    }

    private function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config    = $this->config;
        $encrypted = in_array($row->cryptmode, [2, 4]);
        $message   = '&messageid=' . $row->id;
        $flag      = $row->flagged ? 'unflag' : 'flag';

        // An encrypted message asks for its password first.
        $actions = [];
        if ($config->allowforwards) {
            $actions['forward'] = [
                'url'   => $this->link($encrypted ? 'forwardpass' : 'forward', $message),
                'label' => _UDDEIM_FORWARDLINK,
                'icon'  => 'forward.gif',
            ];
        }
        if ($config->allowarchive && $row->toread) {
            $actions['archive'] = [
                'url'   => $this->link('archivemessage', $pageQuery . $message),
                'label' => _UDDEIM_STORE,
                'icon'  => 'archive.gif',
            ];
        }
        $actions['delete'] = [
            'url'   => $this->link('delete', $pageQuery . $message . $listQuery),
            'label' => _UDDEIM_DELETELINK,
            'icon'  => 'trash.gif',
        ];

        return (object) [
            'id'          => (int) $row->id,
            'unread'      => !$row->toread,
            'flagged'     => (bool) $row->flagged,
            'encrypted'   => $encrypted,
            'attachments' => $config->showlistattachment ? (int) \uddeIMgetAttachmentCount($row->id) : 0,
            'url'         => $this->link($encrypted ? 'showpass' : 'show', $message),
            'text'        => $this->firstWords($row),
            'date'        => \uddeDate($row->datum, $config, \uddeIMgetUserTZ()),
            'sender'      => $this->describeSender($row),
            'senderStyle' => \uddeIMgetStyleForThumb($config),
            'readStatus'  => \uddeIMreadStatusLink((int) $row->id, (bool) $row->toread, $this->itemId),
            'flagStatus'  => !$config->allowflagged ? '' : "<a href='javascript:uddeIMflgSwitch(\"" . $flag . '","' . $row->id
                . "\");'>" . $GLOBALS[$row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged'] . '</a><br />',
            'actions'     => $actions,
        ];
    }

    /** Name of the sender, with a link, a picture and the online status when these are switched on. */
    private function describeSender(object $row): string
    {
        $config = $this->config;
        $name   = \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname);

        // A system message shows its own sender. Only when that is the user, it links to the user.
        $isUser = !$row->systemflag || $row->systemmessage == $name;
        $sender = $row->systemflag ? $row->systemmessage : $name;

        if (!$row->fromid || !$row->fromname || !$isUser) {
            return (string) $sender;
        }

        if ($config->showcblink) {
            $sender = \uddeIMshowThumbOrLink($row->fromid, $sender, $config);
        }
        if ($config->showonline) {
            $sender .= '&nbsp;' . $GLOBALS[\uddeIMisOnline($row->fromid) ? 'uddeicons_onlinepic' : 'uddeicons_offlinepic'];
        }

        return (string) $sender;
    }

    /** The first words of a message, escaped for output. */
    private function firstWords(object $row): string
    {
        $config = $this->config;
        $text   = \uddeIMgetMessage($row->message, $this->cryptpass, $row->cryptmode, $row->crypthash, $config->cryptkey);

        if ($row->systemflag || $config->allowbb) {
            $text = \uddeIMbbcode_strip($text);
        }

        $text = \uddeIMteaser(stripslashes($text ?? ''), $config->firstwordsinbox, $config->quotedivider, $config->languagecharset);

        return str_replace(
            ['&amp;#', '&amp;&lt;/br&gt;'], ['&#', ' '], htmlspecialchars($text, ENT_QUOTES, $config->charset)
        );
    }
}
