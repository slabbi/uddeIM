<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\Modern\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\Modern\ForumPage;
use Uddeim\Plugin\System\Modern\MessageButton;

/**
 * Makes uddeIM a part of the Kunena forum: an Inbox item in the forum menu, and the pages of uddeIM in the frame of the forum.
 */
final class Modern extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /** The item for the menu of the forum. */
    private string $menuItem = '';

    /** Whether this page of uddeIM gets the frame of the forum. */
    private bool $inForum = false;

    /** The panel above a page of the forum (display mode "panel"). */
    private string $panel = '';

    public static function getSubscribedEvents(): array
    {
        return [
            'onUddeimGetStyle'      => 'chooseStyle',
            'onUddeimIsInForum'     => 'answerIsInForum',
            'onAfterDispatch'       => 'preparePage',
            'onAfterRender'         => 'insertHtml',
            'onKunenaGetButtons'    => 'addMessageButton',
            'onUddeimGetReference'  => 'describePost',
            // Joomla itself never stores or shows a cached page for a logged-in user.
            'onPageCacheIsExcluded' => 'keepOutOfPageCache',
        ];
    }

    /**
     * In the forum, uddeIM always uses its template "modern", which takes over the look of the forum.
     * The template in the settings stays in use for the pages of uddeIM outside the forum.
     */
    public function chooseStyle(EventInterface $event): void
    {
        $app = $this->getApplication();

        try {
            $this->inForum = $app->isClient('site') && $this->canShowInbox($app) && $this->hasInboxInForum($app);
            if ($this->inForum) {
                $event->setArgument('style', 'modern');
            }
        } catch (\Throwable $error) {
            $this->inForum = false;
            $this->log($error);
        }
    }

    /** uddeIM asks whether its pages are in the forum for this user, also on other pages and for the refresh of a module. */
    public function answerIsInForum(EventInterface $event): void
    {
        $app = $this->getApplication();

        try {
            if ($app->isClient('site') && ComponentHelper::isEnabled('com_kunena') && $this->hasInboxInForum($app)) {
                $event->setArgument('inForum', true);
            }
        } catch (\Throwable $error) {
            $this->log($error);
        }
    }

    public function preparePage(): void
    {
        $app = $this->getApplication();

        try {
            if ($app->isClient('administrator')) {
                $this->warnAdministrator($app);
            } elseif ($app->isClient('site')) {
                $this->prepareSitePage($app);
            }
        } catch (\Throwable $error) {
            // The page must keep working without this plugin. The reason is in the log of uddeIM.
            $this->menuItem = $this->panel = '';
            $this->log($error);
        }
    }

    /** A button below each post, to write a private message to its author. */
    public function addMessageButton(EventInterface $event): void
    {
        // Kunena 6.4 has no names for these values.
        $context = $event->getArgument('context', $event->getArgument(0));
        $buttons = $event->getArgument('buttons', $event->getArgument(1));
        $message = $event->getArgument('object', $event->getArgument(2))->message ?? null;
        if ($context !== 'message.action' || !$message || !$buttons || !$this->params->get('post_button', 1)) {
            return;
        }

        try {
            $api = $this->getApi();
            if ($api) {
                // The template of Kunena shows a fixed list of buttons, so this one comes with the button "thank you".
                $buttons->set('thankyou', $buttons->get('thankyou') . MessageButton::render($api, $message));
            }
        } catch (\Throwable $error) {
            $this->log($error);
        }
    }

    /** The forum post that a private message is about. */
    public function describePost(EventInterface $event): void
    {
        try {
            $post = $this->params->get('post_button', 1) && ComponentHelper::isEnabled('com_kunena')
                ? MessageButton::describePost((string) $event->getArgument('reference')) : null;
            if ($post) {
                $event->setArgument('title', $post[0]);
                $event->setArgument('link', $post[1]);
                // An older version of uddeIM does not ask for a quote.
                if ((string) $event->getArgument('quote', '') !== '') {
                    $event->setArgument('text', MessageButton::renderPost((string) $event->getArgument('reference')));
                }
            }
        } catch (\Throwable $error) {
            $this->log($error);
        }
    }

    /** A page with the inbox of a user is never stored for others. */
    public function keepOutOfPageCache(IsExcludedEvent $event): void
    {
        if ($this->menuItem !== '' || $this->inForum) {
            $event->addResult(true);
        }
    }

    public function insertHtml(): void
    {
        if ($this->menuItem === '') {
            return;
        }

        $app  = $this->getApplication();
        $body = $app->getBody();
        $menu = '~<div\b[^>]*\bid=["\']offcanvasKunena["\'][^>]*>.*?<ul\b[^>]*class=["\'][^"\']*navbar-nav[^"\']*["\'][^>]*>~is';
        $new  = preg_replace_callback($menu, fn (array $match) => $match[0] . $this->menuItem, $body, 1);

        if ($this->panel !== '' && is_string($new)) {
            $new = preg_replace_callback('~<div\b[^>]*\bid=["\']kunena["\'][^>]*>~i', fn (array $match) => $match[0] . $this->panel, $new, 1);
        }
        if (is_string($new)) {
            $app->setBody($new);
        }
    }

    private function prepareSitePage(CMSApplicationInterface $app): void
    {
        $option = $app->getInput()->getCmd('option');
        if (!($option === 'com_kunena' || ($option === 'com_uddeim' && $this->inForum)) || !$this->canShowInbox($app)) {
            return;
        }

        $api = $this->getApi();
        if (!$api || !($summary = $api->getInboxSummary(10))) {
            return;
        }

        $page = new ForumPage($app, $api, $summary);
        if ($option === 'com_uddeim') {
            if (!$page->wrapMailbox()) {
                return;
            }
        } elseif ($this->params->get('display_mode', 'menu') === 'panel') {
            $this->panel = $page->renderPanel();
        }

        $this->menuItem = $page->renderMenuItem($option === 'com_uddeim');
        $assets = $app->getDocument()->getWebAssetManager();
        $assets->registerAndUseStyle('plg_system_uddeimmodern.forum', 'plg_system_uddeimmodern/forum.css', ['version' => 'auto']);
        if ($option === 'com_uddeim') {
            if ($this->params->get('look', 'kunena') === 'kunena') {
                $assets->registerAndUseStyle('plg_system_uddeimmodern.kunena', 'plg_system_uddeimmodern/kunena.css', ['version' => 'auto'], [], ['plg_system_uddeimmodern.forum']);
            }
            // The icons on the buttons. Cassiopeia loads this file itself, many other templates do not.
            $icons = 'system/joomla-fontawesome.min.css';
            $known = $assets->assetExists('style', 'fontawesome') ? $assets->getAsset('style', 'fontawesome')->getUri(false) : '';
            if ($known === $icons) {
                $assets->useStyle('fontawesome');
            } else {
                $assets->registerAndUseStyle('plg_system_uddeimmodern.icons', $icons);
            }
        }
        // The page shows messages of one user.
        $app->setHeader('Cache-Control', 'private, no-store, max-age=0', true);
    }

    /** The user has an inbox, and its pages get the frame of the forum. */
    private function hasInboxInForum(CMSApplicationInterface $app): bool
    {
        return $this->params->get('forum_pages', 1) && ($api = $this->getApi()) && $api->getInboxSummary(1) && ForumPage::isOpen($app);
    }

    /** A normal page for a logged-in user, on a site with a forum. */
    private function canShowInbox(CMSApplicationInterface $app): bool
    {
        $user = $app->getIdentity();

        return $user && !$user->guest && !$user->block
            && $app->getDocument()->getType() === 'html' && in_array($app->getInput()->getCmd('tmpl', 'index'), ['', 'index'], true)
            && ComponentHelper::isEnabled('com_kunena');
    }

    /** Without these settings the plugin shows little or nothing. The administrator sees which one is missing, and where it is. */
    private function warnAdministrator(CMSApplicationInterface $app): void
    {
        $user = $app->getIdentity();
        if (!$user || !$user->authorise('core.admin', 'com_uddeim') || $app->getDocument()->getType() !== 'html'
            || !in_array($app->getInput()->getCmd('option', 'com_cpanel'), ['com_cpanel', 'com_kunena', 'com_plugins', 'com_uddeim'], true)
            || $app->getInput()->getCmd('tmpl') === 'component') {
            return;
        }

        $missing = [];
        if (!ComponentHelper::isEnabled('com_kunena')) {
            $missing[] = Text::_('PLG_SYSTEM_UDDEIMMODERN_NEEDS_KUNENA');
        } elseif ($this->params->get('forum_pages', 1) && !ForumPage::findForumItem($app->getMenu('site'))) {
            $missing[] = Text::_('PLG_SYSTEM_UDDEIMMODERN_NEEDS_MENU');
        }
        if (!$api = $this->getApi()) {
            $missing[] = Text::_('PLG_SYSTEM_UDDEIMMODERN_NEEDS_UDDEIM');
        } elseif (!$api->getConfiguration()->apiread) {
            $missing[] = Text::_('PLG_SYSTEM_UDDEIMMODERN_NEEDS_READING');
        }

        if ($missing) {
            $link = $api ? ' ' . HTMLHelper::_('link', Route::_('index.php?option=com_uddeim&view=settings'), Text::_('PLG_SYSTEM_UDDEIMMODERN_OPEN_SETTINGS')) : '';
            $app->enqueueMessage(Text::_('PLG_SYSTEM_UDDEIMMODERN_INCOMPLETE') . '<ul><li>' . implode('</li><li>', $missing) . '</li></ul>' . $link, 'warning');
        }

        if ($api && ComponentHelper::isEnabled('com_kunena')) {
            $this->warnAboutSecondMailbox($app);
        }
    }

    /** Kunena 8 has a mailbox of its own, in the plugin "Kunena - Inbox". It is separate from uddeIM, so members would have two. */
    private function warnAboutSecondMailbox(CMSApplicationInterface $app): void
    {
        $inbox = PluginHelper::getPlugin('kunena', 'inbox');
        if (!$inbox || !(new Registry($inbox->params))->get('private', 1)) {
            return;
        }

        $url = Route::_('index.php?option=com_plugins&task=plugin.edit&extension_id=' . (int) $inbox->id);
        $app->enqueueMessage(
            Text::_('PLG_SYSTEM_UDDEIMMODERN_TWO_MAILBOXES') . ' '
                . HTMLHelper::_('link', $url, Text::_('PLG_SYSTEM_UDDEIMMODERN_OPEN_INBOX_PLUGIN')),
            'warning'
        );
    }

    /** The API of uddeIM, or null when uddeIM is disabled or too old. */
    private function getApi(): ?\uddeIMAPI
    {
        $file = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';
        if (!ComponentHelper::isEnabled('com_uddeim') || !is_readable($file)) {
            return null;
        }
        require_once $file;

        // One for all posts of a page.
        static $api = null;

        return method_exists(\uddeIMAPI::class, 'canShowMessageLink') ? $api ??= new \uddeIMAPI() : null;
    }

    private function log(\Throwable $error): void
    {
        if (class_exists(Fault::class)) {
            Fault::log($error, 'plg_system_uddeimmodern');
        }
    }
}
