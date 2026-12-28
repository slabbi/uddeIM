<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\Modern;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Date\Date;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Menu\AbstractMenu;
use Joomla\CMS\Menu\MenuItem;
use Joomla\CMS\Pathway\Pathway;
use Joomla\CMS\Uri\Uri;
use Kunena\Forum\Libraries\Config\KunenaConfig;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\Forum\KunenaForum;
use Kunena\Forum\Libraries\Layout\KunenaLayout;
use Kunena\Forum\Libraries\Profiler\KunenaProfiler;
use Kunena\Forum\Libraries\Route\KunenaRoute;
use Kunena\Forum\Libraries\User\KunenaUser;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/**
 * The HTML that connects the forum and uddeIM. The active template of Kunena makes the frame, so the mailbox looks like the forum.
 */
final class ForumPage
{
    /** @param array $summary the answer of uddeIMAPI::getInboxSummary() */
    public function __construct(private CMSApplicationInterface $app, private \uddeIMAPI $api, private array $summary)
    {
    }

    /** Whether the forum has a menu item for this user and is not closed. */
    public static function isOpen(CMSApplicationInterface $app): bool
    {
        // Loads the constants of Kunena, which its classes need outside the forum.
        $app->bootComponent('com_kunena');

        return class_exists(KunenaForum::class) && KunenaForum::installed()
            && (!KunenaConfig::getInstance()->boardOffline || KunenaUserHelper::getMyself()->isAdmin())
            && self::findForumItem($app->getMenu()) !== null;
    }

    /**
     * Puts the page of uddeIM in the frame of the forum: its menu, breadcrumb, module positions and footer.
     *
     * @return bool false when the forum is closed, or has no menu item for this user. The page of uddeIM then stays as it is.
     */
    public function wrapMailbox(): bool
    {
        if (!self::isOpen($this->app)) {
            return false;
        }

        // The footer of the forum can show how long the page took.
        KunenaProfiler::instance('Kunena')->start('Total Time');
        KunenaForum::setup();
        foreach (['com_kunena', 'com_kunena.templates', 'com_kunena.models', 'com_kunena.views'] as $file) {
            KunenaFactory::loadLanguage($file);
        }

        // The forum menu, its links and its breadcrumb follow the active menu item, so for a moment that is the forum.
        $menu  = $this->app->getMenu();
        $old   = $menu->getActive();
        $forum = self::findForumItem($menu);
        $menu->setActive($forum->id);
        KunenaRoute::initialize();

        try {
            $page = $this->renderFrame(KunenaUserHelper::getMyself());
        } finally {
            $menu->setActive($old ? $old->id : $menu->getDefault()->id);
        }

        $this->app->getDocument()->setBuffer($page, ['type' => 'component', 'name' => null, 'title' => null]);

        return true;
    }

    /** The menu item of the forum, or null when it is missing or this user may not see it. */
    public static function findForumItem(AbstractMenu $menu): ?MenuItem
    {
        foreach ($menu->getItems('component', 'com_kunena') ?: [] as $item) {
            if ($item->type === 'component' && ($item->query['view'] ?? '') === 'home') {
                return $item;
            }
        }

        return null;
    }

    private function renderFrame(KunenaUser $me): string
    {
        KunenaFactory::getTemplate()->initialize();

        $path = new Pathway();
        $path->addItem(Text::_('PLG_SYSTEM_UDDEIMMODERN_FORUM'), KunenaRoute::_('index.php?option=com_kunena&view=home'));
        $path->addItem(Text::_('PLG_SYSTEM_UDDEIMMODERN_MESSAGES'), $this->summary['inboxUrl']);

        return KunenaLayout::factory('Page')
            ->set('me', $me)
            ->setOptions($this->app->getParams('com_kunena'))
            ->set('content', '<div class="udde-forum">' . $this->app->getDocument()->getBuffer('component') . '</div>')
            ->set('breadcrumb', $path)
            ->render();
    }

    /** The item in the menu of the forum, with the number of unread messages. */
    public function renderMenuItem(bool $isActive): string
    {
        $unread = (int) $this->summary['unread'];
        $active = $isActive ? ' active' : '';

        return '<li class="nav-item udde-forum-menu' . $active . '"><a class="nav-link' . $active . '"' . ($isActive ? ' aria-current="page"' : '')
            . ' href="' . $this->url($this->summary['inboxUrl']) . '">' . Text::_('PLG_SYSTEM_UDDEIMMODERN_INBOX')
            . ' <span class="udde-forum-count" aria-hidden="true">' . $unread . '</span><span class="visually-hidden">'
            . Text::sprintf('PLG_SYSTEM_UDDEIMMODERN_UNREAD', $unread) . '</span></a></li>';
    }

