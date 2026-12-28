<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Help;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The help page. It only explains what this user can use. */
class HtmlView extends MailboxHtmlView
{
    /**
     * @var object[] one for every page of uddeIM: name (inbox, outbox, ...), title, icon (file name, empty without menu
     *               icons), text, items (HTML of the explanations of icons and settings, can be empty) and explanations
     *               (the same as values, see explain(), also of the actions that the lists show as words)
     */
    public $sections = [];

    /** @var string name of the section to show, for a style that shows one section at a time, can be empty */
    public $topic = '';

    public function display($tpl = null)
    {
        $config     = $this->config;
        $this->menu = $this->renderMenu('help');
        $this->topic = Factory::getApplication()->getInput()->getCmd('topic', '');

        if ($config->enablepostbox) {
            $this->addSection('postbox', _UDDEIM_POSTBOX, 'menu_postbox.png', _UDDEIM_HELP_POSTBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'archive', 'recall']),
            ]);
        } else {
            $this->addSection('inbox', _UDDEIM_INBOX, 'menu_inbox.gif', _UDDEIM_HELP_INBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'archive']),
            ]);
            $this->addSection('outbox', _UDDEIM_OUTBOX, 'menu_outbox.gif', _UDDEIM_HELP_OUTBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_OREAD, _UDDEIM_HELP_OUNREAD, false),
                ...$this->explainActions(['delete', 'forward', 'recall']),
            ]);
        }
        if ($this->canUseTrash()) {
            $this->addSection('trashcan', _UDDEIM_TRASHCAN, 'menu_trashcan.gif', _UDDEIM_HELP_TRASHCAN, [
                ...$this->explainStatus(_UDDEIM_HELP_TREAD, _UDDEIM_HELP_TUNREAD, false, false),
                ...$this->explainActions(['restore']),
            ]);
        }
        if ($config->allowarchive) {
            $this->addSection('archive', _UDDEIM_ARCHIVE, 'menu_archive.gif', _UDDEIM_HELP_ARCHIVE, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'unarchive']),
            ]);
        }
        if ($this->canUseLists()) {
            $this->addSection('lists', _UDDEIM_LISTS, 'menu_book.gif', _UDDEIM_HELP_USERLISTS);
        }
        $this->addSection('settings', _UDDEIM_SETTINGS, 'menu_settings.gif', _UDDEIM_HELP_SETTINGS, $this->explainSettings());
        $this->addSection('new', _UDDEIM_COMPOSE, 'menu_new.gif', _UDDEIM_HELP_COMPOSE);

        $this->footer = $this->renderFooter('none', 'help');

        parent::display($tpl);
    }

    private function addSection(string $name, string $title, string $icon, string $text, array $explanations = []): void
    {
        $config = $this->config;
        // Only explain the actions when the lists show icons for them, words need no explanation.
        $listed = array_filter($explanations, static fn (object $item): bool => !$item->isAction || $config->actionicons);

        $this->sections[] = (object) [
            'name'         => $name,
            'title'        => $title,
            'icon'         => $config->showmenuicons ? $icon : '',
            'text'         => $text,
            'items'        => array_values(array_map(static fn (object $item): string => $item->html, $listed)),
            'explanations' => $explanations,
        ];
    }

    /**
     * An explanation: name (of an icon such as read or delete, or of a part of the settings), title (of a part of the
     * settings), text, url (of a part of the settings), isAction and html (all of this for a list).
     */
    private function explain(string $name, string $html, string $text, bool $isAction = false, string $title = '', string $url = ''): object
    {
        return (object) ['name' => $name, 'title' => $title, 'text' => $text, 'url' => $url, 'isAction' => $isAction, 'html' => $html . $text];
    }

    private function explainStatus(string $read, string $unread, bool $withFlags = true, bool $withFiles = true): array
    {
        $config = $this->config;
        $items  = [
            $this->explain('read', $GLOBALS['uddeicons_readpic'] . ' ', $read),
            $this->explain('unread', $GLOBALS['uddeicons_unreadpic'] . ' ', $unread),
        ];

        if ($withFlags && $config->allowflagged) {
            $items[] = $this->explain('flagged', $GLOBALS['uddeicons_flagged'] . ' ', _UDDEIM_HELP_FLAGGED);
            $items[] = $this->explain('unflagged', $GLOBALS['uddeicons_unflagged'] . ' ', _UDDEIM_HELP_UNFLAGGED);
        }
        if ($config->showonline) {
            $items[] = $this->explain('online', $GLOBALS['uddeicons_onlinepic'] . ' ', _UDDEIM_HELP_ONLINE);
            $items[] = $this->explain('offline', $GLOBALS['uddeicons_offlinepic'] . ' ', _UDDEIM_HELP_OFFLINE);
        }
        if ($withFiles && $config->enableattachment && $config->showlistattachment) {
            $items[] = $this->explain(
                'attachment', $this->showIcon('attachment.gif', _UDDEIM_ATTACHMENT), _UDDEIM_HELP_ATTACHMENT
            );
        }

        return $items;
    }

    private function explainActions(array $names): array
    {
        $config  = $this->config;
        $actions = [
            'delete'    => ['trash.gif', _UDDEIM_DELETELINK, _UDDEIM_HELP_DELETE, true],
            'forward'   => ['forward.gif', _UDDEIM_FORWARDLINK, _UDDEIM_HELP_FORWARD, $config->allowforwards],
            'archive'   => ['archive.gif', _UDDEIM_STORE, _UDDEIM_HELP_ARCHIVEMSG, $config->allowarchive],
            'unarchive' => ['unarchive.gif', _UDDEIM_UNARCHIVE, _UDDEIM_HELP_UNARCHIVEMSG, true],
            'recall'    => ['restore.gif', _UDDEIM_RECALL, _UDDEIM_HELP_RECALL, true],
            'restore'   => ['recycle.gif', _UDDEIM_RESTORE, _UDDEIM_HELP_RECYCLE, true],
        ];
        $items   = [];

        foreach ($names as $name) {
            [$icon, $label, $text, $isAvailable] = $actions[$name];
            if ($isAvailable) {
                $items[] = $this->explain($name, $this->showIcon($icon, $label), $text, true);
            }
        }

        return $items;
    }

    private function showIcon(string $icon, string $label): string
    {
        return '<img src="' . $this->icon($icon) . '" alt="' . $label . '" title="' . $label . '" /> ';
    }

    private function explainSettings(): array
    {
        $config = $this->config;
        $parts  = [
            'notification' => [$this->isOpen($config->allowemailnotify), _UDDEIM_EMN, _UDDEIM_HELP_NOTIFY],
            'responder'    => [$this->isOpen($config->autoresponder), _UDDEIM_AUTORESPONDER, _UDDEIM_HELP_AUTORESPONDER],
            'forward'      => [$this->isOpen($config->autoforward), _UDDEIM_AUTOFORWARD, _UDDEIM_HELP_AUTOFORWARD],
            'blocked'      => [$config->blocksystem, _UDDEIM_BLOCKSYSTEM, _UDDEIM_HELP_BLOCKING],
            'feed'         => [$this->isOpen($config->enablerss), _UDDEIM_RSS_FEED, _UDDEIM_HELP_FEED],
            'forumnotices' => [\uddeIMhasForumNotices(), Text::_('COM_UDDEIM_FORUM_NOTICES'), Text::_('COM_UDDEIM_FORUM_NOTICES_EXP')],
            'options'      => [$this->hasOptions(), _UDDEIM_OPTIONS, _UDDEIM_HELP_MISC],
        ];
        $items  = [];

        foreach ($parts as $name => [$enabled, $title, $text]) {
            if ($enabled) {
                $items[] = $this->explain(
                    $name, '<b>' . $title . '</b><br />', $text, false, $title, $this->link('settings', '&part=' . $name)
                );
            }
        }

        return $items;
    }
}
