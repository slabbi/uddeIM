<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;
use Uddeim\Component\Uddeim\Site\Service\MessageReference;
use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;

/**
 * Shared base for the pages with a list of messages: inbox, outbox, archive, trash can and conversations.
 * The public properties are the values for the templates.
 */
abstract class MessageListHtmlView extends MailboxHtmlView
{
    /** Task of the page. */
    protected const PAGE = '';

    /** Tasks of the form around the list and of moving the checked messages to the trash can. */
    protected const FORM_TASK = '';
    protected const DELETE_TASK = '';

    /** Number of characters of a message in a list over the full width. */
    private const WIDE_LENGTH = 160;

    /** Boxes the search looks in, when these are not the box of the page. */
    protected const SEARCH_BOXES = [];

    /** @var string password for encrypted messages */
    public $cryptpass = '';

    /** @var object[] messages on this page, see prepareItem() of the page for the values */
    public $items = [];

    /** @var string HTML of the filter above the list */
    public $filterTop = '';

    /** @var string HTML of the choice between private messages and notices of the forum, only in the inbox */
    public $kindFilter = '';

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

    /** @var array<string, array{url: string, label: string, icon: string}> sort links for "user" and "date", empty when sorting is off */
    public $sortLinks = [];

    /** @var string HTML of the page numbers, empty for one page */
    public $pagination = '';

    /** @var string address that shows all messages on one page */
    public $showAllUrl = '';

    /** @var string[] lines of text below the list */
    public $notes = [];

    /** @var string warning that there are too many messages */
    public $limitWarning = '';

    /**
     * Values of one message for the template.
     *
     * @param string $pageQuery part of an address: the page of the list
     * @param string $listQuery part of an address: filter and sorting
     */
    abstract protected function prepareItem(object $row, string $pageQuery, string $listQuery): object;

    public function display($tpl = null)
    {
        $this->menu = $this->renderMenu(static::PAGE);
        $status = $this->prepareContent();
        $this->footer = $this->renderFooter($status);

        parent::display($tpl);
    }

    /**
     * The values of the list with its filter and search bar, without the menu and the bottom bar.
     *
     * @return string text for the bottom bar
     */
    public function prepareContent(): string
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\MessageListModel $model */
        $model  = $this->getModel();
        $config = $this->config;
        $page   = static::PAGE;
        $state  = $model->getState();
        $total  = $model->getTotal($config);
        $sort   = (int) $state->get('list.sort');
        $filter = [$state->get('filter.user'), $state->get('filter.unread'), $state->get('filter.flagged')];

        $kind   = $page === 'inbox' ? (int) $state->get('filter.kind') : 0;

        $filterQuery = \uddeIMmailboxListQuery(
            array_combine(['filter_user', 'filter_unread', 'filter_flagged'], $filter) + ['filter_kind' => $kind]
        );
        $listQuery   = $filterQuery . \uddeIMmailboxListQuery(['sort_mode' => $sort]);

        $status = $this->describeStorage();
        $rows   = $model->getItems($config);

        $printFilter = fn () => $this->renderFilter($page, $filter, (int) $total, $sort, $kind);
        $this->filterTop = in_array($config->enablefilter, [1, 3]) ? $printFilter() : '';
        $this->kindFilter = $page === 'inbox' ? $this->renderKindFilter($filter, $sort, $kind) : '';

        $search = $model->getSearch($config);
        $this->searchBar = $this->capture(
            'uddeIMprintSearch', $search, $page, $this->itemId, $total, $listQuery, static::SEARCH_BOXES ?: [$page], null, $config
        );

        if (!$rows) {
            $this->emptyMessage = $this->capture(
                'uddeIMshowNoMessage', $page, $filter[0] || ($kind && $kind !== \uddeIMgetInboxKind()) || $search?->isActive(), $filter[1], $filter[2]
            );

            return 'none';
        }

        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/uddeimtools.js');

        $this->prepareList($rows, $listQuery);

        $this->formAction   = $this->link(static::FORM_TASK);
        $this->deleteUrl    = $this->getDeleteUrl($listQuery);
        $this->sortLinks    = $config->enablesort ? $this->prepareSortLinks($sort, $filterQuery) : [];
        $this->filterBottom = in_array($config->enablefilter, [2, 3]) ? $printFilter() : '';

