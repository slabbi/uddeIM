<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The parts that every page of the mailbox shares: the menu and the bottom bar, and the filter of the lists.
 * Their HTML is in layouts/navigation, a Joomla template can override it in html/layouts/com_uddeim/navigation.
 */
trait NavigationTrait
{
    /**
     * The title and the menu.
     *
     * @param string $page    name of the current page
     * @param string $section page in the menu that the current page belongs to, for a page that is not in the menu itself
     */
    protected function renderMenu(string $page, string $section = ''): string
    {
        $config = $this->config;
        \uddeIMcurrentSection($section ?: $page);

        return $this->renderLayout('menu', [
            'title'    => (string) $config->showtitle,
            'items'    => $config->showmenuicons == 3 ? [] : $this->getMenuItems($page, $section ?: $page),
            'showText' => in_array($config->showmenuicons, [0, 1]),
            'settingsUrl' => $this->getSettingsUrl($page),
            'helpUrl'     => $this->getHelpUrl($page),
            'page'        => $page,
            'listView'    => $this->prepareListView($section ?: $page),
        ]);
    }

    /** Is the list of messages shown over the full width, instead of beside the message? For styles with their own HTML. */
    protected function isWideList(): bool
    {
        return \uddeIMgetEMNlistview($this->userId, $this->config);
    }

    /** The choice between the two views of the list, null for a page without a list of messages. */
    private function prepareListView(string $page): ?object
    {
        if (\uddeIMstyleHtmlPath($this->config) === '' || !in_array($page, ['inbox', 'outbox', 'postbox', 'archive', 'trashcan'], true)) {
            return null;
        }

        return (object) ['isWide' => $this->isWideList(), 'url' => $this->link('savelistview'), 'page' => $page];
    }

    /** The title for guests, visitors who are not logged in. A contact form has a title of its own. */
    protected function renderGuestMenu(?string $title = null): string
    {
        return $this->renderLayout('guestmenu', [
            'title' => $title !== null ? $this->escapeText($title) : (string) $this->config->showtitle,
        ]);
    }

    /**
     * The bottom bar.
     *
     * @param string $status text about the number of messages, "none" for no text
     * @param string $page   the pages "settings" and "help" have no link to themselves
     */
    protected function renderFooter(string $status = 'none', string $page = ''): string
    {
        $config   = $this->config;
        $isShown  = $config->showinboxlimit || $page === 'userlist';

        return $this->renderLayout('footer', [
            'settingsUrl' => $this->getSettingsUrl($page),
            'helpUrl'     => $this->getHelpUrl($page),
            'status'      => $isShown && $status !== 'none' ? $status : '',
        ]);
    }

    /**
     * The filter of a list.
     *
     * @param array $filter user (id, -1 for guests, 0 for all users), unread and flagged
     * @param int   $total  number of messages, or conversations, that the filter finds
     * @param int   $kind   kind of messages, see renderKindFilter()
     */
    protected function renderFilter(string $page, array $filter, int $total, int $sort, int $kind = 0): string
    {
        [$user, $unread, $flagged] = $filter;
        $config = $this->config;
        $users  = ['0' => _UDDEIM_FILTER_ALL];

        if ($config->pubfrontend) {
            $users['-1'] = _UDDEIM_FILTER_PUBLIC;
        }
        foreach (\uddeIMselectFilter($this->userId, $page, $config) as $row) {
            $users[(int) $row->id] = $this->escapeText($row->displayname);
        }

        $found = $page === 'postbox'
            ? ($total === 1 ? _UDDEIM_FILTEREDUSER : _UDDEIM_FILTEREDUSERS)
            : ($total === 1 ? _UDDEIM_FILTEREDMESSAGE : _UDDEIM_FILTEREDMESSAGES);

        return $this->renderLayout('filter', [
            'action'      => $this->link($page),
            'sort'        => $sort,
            'kind'        => $kind,
            'title'       => match ($page) {
                'outbox'  => _UDDEIM_FILTER_TITLE_OUTBOX,
                'postbox' => _UDDEIM_FILTER_TITLE_POSTBOX,
                default   => _UDDEIM_FILTER_TITLE_INBOX,
            },
            'result'      => $user || $unread || $flagged || ($kind && $kind !== \uddeIMgetInboxKind()) ? $total . ' ' . $found : '',
            'users'       => $users,
            'user'        => (int) $user,
            'unread'      => (bool) $unread,
            'flagged'     => (bool) $flagged,
            'showFlagged' => $config->allowflagged && $page !== 'outbox',
        ]);
    }

    /**
     * The choice between all messages (0), private messages (1) and notices of the forum (2). The other filters and the
     * order stay as they are. Empty when the site has no notices of the forum.
     */
    protected function renderKindFilter(array $filter, int $sort, int $kind): string
    {
        if (!$kind && !\uddeIMhasForumNotices()) {
            return '';
        }

        $query = \uddeIMmailboxListQuery(
            array_combine(['filter_user', 'filter_unread', 'filter_flagged'], $filter) + ['sort_mode' => $sort]
        );
        $kinds = [];

        foreach ([trim(_UDDEIM_FILTER_ALL, ' -'), _UDDEIM_KIND_PRIVATE, _UDDEIM_KIND_FORUM] as $value => $label) {
            // The inbox opens without the notices, so this number tells that there are new ones.
            if ($value === 2 && \uddeIMgetInboxKind() && $unread = \uddeIMgetInboxCount($this->userId, 0, true, 0, null, 2)) {
                $label .= ' (' . $unread . ')';
            }
            $kinds[] = [
                'url'    => $this->link('inbox', \uddeIMmailboxListQuery(['filter_kind' => $value]) . $query),
                'label'  => $label,
                'active' => $value === $kind,
            ];
        }

        return $this->renderLayout('kinds', ['kinds' => $kinds]);
    }

