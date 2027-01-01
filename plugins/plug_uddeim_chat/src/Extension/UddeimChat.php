<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Component\Uddeim\Site\Service\MessageOrigin;
use Uddeim\Plugin\System\UddeimChat\Helper\Choice;
use Uddeim\Plugin\System\UddeimChat\Helper\Conversations;
use Uddeim\Plugin\System\UddeimChat\Helper\Online;
use Uddeim\Plugin\System\UddeimChat\Helper\PagePeople;
use Uddeim\Plugin\System\UddeimChat\Helper\Presence;

/**
 * A chat window on every page of the site, with the private messages of uddeIM.
 */
final class UddeimChat extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** Texts for the script, see chat.js. */
    private const TEXTS = [
        'TITLE', 'OPEN', 'OPEN_UNREAD', 'CLOSE', 'BACK', 'NEW', 'ALL', 'EMPTY', 'LOADING', 'WRITE', 'PLACEHOLDER', 'SEND', 'OLDER', 'READ', 'HELD',
        'WAITING', 'SENDING', 'QUOTE', 'LOCKED', 'ATTACHMENTS', 'FULLFORM', 'UNREAD', 'YOU', 'ERROR', 'EXPIRED',
        'FIND', 'FIND_EXACT', 'NOBODY', 'FAILED', 'MORE', 'ABOUT', 'ABOUT_REMOVE', 'ONLINE', 'ONLINE_NOW', 'ONLINE_TOPIC', 'ONLINE_EVENT', 'ONLINE_MORE', 'ONLINE_MORE_EXACT', 'REFRESH', 'REFRESH_AUTO', 'REFRESH_FAILED', 'RETURNED',
        'ACTIONS', 'DELETE', 'DELETE_ASK', 'REPORT', 'REPORT_ASK', 'REPORT_SEND', 'REPORTED', 'CANCEL', 'BLOCK', 'BLOCK_ASK', 'BLOCKED', 'UNBLOCK', 'NOT_DONE',
        'EMOJI', 'EMOJI_LIMIT', 'FILTER', 'FILTER_ALL', 'FILTER_CHAT', 'FILTER_HINT',
    ];

    /** Seconds between two checks for news, with the window open and closed. 0: only when the user asks for it. */
    private const SPEEDS = ['manual' => [0, 0], 'saving' => [15, 180], 'normal' => [5, 60], 'fast' => [3, 30]];

    /** With these choices, the window also checks for news on a tab in the background, if the administrator wants that. */
    private const NOTIFY_SPEEDS = ['normal', 'fast'];

    /** With these choices, the window shows initials and no pictures, to save traffic. */
    private const SPEEDS_WITHOUT_PICTURES = ['saving'];

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterDispatch'   => 'addWindow',
            'onAjaxUddeimChat'  => 'answer',
            'onUserAfterDelete' => 'forgetUser',
            'onUddeimGetOrigin' => 'describeOrigin',
        ];
    }

    public function addWindow(EventInterface $event): void
    {
        $app   = $this->getApplication();
        $input = $app->getInput();

        if (!$app->isClient('site') || !$app->getDocument() instanceof HtmlDocument || $input->getCmd('tmpl') === 'component') {
            return;
        }

        try {
            // The pages of uddeIM show the same messages, so the administrator can leave out the window there.
            if ($input->getCmd('option') === 'com_uddeim') {
                if ('settings' === $input->getCmd('task', $input->getCmd('view', ''))) {
                    $this->addSetting();
                }

                if (!$this->params->get('uddeimpages', 1)) {
                    return;
                }
            }

            $chat = $this->getConversations();

            if (!$chat || !$this->getChoice()->isOn((int) $app->getIdentity()->id)) {
                return;
            }

            $document = $app->getDocument();
            $assets   = $document->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('plg_system_uddeim_chat');
            $assets->useScript('plg_system_uddeim_chat.chat')->useStyle('plg_system_uddeim_chat.chat');
            $this->loadLanguage('plg_system_uddeim_chat', \dirname(__DIR__, 2));

            $online          = $this->hasOnlineList() && $chat->hasOnlineList();
            [$open, $closed] = $this->getSpeed();
            $texts           = [];

            foreach (self::TEXTS as $key) {
                $texts[$key] = Text::_('PLG_SYSTEM_UDDEIM_CHAT_' . $key);
            }

            $document->addScriptOptions('csrf.token', Session::getFormToken());
            $document->addScriptOptions('plg_system_uddeim_chat', [
                'url'       => Route::_('index.php?option=com_ajax&group=system&plugin=uddeimChat&format=json', false),
                'user'      => (int) $app->getIdentity()->id,
                'unread'    => $chat->countUnread(),
                'last'      => $chat->getLastSent(),
                'position'  => $this->params->get('position') === 'start' ? 'start' : 'end',
                'open'      => $open,
                'closed'    => $closed,
                'refresh'   => \in_array($this->params->get('speed'), ['manual', 'saving'], true),
                // On a small screen, the button would cover the buttons of the mailbox.
                'mailbox'   => $input->getCmd('option') === 'com_uddeim',
                // The number of unread messages in the title of the tab.
                'notify'    => $this->params->get('notify', 0) && \in_array($this->getSpeedName(), self::NOTIFY_SPEEDS, true),
                'emoji'     => $this->params->get('emoji', 1) ? Uri::root(true) . '/components/com_uddeim/js/emoji-catalog.json' : '',
                'reasons'   => $chat->getReportReasons(),
                // The button to choose between all messages and those from the window.
                'filter'    => $this->canChooseMessages(),
                'chatonly'  => $this->isChatOnly(),
                'online'    => $online,
                'page'      => $online ? $this->getPagePeople()->getKey() : '',
                'idle'      => max(1, (int) $app->get('lifetime', 15)) * 60,
                'maxlength' => $chat->getMaxLength(),
                'suggest'   => $chat->hasSuggestions(),
                'inbox'     => $chat->getLink('inbox'),
                'compose'   => $chat->getLink('compose'),
                // The links of Community Builder to the form for a new message open the window.
                'formlinks' => $input->getCmd('option') === 'com_comprofiler' && !$chat->needsForm(),
                'text'      => $texts,
            ]);
        } catch (\Throwable $e) {
            $this->log($e);
        }
    }

    /** The choice of the user, below the settings of uddeIM. The form comes back to the same page. */
    private function addSetting(): void
    {
        if (!$this->getConversations()) {
            return;
        }

        $app    = $this->getApplication();
        $post   = $app->getInput()->post;
        $userId = (int) $app->getIdentity()->id;
        $this->loadLanguage('plg_system_uddeim_chat', \dirname(__DIR__, 2));

        if ($post->getBool('uddeim_chat_save', false) && Session::checkToken()) {
            $this->getChoice()->set($userId, $post->getBool('uddeim_chat_on', false));
            $app->enqueueMessage(Text::_('COM_UDDEIM_SETTINGS_SAVED'));
            $app->redirect(Uri::getInstance()->toString());
        }

        $isOn = $this->getChoice()->isOn($userId);
        ob_start();
        include PluginHelper::getLayoutPath('system', 'uddeim_chat', 'setting');
        $document = $app->getDocument();
        $document->setBuffer($document->getBuffer('component') . ob_get_clean(), ['type' => 'component']);
    }

    /** Texts of the mark that uddeIM shows in the mailbox at messages from the window. */
    public function describeOrigin(EventInterface $event): void
    {
        if ($event->getArgument('origin') === Conversations::ORIGIN) {
            $this->loadLanguage('plg_system_uddeim_chat', \dirname(__DIR__, 2));
            $event->setArgument('label', Text::_('PLG_SYSTEM_UDDEIM_CHAT_MARK'));
            $event->setArgument('short', Text::_('PLG_SYSTEM_UDDEIM_CHAT_MARK_SHORT'));
        }
    }

    public function forgetUser(EventInterface $event): void
    {
        $this->getChoice()->forget((int) ($event->getArgument('user', $event->getArgument('subject', []))['id'] ?? 0));
    }

    /** Older versions of uddeIM do not know where a message was written. */
    private function canChooseMessages(): bool
    {
        return $this->params->get('messageschoice', 0) && class_exists(MessageOrigin::class);
    }

    /** Only messages from the window? If users may choose, the setting of the plugin counts until they do. */
    private function isChatOnly(): bool
    {
        if (!class_exists(MessageOrigin::class)) {
            return false;
        }

        $own = $this->canChooseMessages() ? $this->getChoice()->getMessages((int) $this->getApplication()->getIdentity()->id) : null;

        return ($own ?? $this->params->get('messages')) === 'chat';
    }

    private function hasOnlineList(): bool
    {
        return (bool) $this->params->get('onlinelist', 1);
    }

    private function getSpeed(): array
    {
        return self::SPEEDS[$this->getSpeedName()];
    }

    private function getSpeedName(): string
    {
        $speed = (string) $this->params->get('speed');

        return isset(self::SPEEDS[$speed]) ? $speed : 'normal';
    }

    private function getPagePeople(): PagePeople
    {
        return new PagePeople($this->getApplication(), $this->getDatabase());
    }

    private function getChoice(): Choice
    {
        return new Choice($this->getDatabase());
    }

    /**
     * The requests of the script, by way of com_ajax. All of them need the form token, because reading a conversation
     * marks its messages as read. The answer has "end" when the window cannot be used any more.
     */
    public function answer(AjaxEvent $event): void
    {
        $post = $this->getApplication()->getInput()->post;
        $this->loadLanguage('plg_system_uddeim_chat', \dirname(__DIR__, 2));

        try {
            $chat = $this->getApplication()->isClient('site') && Session::checkToken() ? $this->getConversations() : null;

            if (!$chat) {
                $event->updateEventResult(['end' => true]);

                return;
            }

            if ($post->getCmd('action') === 'messages' && $this->canChooseMessages()) {
                $this->getChoice()->setMessages((int) $this->getApplication()->getIdentity()->id, $post->getBool('chatonly', false));
                $chat = $this->getConversations();
            }

            $partner = $post->getInt('partner', 0);
            $result  = match ($post->getCmd('action')) {
                'list', 'messages' => $chat->getList($post->getInt('limit', 0)) + ['chatonly' => $this->isChatOnly()],
                'show'   => $chat->show($partner, max(0, $post->getInt('start', 0)), $post->getBool('read', false), $post->getBool('active', false)),
                'leave'  => $chat->leave($partner),
                'send'   => $chat->send(
                    $partner,
                    \uddeIMinputMessage($post, 'message'),
                    $post->getString('about', ''),
                    $post->getBool('again', false) ? $post->getInt('after', 0) : null,
                    $post->getBool('old', false),
                    // Exactly as sent, uddeIM compares it with the page.
                    \is_string($quote = $post->get('quote', '', 'raw')) ? $quote : ''
                ),
                'delete'  => $chat->delete($post->getInt('id', 0)),
                'report'  => $chat->report($post->getInt('id', 0), $post->getString('reason', '')),
                'block'   => $chat->block($partner, true),
                'unblock' => $chat->block($partner, false),
                'find'   => ['people' => $chat->find($post->getString('term', ''))],
                'online' => $this->hasOnlineList() ? $chat->getOnline($post->getCmd('page', '')) : ['people' => []],
                default  => [],
            };

            // Most checks bring no news. Then the answer is only a few bytes.
            if ($post->exists('known')) {
                $mark   = md5(json_encode($result));
                $result = $mark === $post->getCmd('known') ? ['same' => true] : $result + ['mark' => $mark];
            }

            $event->updateEventResult($result + ['unread' => $chat->countUnread()]);
        } catch (\Throwable $e) {
            $this->log($e);
            $event->updateEventResult(['error' => Text::_('PLG_SYSTEM_UDDEIM_CHAT_ERROR')]);
        }
    }

    /** Null if this user cannot use the window, or if uddeIM is missing or does not let other extensions read messages. */
    private function getConversations(): ?Conversations
    {
        $user = $this->getApplication()->getIdentity();

        if (!$user || $user->guest || !ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        if (
            !$api || $api->version() < 7 || !$api->canReadMessages($user->id)
            || \uddeIMcheckMailboxAccess((int) $user->id, $api->getConfiguration()) !== null
        ) {
            return null;
        }

        $lifetime = max(1, (int) $this->getApplication()->get('lifetime', 15));
        $online   = new Online($api->getConfiguration(), $this->getDatabase(), (int) $user->id, $lifetime, $this->getPagePeople());

        [$open, $closed] = $this->getSpeed();
        // Without news, the window asks three times less often, see getInterval() in chat.js.
        $presence = new Presence($api, $this->getDatabase(), $open ? min(3 * $open, $closed) + 5 : 0);

        $pictures = !\in_array($this->getSpeedName(), self::SPEEDS_WITHOUT_PICTURES, true);

        return new Conversations($api, $this->getDatabase(), (int) $user->id, $online, $presence, $this->isChatOnly() ? Conversations::ORIGIN : '', $pictures);
    }

    /** After a fault the page goes on without the window, the reason is in the log of Joomla. */
    private function log(\Throwable $e): void
    {
        if (class_exists(Fault::class)) {
            Fault::log($e, 'plg_system_uddeim_chat');
        }
    }
}
