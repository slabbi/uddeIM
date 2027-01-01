<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;
use Uddeim\Component\Uddeim\Site\Service\MessageOrigin;
use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;

/**
 * Shared base for the pages of the mailbox. The templates in tmpl/<page> can be
 * overridden in the Joomla template, in html/com_uddeim/<page>.
 */
abstract class MailboxHtmlView extends BaseHtmlView
{
    use NavigationTrait;

    /** @var object uddeIM configuration */
    public $config;

    /** @var int */
    public $userId = 0;

    /** @var int Itemid for the links on the page */
    public $itemId = 0;

    /** @var string HTML of the title and the uddeIM menu */
    public $menu = '';

    /** @var string HTML of the links and the number of messages at the bottom of the page */
    public $footer = '';

    /** @var \Closure|null makes the view of a list, see getList() */
    public $listFactory;

    /** @var \Closure|null makes the part of an address that opens a list at the page that the user saw last */
    public $listQuery;

    /**
     * Shows the page. A uddeIM style can have its own templates, in templates/<style>/html/<page>. An override in the
     * Joomla template comes before these, the templates in tmpl/<page> are used for all other pages.
     */
    public function display($tpl = null)
    {
        $folder = \uddeIMstyleHtmlPath($this->config);

        if ($folder !== '') {
            array_splice($this->_path['template'], -1, 0, [$folder . '/' . strtolower($this->getName()) . '/']);
        }

        parent::display($tpl);
    }

    /**
     * The page of a list that the user saw last, for a style that shows the list beside a message. Nothing is read before
     * this is called.
     *
     * @param string $page inbox, outbox, archive or postbox
     */
    public function getList(string $page): ?MessageListHtmlView
    {
        $view = $this->listFactory ? ($this->listFactory)($page) : null;
        $view?->prepareContent();

        return $view;
    }

    /** Address of a page or action of uddeIM, ready for use in an attribute. */
    protected function link(string $task, string $query = ''): string
    {
        return \uddeIMsefRelToAbs('index.php?option=com_uddeim&task=' . $task . '&Itemid=' . $this->itemId . $query);
    }

    /** Address of a list, at the page that the user saw last. With its filter and sorting. */
    protected function linkList(string $page): string
    {
        return $this->link($page, $this->listQuery ? ($this->listQuery)($page) : '');
    }

    /** Address of an icon, from the Joomla template or the uddeIM style. */
    protected function icon(string $file): string
    {
        return \uddeIMimageUrl($file, $this->config);
    }

    /** The output of a function that prints its HTML. */
    protected function capture(callable $function, ...$arguments): string
    {
        ob_start();

        try {
            $function(...$arguments);
        } finally {
            $output = ob_get_clean();
        }

        return $output;
    }

    /** Text that the user has too many messages to write one, empty when that is not so. */
    protected function describeFullMailbox(): string
    {
        $config = $this->config;
        $limit  = $config->inboxlimit ? MailboxLimit::get((int) $this->userId, $config, $config->usergid) : null;

        if ($limit === null) {
            return '';
        }

        $stored = \uddeIMgetLimitCount($this->userId, $config);

        return $stored <= $limit ? '' : _UDDEIM_INBOX_LIMIT_1 . ' ' . $stored . ' '
            . ($stored == 1 ? _UDDEIM_INBOX_LIMIT_2_SINGULAR : _UDDEIM_INBOX_LIMIT_2) . ' '
            . ($config->allowarchive ? _UDDEIM_ARC_UNIVERSE_BOTH : _UDDEIM_ARC_UNIVERSE_INBOX);
    }

    protected function isAdministrator(): bool
    {
        return \uddeIMisAdmin($this->config->usergid) || \uddeIMisAdmin2($this->config->usergid, $this->config);
    }

    /** Editors, publishers, administrators and the groups in the setting for special users. */
    protected function isSpecialUser(): bool
    {
        return \uddeIMisSpecial($this->config->usergid) || \uddeIMisSpecial2($this->config->usergid, $this->config);
    }

    /** The user can use a setting for all users (1), administrators (2) or special users (3). */
    protected function isOpen($setting): bool
    {
        return match ((int) $setting) {
            1       => true,
            2       => $this->isAdministrator(),
            3       => $this->isSpecialUser(),
            default => false,
        };
    }

