<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Settings;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\MessageExport;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The settings of the user. A part is null when the user cannot use it, its template is not shown then. */
class HtmlView extends MailboxHtmlView
{
    /** @var object|null blocked users: users (id, name: HTML, displayName: escaped text, url: address to unblock) and alert (blocked users are told so) */
    public $blocked;

    /** @var object|null e-mail notifications: mode (0 never, 1 always, 2 when offline) and notOnReply */
    public $notification;

    /** @var object|null automatic answer: active and text */
    public $responder;

    /** @var object|null forwarding: active and users (HTML of the list to choose the user) */
    public $forward;

    /** @var object|null notices of the forum in the inbox: active, kinds (kind => label and active, empty without a choice) and email (null when Kunena does not ask) */
    public $forumNotices;

    /** @var object|null other options: popup, showPopup, public, showPublic, overview and showOverview. A hidden option keeps its value. */
    public $options;

    /** @var object|null download of the messages: boxes and formats (value => label), and years (empty without a choice) */
    public $download;

    /** @var string address of the RSS feed, empty when it is not available */
    public $feedUrl = '';

    /** @var string part to show, for a style that shows one part at a time: name of a value above (feed for feedUrl), can be empty */
    public $part = '';

    public function display($tpl = null)
    {
        $config     = $this->config;
        $this->menu = $this->renderMenu('settings');
        $this->part = Factory::getApplication()->getInput()->getCmd('part', '');

        if ($config->blocksystem) {
            $this->blocked = $this->prepareBlocked();
        }
        if ($this->isOpen($config->allowemailnotify)) {
            $status = (int) \uddeIMgetEMNstatus($this->userId);
            $this->notification = (object) [
                'mode'       => $status >= 10 ? $status / 10 : $status,
                'notOnReply' => $status >= 10,
            ];
        }
        if ($this->isOpen($config->autoresponder)) {
            $this->responder = $this->prepareResponder();
        }
        if ($this->isOpen($config->autoforward)) {
            $active = \uddeIMgetEMNautoforward($this->userId);
            $this->forward = (object) [
                'active' => $active == 1,
                'users'  => $this->capture(
                    'uddeIMdoShowAllUsers', $this->userId, $config->usergid, $config, 2, $active,
                    \uddeIMgetEMNautoforwardid($this->userId)
                ),
            ];
        }
        if (\uddeIMhasForumNotices()) {
            $kinds = \uddeIMgetForumNoticeKinds();
            $off   = \uddeIMgetEMNforumnoticesoff($this->userId);

            foreach ($kinds as $kind => $label) {
                $kinds[$kind] = (object) ['label' => $label, 'active' => !in_array($kind, $off, true)];
            }
            $this->forumNotices = (object) [
                'active' => \uddeIMgetEMNforumnotices($this->userId),
                'kinds'  => count($kinds) > 1 ? $kinds : [],
                'email'  => \uddeIMwantsForumEmail($this->userId),
            ];
        }
        if ($this->hasOptions()) {
            $this->options = (object) [
                'popup'      => (int) \uddeIMgetEMNpopup($this->userId),
                'showPopup'  => (bool) $config->allowpopup,
                'public'     => (int) \uddeIMgetEMNpublic($this->userId),
                'showPublic' => $this->canReceivePublic(),
                'overview'     => \uddeIMgetEMNshowoverview($this->userId),
                'showOverview' => (bool) $config->showoverview,
            ];
        }
        if ($config->enabledownload) {
            $boxes = MessageExport::BOXES;

            if (!$config->allowarchive) {
                unset($boxes['archive']);
            }
            $years = (new MessageExport($this->userId, $config))->getYears();
            $this->download = (object) [
                'years'   => \count($years) > 1 ? $years : [],
                'boxes'   => array_map([Text::class, '_'], $boxes),
                'formats' => array_map([Text::class, '_'], MessageExport::FORMATS),
            ];
        }
        if ($this->isOpen($config->enablerss)) {
            $user = Factory::getApplication()->getIdentity();
            $this->feedUrl = \uddeIMgetPath('live_site')
                . '/index.php?option=com_uddeim&amp;task=rss&amp;no_html=1&amp;format=raw&amp;user=' . rawurlencode($user->username)
                . '&amp;pass=' . \uddeIMrssToken($user->password);
        }

        $this->footer = $this->renderFooter('none', 'settings');

        parent::display($tpl);
    }

    private function prepareBlocked(): object
    {
        $users = [];

        foreach (\uddeIMselectBlockerBlockedList($this->userId, $this->config) as $row) {
            $name    = $this->escapeText($row->displayname);
            $users[] = (object) [
                'id'   => (int) $row->blocked,
                'displayName' => $name === '' ? _UDDEADM_NONEORUNKNOWN : $name,
                'name' => $name === ''
                    ? _UDDEADM_NONEORUNKNOWN : \uddeIMgetLinkOnly($row->blocked, '<b>' . $name . '</b>', $this->config),
                'url'  => $this->link('unblockuser', '&recip=' . $row->blocked),
            ];
        }

        return (object) ['users' => $users, 'alert' => (bool) $this->config->blockalert];
    }

    private function prepareResponder(): object
    {
        $config = $this->config;
        $text   = \uddeIMgetEMNautorespondertext($this->userId) ?: _UDDEIM_AUTORESPONDER_DEFAULT;

        if ($config->maxlength > 0) {
            $text = \uddeIM_utf8_substr($config->languagecharset, $text, 0, $config->maxlength);
        }

        return (object) [
            'active' => \uddeIMgetEMNautoresponder($this->userId) == 1,
            'text'   => htmlspecialchars($text, ENT_QUOTES, $config->charset),
        ];
    }
}