        return $status;
    }

    /** Text at the bottom about the number of stored messages, "none" for no text. */
    protected function describeStorage(): string
    {
        return 'none';
    }

    /** Sets the limit warning and returns the text about the number of stored messages. */
    protected function describeLimit(int $stored, string $boxes, string $warning): string
    {
        $config = $this->config;
        $text = _UDDEIM_INBOX_LIMIT_1 . ' ' . $stored . ' '
            . ($stored == 1 ? _UDDEIM_INBOX_LIMIT_2_SINGULAR : _UDDEIM_INBOX_LIMIT_2) . ' ' . $boxes;

        $limit = MailboxLimit::get((int) $this->userId, $config, $config->usergid);

        if ($limit !== null) {
            $text .= ' ' . _UDDEIM_SHOWINBOXLIMIT_2 . ' ' . $limit . ').';
            $this->limitWarning = $stored > $limit ? $text . ' ' . $warning : '';
        }

        return $text;
    }

    /** The page with only a text, for example when the user may not use this box. */
    protected function displayText(string $text, $tpl = null): void
    {
        $this->menu         = $this->renderMenu(static::PAGE);
        $this->emptyMessage = '<div id="uddeim-overview"><p><b>' . $text . '</b></p></div>';
        $this->footer       = $this->renderFooter();
        $this->render($tpl);
    }

    /** Show the template with the values that are set. */
    protected function render($tpl = null): void
    {
        parent::display($tpl);
    }

    /** The messages of this page and the page numbers. */
    protected function prepareList(array $rows, string $listQuery = ''): void
    {
        $model = $this->getModel();
        $total = $model->getTotal($this->config);
        $limit = $model->getLimit($this->config);
        $start = $model->getStart($this->config);

        $this->preload($rows);

        $hasWideText = \uddeIMstyleHtmlPath($this->config) !== '' && in_array(static::PAGE, ['inbox', 'outbox', 'archive', 'trashcan'], true);

        foreach ($rows as $row) {
            $item = $this->prepareItem($row, '&limit=' . $limit . '&limitstart=' . $start, $listQuery);

            // A list over the full width has room for more words.
            if ($hasWideText) {
                $item->wideText = $this->firstWords($row, self::WIDE_LENGTH);
            }

            $this->items[] = $item;
        }

        if ($total > $limit) {
            $this->preparePagination($total, $start, $limit, $listQuery);
        }
    }

    /** Get what every row needs at once, instead of with a query for each row. */
    protected function preload(array $rows): void
    {
        \uddeIMpreloadPics(array_merge(array_column($rows, 'fromid'), array_column($rows, 'toid')), $this->config);

        if ($this->config->showonline) {
            OnlineStatus::preload(array_merge(array_column($rows, 'fromid'), array_column($rows, 'toid')), $this->config);
        }

        if ($this->config->showlistattachment) {
            Attachments::preloadCounts(array_column($rows, 'id'));
        }
    }

    protected function preparePagination(int $total, int $start, int $limit, string $listQuery): void
    {
        $links = (new \uddeIMmosPageNav($total, $start, $limit))->writePagesLinks(
            'index.php?option=com_uddeim&task=' . static::PAGE . '&Itemid=' . $this->itemId . $listQuery
        );
        $this->pagination = \uddeIMarrowReplace($links, $this->config);
        $this->showAllUrl = $this->link(static::PAGE, '&limitstart=0&limit=' . $total . $listQuery);
    }

    /** Address that moves the checked messages to the trash can. */
    protected function getDeleteUrl(string $listQuery): string
    {
        return $this->link(static::DELETE_TASK, '&limitstart=0&limit=' . $this->getModel()->getLimit($this->config) . $listQuery);
    }

    /** A click on the active column reverses the order, the other column starts with its default order. */
    private function prepareSortLinks(int $sort, string $filterQuery): array
    {
        $links = [];

        foreach (['date' => 0, 'user' => 2] as $column => $descending) {
            [$mode, $icon, $label] = match ($sort) {
                $descending     => [$descending + 1, 'icon_down.gif', _UDDEIM_UP],
                $descending + 1 => [$descending, 'icon_up.gif', _UDDEIM_DOWN],
                default         => [$descending, 'icon_updown.gif', _UDDEIM_UPDOWN],
            };
            $links[$column] = [
                'url'   => \uddeIMsefRelToAbs(
                    'index.php?option=com_uddeim&task=' . static::PAGE . '&sort_mode=' . $mode . '&Itemid=' . $this->itemId . $filterQuery
                ),
                'label' => $label,
                'icon'  => $icon,
            ];
        }

        return $links;
    }

    protected function countAttachments(object $row): int
    {
        return $this->config->showlistattachment ? (int) \uddeIMgetAttachmentCount($row->id) : 0;
    }

    protected function formatDate($timestamp): string
    {
        return (string) \uddeDate($timestamp, $this->config, \uddeIMgetUserTZ());
    }

    /** Name of a user, with a link, a picture and the online status when these are switched on. */
    protected function linkUser($userId, string $name): string
    {
        if ($this->config->showcblink) {
            $name = \uddeIMshowThumbOrLink($userId, $name, $this->config);
        }
        if ($this->config->showonline) {
            $name .= $this->describeOnline($userId);
        }

        return (string) $name;
    }

    /** The first words of a message, escaped for output. The setting of the administrator, or more when $minimum is higher. */
    protected function firstWords(object $row, int $minimum = 0): string
    {
        $config = $this->config;
        $text   = \uddeIMgetMessage($row->message, $this->cryptpass, $row->cryptmode, $row->crypthash, $config->cryptkey);

        $isAbout = false;

        if ($row->systemflag || $config->allowbb) {
            $text = \uddeIMbbcode_strip(MessageReference::separate((string) $text, $isAbout));
        }

        $text   = stripslashes($text ?? '');
        $length = max((int) $config->firstwordsinbox, $minimum);

        // The title of a forum post, or of another item, must leave room for the message.
        if ($isAbout) {
            $length = max($length, 100);
        }

        // A system message without a user comes from the site itself. Its first line says what it is about, like a subject.
        if ((int) $row->systemflag === 1 && !$row->fromid) {
            $text   = explode("\n", ltrim($text), 2)[0];
            $length = max($length, 100);
        }

        $text = \uddeIMteaser($text, $length, $config->quotedivider, $config->languagecharset);

        return str_replace(
            ['&amp;#', '&amp;&lt;/br&gt;'], ['&#', ' '], htmlspecialchars($text, ENT_QUOTES, $config->charset)
        );
    }
}
