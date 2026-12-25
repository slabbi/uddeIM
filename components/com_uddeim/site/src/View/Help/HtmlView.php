<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Help;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The help page. It only explains what this user can use. */
class HtmlView extends MailboxHtmlView
{
    /**
     * @var object[] one for every page of uddeIM: title, icon (file name, empty without menu icons), text and items
     *               (HTML of the explanations of icons and settings, can be empty)
     */
    public $sections = [];

    public function display($tpl = null)
    {
        $config     = $this->config;
        $this->menu = $this->capture('uddeIMprintMenu', $this->userId, 'help', $this->itemId, $config);

        if ($config->enablepostbox) {
            $this->addSection(_UDDEIM_POSTBOX, 'menu_postbox.png', _UDDEIM_HELP_POSTBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'archive', 'recall']),
            ]);
        } else {
            $this->addSection(_UDDEIM_INBOX, 'menu_inbox.gif', _UDDEIM_HELP_INBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'archive']),
            ]);
            $this->addSection(_UDDEIM_OUTBOX, 'menu_outbox.gif', _UDDEIM_HELP_OUTBOX, [
                ...$this->explainStatus(_UDDEIM_HELP_OREAD, _UDDEIM_HELP_OUNREAD, false),
                ...$this->explainActions(['delete', 'forward', 'recall']),
            ]);
        }
        if ($this->canUseTrash()) {
            $this->addSection(_UDDEIM_TRASHCAN, 'menu_trashcan.gif', _UDDEIM_HELP_TRASHCAN, [
                ...$this->explainStatus(_UDDEIM_HELP_TREAD, _UDDEIM_HELP_TUNREAD, false, false),
                ...$this->explainActions(['restore']),
            ]);
        }
        if ($config->allowarchive) {
            $this->addSection(_UDDEIM_ARCHIVE, 'menu_archive.gif', _UDDEIM_HELP_ARCHIVE, [
                ...$this->explainStatus(_UDDEIM_HELP_IREAD, _UDDEIM_HELP_IUNREAD),
                ...$this->explainActions(['delete', 'forward', 'unarchive']),
            ]);
        }
        if ($this->canUseLists()) {
            $this->addSection(_UDDEIM_LISTS, 'menu_book.gif', _UDDEIM_HELP_USERLISTS);
        }
        $this->addSection(_UDDEIM_SETTINGS, 'menu_settings.gif', _UDDEIM_HELP_SETTINGS, $this->explainSettings());
        $this->addSection(_UDDEIM_COMPOSE, 'menu_new.gif', _UDDEIM_HELP_COMPOSE);

        $this->footer = \uddeIMcontentBottomborder($this->userId, $this->itemId, 'help', 'none', $config);

        parent::display($tpl);
    }

    private function addSection(string $title, string $icon, string $text, array $items = []): void
    {
        $this->sections[] = (object) [
            'title' => $title,
            'icon'  => $this->config->showmenuicons ? $icon : '',
            'text'  => $text,
            'items' => $items,
        ];
    }

    private function explainStatus(string $read, string $unread, bool $withFlags = true, bool $withFiles = true): array
    {
        $config = $this->config;
        $items  = [$GLOBALS['uddeicons_readpic'] . ' ' . $read, $GLOBALS['uddeicons_unreadpic'] . ' ' . $unread];

        if ($withFlags && $config->allowflagged) {
            $items[] = $GLOBALS['uddeicons_flagged'] . ' ' . _UDDEIM_HELP_FLAGGED;
            $items[] = $GLOBALS['uddeicons_unflagged'] . ' ' . _UDDEIM_HELP_UNFLAGGED;
        }
        if ($config->showonline) {
            $items[] = $GLOBALS['uddeicons_onlinepic'] . ' ' . _UDDEIM_HELP_ONLINE;
            $items[] = $GLOBALS['uddeicons_offlinepic'] . ' ' . _UDDEIM_HELP_OFFLINE;
        }
        if ($withFiles && $config->enableattachment && $config->showlistattachment) {
            $items[] = $this->explainIcon('attachment.gif', _UDDEIM_ATTACHMENT, _UDDEIM_HELP_ATTACHMENT);
        }

        return $items;
    }

    /** Only when the lists show icons for the actions, words need no explanation. */
    private function explainActions(array $names): array
    {
        $config = $this->config;

        if (!$config->actionicons) {
            return [];
        }

        $actions = [
            'delete'    => $this->explainIcon('trash.gif', _UDDEIM_DELETELINK, _UDDEIM_HELP_DELETE),
            'forward'   => $config->allowforwards
                ? $this->explainIcon('forward.gif', _UDDEIM_FORWARDLINK, _UDDEIM_HELP_FORWARD) : '',
            'archive'   => $config->allowarchive
                ? $this->explainIcon('archive.gif', _UDDEIM_STORE, _UDDEIM_HELP_ARCHIVEMSG) : '',
            'unarchive' => $this->explainIcon('unarchive.gif', _UDDEIM_UNARCHIVE, _UDDEIM_HELP_UNARCHIVEMSG),
            'recall'    => $this->explainIcon('restore.gif', _UDDEIM_RECALL, _UDDEIM_HELP_RECALL),
            'restore'   => $this->explainIcon('recycle.gif', _UDDEIM_RESTORE, _UDDEIM_HELP_RECYCLE),
        ];

        return array_filter(array_map(static fn (string $name): string => $actions[$name], $names));
    }

    private function explainIcon(string $icon, string $label, string $text): string
    {
        return '<img src="' . $this->icon($icon) . '" alt="' . $label . '" title="' . $label . '" /> ' . $text;
    }

    private function explainSettings(): array
    {
        $config = $this->config;
        $parts  = [
            [$this->isOpen($config->allowemailnotify), _UDDEIM_EMN, _UDDEIM_HELP_NOTIFY],
            [$this->isOpen($config->autoresponder), _UDDEIM_AUTORESPONDER, _UDDEIM_HELP_AUTORESPONDER],
            [$this->isOpen($config->autoforward), _UDDEIM_AUTOFORWARD, _UDDEIM_HELP_AUTOFORWARD],
            [$config->blocksystem, _UDDEIM_BLOCKSYSTEM, _UDDEIM_HELP_BLOCKING],
            [$this->isOpen($config->enablerss), _UDDEIM_RSS_FEED, _UDDEIM_HELP_FEED],
            [$this->hasOptions(), _UDDEIM_OPTIONS, _UDDEIM_HELP_MISC],
        ];
        $items  = [];

        foreach ($parts as [$enabled, $title, $text]) {
            if ($enabled) {
                $items[] = '<b>' . $title . '</b><br />' . $text;
            }
        }

        return $items;
    }

    /** The trash can setting: 0 = everybody, 1 = special users and administrators, 2 = administrators. */
    private function canUseTrash(): bool
    {
        return match ((int) $this->config->trashrestriction) {
            0       => true,
            1       => $this->isSpecialUser(),
            2       => $this->isAdministrator(),
            default => false,
        };
    }
}