    /** The newest messages in a panel that opens and closes, with a preview that does not mark the message as read. */
    public function renderPanel(): string
    {
        $selected = $this->app->getInput()->getInt('udde_preview', 0);
        $rows     = '';
        foreach ($this->summary['items'] as $item) {
            $rows .= $this->renderPanelRow($item, $selected === (int) $item['id']);
        }

        $links = '';
        $boxes = ['inbox' => 'INBOX', 'outbox' => 'SENT', 'archive' => 'ARCHIVE', 'trashcan' => 'TRASH', 'compose' => 'NEW'];
        if (!$this->api->config->allowarchive) {
            unset($boxes['archive']);
        }
        foreach ($boxes as $box => $label) {
            $links .= '<a href="' . $this->url($this->api->getLinkToBox($box, 2)) . '">' . Text::_('PLG_SYSTEM_UDDEIMMODERN_' . $label) . '</a>';
        }

        $title = Text::_('PLG_SYSTEM_UDDEIMMODERN_MESSAGES');

        return '<section class="udde-forum-panel" aria-label="' . $title . '"><details' . ($selected ? ' open' : '') . '><summary>' . $title
            . ' <span class="udde-forum-panel-count">' . Text::sprintf('PLG_SYSTEM_UDDEIMMODERN_UNREAD', (int) $this->summary['unread'])
            . '</span></summary><div class="udde-forum-panel-grid"><nav aria-label="' . $title . '">' . $links . '</nav><ul>'
            . ($rows ?: '<li>' . Text::_('PLG_SYSTEM_UDDEIMMODERN_EMPTY') . '</li>') . '</ul><aside>' . $this->renderPreview($selected)
            . '</aside></div></details></section>';
    }

    private function renderPanelRow(array $item, bool $isSelected): string
    {
        $date = new Date($item['timestamp']);
        $date->setTimezone($this->app->getIdentity()->getTimezone());
        $time = $date->format('Y-m-d H:i', true);

        $preview = clone Uri::getInstance();
        $preview->setVar('udde_preview', (int) $item['id']);
        $sender = $this->escape($item['sender']);

        return '<li' . ($item['unread'] ? ' class="udde-forum-unread"' : '') . '>' . $this->renderAvatar((int) $item['sender_id'])
            . '<a href="' . $this->url($item['url']) . '">' . $sender . '</a><time datetime="' . gmdate('c', $item['timestamp']) . '">' . $time
            . '</time><a class="udde-forum-preview-link"' . ($isSelected ? ' aria-current="true"' : '') . ' href="'
            . $this->url($preview->toString(['path', 'query'])) . '" aria-label="' . Text::_('PLG_SYSTEM_UDDEIMMODERN_PREVIEW') . ': ' . $sender . ', ' . $time
            . '">' . Text::_('PLG_SYSTEM_UDDEIMMODERN_PREVIEW') . '</a></li>';
    }

    /** Only a message of the list, so one from the inbox of this user. */
    private function renderPreview(int $id): string
    {
        $message = null;
        $userId  = (int) $this->app->getIdentity()->id;
        if ($id && in_array($id, array_column($this->summary['items'], 'id'), true)) {
            $message = $this->api->getMessage($userId, $id);
        }
        if (!$message || (int) $message->toid !== $userId || $message->archived || $message->held) {
            return '<p>' . Text::_('PLG_SYSTEM_UDDEIMMODERN_SELECT') . '</p>';
        }

        // The preview is plain text, so without the BB codes of the message.
        $text = $message->text === null ? Text::_('PLG_SYSTEM_UDDEIMMODERN_PASSWORD') : $this->escape(trim((string) \uddeIMbbcode_strip($message->text)));

        return '<strong>' . $this->escape($message->fromname) . '</strong><p class="udde-forum-text">' . $text . '</p>';
    }

    /** The avatar in the forum. An address on another site is not used, so that site does not see who reads messages. */
    private function renderAvatar(int $userId): string
    {
        $url = $userId > 0 && class_exists(KunenaUser::class) ? (string) KunenaUser::getInstance($userId)->getAvatarURL('thumb', 36) : '';
        $parts = $url === '' || preg_match('~[\x00-\x20]|^//~', $url) ? false : parse_url($url);

        if (!$parts || !in_array(strtolower($parts['scheme'] ?? 'https'), ['http', 'https'], true)
            || strcasecmp($parts['host'] ?? Uri::getInstance()->getHost(), Uri::getInstance()->getHost()) !== 0) {
            return '<span class="udde-forum-avatar" aria-hidden="true">&#9679;</span>';
        }

        return '<img class="udde-forum-avatar" width="36" height="36" alt="" src="' . $this->escape($url) . '">';
    }

    private function escape($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** An address that can already contain &amp;. */
    private function url(string $url): string
    {
        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }
}