    /** The setting for contact lists: 1 = all users, 2 = special users, 3 = administrators. */
    protected function canUseLists(): bool
    {
        return match ((int) $this->config->enablelists) {
            1       => true,
            2       => $this->isSpecialUser(),
            3       => $this->isAdministrator(),
            default => false,
        };
    }

    /** The trash can setting: 0 = everybody, 1 = special users and administrators, 2 = administrators. */
    protected function canUseTrash(): bool
    {
        return match ((int) $this->config->trashrestriction) {
            0       => true,
            1       => $this->isSpecialUser(),
            2       => $this->isAdministrator(),
            default => false,
        };
    }

    /** Guests can write to this user, when the user allows it in the options. */
    protected function canReceivePublic(): bool
    {
        return $this->config->pubfrontend && !\uddeIMisRecipientBlockedPublic($this->userId, $this->config);
    }

    /** The user has options for pop-ups, the page "My overview" or messages from guests. */
    protected function hasOptions(): bool
    {
        return $this->config->allowpopup || $this->config->showoverview || $this->canReceivePublic();
    }

    protected function escapeText($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * The name of a user, a guest or the system, escaped for output. The name of the system is stored with HTML entities,
     * so entities are not escaped again.
     */
    protected function escapeName($name): string
    {
        return htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /** An encrypted message asks for its password before it is shown. */
    protected function isEncrypted(object $row): bool
    {
        return in_array($row->cryptmode, [2, 4]);
    }

    /** The text of a message, escaped for output, with smileys and BB code when these are switched on. */
    protected function formatText(string $text, object $row): string
    {
        $config = $this->config;
        $text   = nl2br(htmlspecialchars(stripslashes($text), ENT_QUOTES, $config->charset));
        $text   = str_replace('&amp;#', '&#', $text);

        if ($row->systemflag || $config->allowbb) {
            // Only administrators and extensions can write a system or general message. It can always have links.
            $text = \uddeIMbbcode_replace($text, $config, (int) $row->systemflag === 1);
        }
        if ($config->allowsmile) {
            $text = \uddeIMsmile_replace($text, $config);
        }

        return (string) $text;
    }

    /** An icon for a message that the user wrote in another extension, such as a chat window. Empty for other messages. */
    protected function describeOrigin(object $row): string
    {
        $label = MessageOrigin::getLabel((string) ($row->origin ?? ''));

        if ($label === '') {
            return '';
        }

        $label = $this->escapeText($label);
        $short = $this->escapeText(MessageOrigin::getShortLabel((string) $row->origin));

        // A style can show the short text next to the icon, with attr() in its CSS.
        return '<span class="uddeim-origin" role="img" title="' . $label . '" aria-label="' . $label . '"'
            . ($short !== '' ? ' data-short="' . $short . '"' : '') . '>'
            . '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"'
            . ' style="width:1em;height:1em;vertical-align:-.125em" aria-hidden="true"><path d="M12 4a8 8 0 0 1 0 16H4l1.8-3A8 8 0 0 1 12 4z"/></svg></span> ';
    }

    /** A system message shows its own sender, that can be the user. */
    protected function isFromUser(object $row): bool
    {
        return !$row->systemflag || $row->systemmessage == $row->fromname;
    }

    /** "Message from", or "Message" for a copy, because its sender is "to" with the name of the recipient. */
    protected function labelSender(object $row): string
    {
        if ($row->toid != $row->fromid) {
            return _UDDEIM_MESSAGEFROM;
        }

        $isCopy = strncasecmp((string) $row->systemmessage, _UDDEIM_TO_SMALL . ' ', strlen(_UDDEIM_TO_SMALL) + 1) === 0;

        return ($isCopy ? _UDDEIM_MESSAGE : _UDDEIM_MESSAGEFROM) . ' ';
    }

    /** E-mail address of a public user. */
    protected function linkEmail(object $row, string $query = ''): string
    {
        $address = $this->escapeName($row->publicemail);

        return $address !== '' ? ' &lt;<a href="mailto:' . $address . $query . '">' . $address . '</a>&gt;' : '';
    }

    protected function describeOnline($userId): string
    {
        return '&nbsp;' . $GLOBALS[OnlineStatus::isOnline((int) $userId, $this->config) ? 'uddeicons_onlinepic' : 'uddeicons_offlinepic'];
    }
}