    /** The pages this user can open. The current page is always there. */
    private function getMenuItems(string $page, string $section): array
    {
        $config   = $this->config;
        $settings = $config->showsettingslink == 1 && ($page === 'settings' || $this->hasSettings());
        $items    = [];

        // name of the page: task, label, name of the icon and the CSS class, is it available
        $pages = [
            'overview' => ['overview', Text::_('COM_UDDEIM_OVERVIEW'), 'overview', 
                $page === 'overview' || ($config->showoverview && \uddeIMgetEMNshowoverview($this->userId))],
            'postbox'  => ['postbox', _UDDEIM_POSTBOX, 'postbox', $config->enablepostbox],
            'inbox'    => ['inbox', _UDDEIM_INBOX, 'inbox', !$config->enablepostbox],
            'outbox'   => ['outbox', _UDDEIM_OUTBOX, 'outbox', !$config->enablepostbox],
            'new'      => ['new', _UDDEIM_COMPOSE, 'new', true],
            'trashcan' => ['trashcan', _UDDEIM_TRASHCAN, 'trashcan', $page === 'trashcan' || $this->canUseTrash()],
            'archive'  => ['archive', _UDDEIM_ARCHIVE, 'archive', $page === 'archive' || $config->allowarchive],
            'lists'    => ['showlists', _UDDEIM_LISTS, 'book',
                $page === 'lists' || ($config->allowmultiplerecipients && $this->canUseLists())],
            'settings' => ['settings', _UDDEIM_SETTINGS, 'settings', $settings],
        ];

        foreach ($pages as $name => [$task, $label, $icon, $isAvailable]) {
            if ($isAvailable) {
                $item = $this->createMenuItem(
                    'menu-' . $icon, $label, $name === $page ? '' : $this->link($task), 'menu_' . $icon . '.gif', $this->countMessages($name)
                );
                $item->active = $name === $section;
                $items[] = $item;
            }
        }
        if (\uddeIMcheckKU() && in_array($config->showmenulink, [15, 16])) {
            $items[] = $this->createMenuItem(
                'menu-forum', _UDDEIM_KUNENA_LINK, \uddeIMgetPath('live_site') . '/index.php?option=com_kunena', 'icon_next.gif'
            );
        }

        return $items;
    }

    private function createMenuItem(string $class, string $label, string $url, string $icon, string $count = ''): object
    {
        return (object) [
            'class' => $class,
            'label' => $label,
            'url'   => $url,
            'icon'  => in_array($this->config->showmenuicons, [1, 2]) ? $this->icon($icon) : '',
            'count' => $count,
            'active' => false,
        ];
    }

    /** The numbers behind a name in the menu. */
    private function countMessages(string $page): string
    {
        if (!$this->config->showmenucount) {
            return '';
        }

        $user   = $this->userId;
        $counts = match ($page) {
            'postbox'  => [\uddeIMgetInboxCount($user, 0, true, 0), \uddeIMgetInboxCount($user), \uddeIMgetOutboxCount($user)],
            'inbox'    => [
                \uddeIMgetInboxCount($user, 0, true, 0, null, \uddeIMgetInboxKind()),
                \uddeIMgetInboxCount($user, 0, 0, 0, null, \uddeIMgetInboxKind()),
            ],
            'outbox'   => [\uddeIMgetOutboxCount($user)],
            'trashcan' => [\uddeIMgetTrashcanCount(
                $user, \uddetime($this->config->timezone) - (float) $this->config->TrashLifespan * 86400
            )],
            'archive'  => [\uddeIMgetArchiveCount($user)],
            default    => [],
        };

        return $counts ? '(' . implode('/', $counts) . ')' : '';
    }

    /** Address of the settings for the bottom bar, empty when the link is in the menu or switched off. */
    private function getSettingsUrl(string $page): string
    {
        return $this->config->showsettingslink == 2 && $page !== 'settings' && $this->hasSettings() ? $this->link('settings') : '';
    }

    private function getHelpUrl(string $page): string
    {
        return $this->config->showhelp && $page !== 'help' ? $this->link('help') : '';
    }

    /** The user has something to choose on the page with settings. */
    private function hasSettings(): bool
    {
        $config = $this->config;

        return $config->pubfrontend || $config->allowpopup || $config->blocksystem
            || $this->isOpen($config->allowemailnotify) || $this->isOpen($config->autoresponder)
            || $this->isOpen($config->autoforward) || $this->isOpen($config->enablerss)
            || $config->showoverview || \uddeIMhasForumNotices();
    }

    private function renderLayout(string $name, array $values): string
    {
        return \uddeIMrenderLayout('navigation.' . $name, $values, $this->config);
    }
}
