<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Content\UddeimContentlink\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Content\AfterDisplayEvent;
use Joomla\CMS\Event\Content\AfterTitleEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Event\Model\AfterChangeStateEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\Content\UddeimContentlink\Helper\ArticleNotice;

/**
 * Replaces codes in the content by a link to write a message to a user:
 * {pmslink:id=123}, {pmslink:username=jane} and {pmslink:realname=Jane Doe},
 * with an optional text for the link: {pmslink:id=123,Write to Jane}
 * A button in the editor inserts these codes.
 * The plugin can also show a button at each article to write to its author, a button at each contact of
 * Joomla to write to the linked user, and buttons at each event of JEM to write to its creator or contact persons.
 * It can also tell authors in uddeIM that their article is published.
 */
final class UddeimContentlink extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const CODE = '/\{pmslink:(?:(id)=(\d+)|(username|realname)=([^{}<>,]+))(?:,([^{}<>]+))?\}/';

    private ?\uddeIMAPI $api = null;

    /** The event on this page, because JEM only gives its ID to onEventEnd. */
    private ?object $jemEvent = null;

    /** @var array<int, bool> whether an article was published before it is saved, by ID */
    private array $published = [];

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'         => 'replaceCodes',
            'onContentAfterTitle'      => 'afterTitle',
            'onContentAfterDisplay'    => 'afterDisplay',
            'onEventEnd'               => 'addEventButtons',
            'onContentBeforeSave'      => 'rememberState',
            'onContentAfterSave'       => 'afterSave',
            'onContentChangeState'     => 'afterChangeState',
            'onEditorButtonsSetup'     => 'addEditorButton',
            'onAjaxUddeim_contentlink' => 'searchUsers',
        ];
    }

    public function replaceCodes(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!\is_object($item) || !\is_string($item->text ?? null) || !str_contains($item->text, '{pmslink:')) {
            return;
        }

        try {
            $item->text = $this->replaceText($item->text);
        } catch (\Throwable $e) {
            // The visitor can still read the article, with the text of the links.
            $item->text = preg_replace(self::CODE, '$5', $item->text) ?? $item->text;

            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_content_uddeim_contentlink');
            }
        }
    }

    private function replaceText(string $text): string
    {
        $api    = $this->getApi();
        $userId = (int) $this->getApplication()->getIdentity()?->id;        // no user on the command line

        // Guests only see the links if they can write messages.
        if ($api && !$userId && !$api->getConfiguration()->pubfrontend) {
            return preg_replace(self::CODE, '', $text) ?? $text;
        }

        return preg_replace_callback(
            self::CODE,
            fn (array $code): string => $this->createLink(
                $code[1] ?: $code[3],
                $code[1] ? $code[2] : trim(html_entity_decode($code[4], ENT_QUOTES, 'UTF-8')),
                trim($code[5] ?? '')
            ),
            $text
        ) ?? $text;
    }

    public function afterTitle(AfterTitleEvent $event): void
    {
        if ($event->getContext() === 'com_jem.event') {
            $this->jemEvent = $event->getItem();
        }

        $this->addAuthorButton($event);
        $this->addContactButton($event);
    }

    public function afterDisplay(AfterDisplayEvent $event): void
    {
        $this->addAuthorButton($event);
        $this->addContactButton($event);
    }

    /** The button to write to the author, only on the page of the article itself. */
    private function addAuthorButton(AfterTitleEvent|AfterDisplayEvent $event): void
    {
        $position = $event instanceof AfterTitleEvent ? 'title' : 'article';

        if ($event->getContext() !== 'com_content.article' || $this->params->get('authorbutton', '') !== $position) {
            return;
        }

        try {
            $event->addResult($this->createAuthorButton($event->getItem()));
        } catch (\Throwable $e) {
            // The visitor can still read the article, without the button.
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_content_uddeim_contentlink');
            }
        }
    }

    /** The button to write to the user who is linked to a contact, only on the page of the contact itself. */
    private function addContactButton(AfterTitleEvent|AfterDisplayEvent $event): void
    {
        $position = $event instanceof AfterTitleEvent ? 'title' : 'contact';

        if ($event->getContext() !== 'com_contact.contact' || $this->params->get('contactbutton', '') !== $position) {
            return;
        }

        try {
            $event->addResult($this->createContactButton($event->getItem()));
        } catch (\Throwable $e) {
            // The visitor can still see the contact, without the button.
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_content_uddeim_contentlink');
            }
        }
    }

    private function createContactButton(object $contact): string
    {
        $userId = (int) ($contact->user_id ?? 0);

        if (!$userId || $this->getApplication()->getInput()->getBool('print') || !$this->canWriteTo($userId)) {
            return '';
        }

        [$link, $attributes] = $this->getLink($userId);

        return $this->render('contact', ['link' => $link, 'attributes' => $attributes]);
    }

    private function createAuthorButton(object $article): string
    {
        $author = (int) ($article->created_by ?? 0);

        // The button must not tell who wrote the article when the article itself does not, or shows another name.
        if (
            !$author || trim((string) ($article->created_by_alias ?? '')) !== '' || !$article->params->get('show_author', 1)
            || $this->getApplication()->getInput()->getBool('print') || !$this->canWriteTo($author)
        ) {
            return '';
        }

        [$link, $attributes] = $this->getLink($author);

        return $this->render('author', ['link' => $link, 'attributes' => $attributes]);
    }

    /**
     * The form of an article tells its new state only, so look up the old one.
     * Many extensions use these three events, some with a class of their own. They must never fail here.
     */
    public function rememberState(EventInterface $event): void
    {
        if (!$event instanceof BeforeSaveEvent || !$this->isArticle($event->getContext())) {
            return;
        }

        $id = (int) ($event->getItem()->id ?? 0);

        if (!$id) {
            return;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('state'))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $this->published[$id] = (int) $db->setQuery($query)->loadResult() === 1;
    }

    public function afterSave(EventInterface $event): void
    {
        if (!$event instanceof AfterSaveEvent || !$this->isArticle($event->getContext())) {
            return;
        }

        $article = $event->getItem();
        $id      = (int) ($article->id ?? 0);

        if ($id && (int) $article->state === 1 && empty($this->published[$id])) {
            $this->tellAuthors([$id]);
        }
    }

    /** The buttons above the list of articles, and the workflows of Joomla. Both leave out articles that are published already. */
    public function afterChangeState(EventInterface $event): void
    {
        if ($event instanceof AfterChangeStateEvent && (int) $event->getValue() === 1 && $this->isArticle($event->getContext())) {
            $this->tellAuthors($event->getPks());
        }
    }

    /** Whether the option is on and this is an article, in the administrator or in the form on the site. */
    private function isArticle(string $context): bool
    {
        return $this->params->get('articlenotice', 0) && \in_array($context, ['com_content.article', 'com_content.form'], true);
    }

    private function tellAuthors(array $ids): void
    {
        try {
            $api = $this->getApi();

            if ($api) {
                $userId = (int) $this->getApplication()->getIdentity()?->id;        // no user on the command line
                $notice = new ArticleNotice($api, $this->getDatabase(), $userId);
                array_map($notice->send(...), array_map('intval', $ids));
            }
        } catch (\Throwable $e) {
            // The article is published, only without a notice.
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_content_uddeim_contentlink');
            }
        }
    }

    /**
     * The buttons at an event of JEM. JEM calls the events of Joomla for content, but only shows the result
     * of its own onEventEnd: at the end of the page of an event, and not on the print page.
     */
    public function addEventButtons(EventInterface $event): void
    {
        $item = $this->jemEvent;

        if (!$item || !$this->params->get('eventbutton', '') || (int) $event->getArgument(0) !== (int) $item->did) {
            return;
        }

        try {
            $result   = $event->getArgument('result') ?: [];
            $result[] = $this->createEventButtons($item);
            $event->setArgument('result', $result);
        } catch (\Throwable $e) {
            // The visitor can still read the event, without the buttons.
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_content_uddeim_contentlink');
            }
        }
    }

    private function createEventButtons(object $item): string
    {
        $names = $this->params->get('eventbutton') === 'contact' ? $this->findEventContacts($item) : [];
        $names = array_filter($names, $this->canWriteTo(...), ARRAY_FILTER_USE_KEY);

        // As with articles: only write to a creator whom the event itself shows.
        if (
            !$names && $item->params->get('event_show_author') && ($item->author ?? '') !== ''
            && trim((string) ($item->created_by_alias ?? '')) === '' && $this->canWriteTo((int) $item->created_by)
        ) {
            $names = [(int) $item->created_by => $item->author];
        }

        if (!$names) {
            return '';
        }

        $buttons = [];

        foreach ($names as $userId => $name) {
            [$link, $attributes] = $this->getLink($userId);
            $buttons[]           = ['name' => $name, 'link' => $link, 'attributes' => $attributes];
        }

        return $this->render('event', ['buttons' => $buttons]);
    }

    /** @return string[] the names of the contact persons that the event shows and that have a user account, by user ID */
    private function findEventContacts(object $item): array
    {
        $ids = array_filter(array_map('intval', explode(',', (string) ($item->contactid ?? ''))));

        if (!$ids || !$item->params->get('event_show_contact') || !ComponentHelper::isEnabled('com_contact')) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['user_id', 'name']))
            ->from($db->quoteName('#__contact_details'))
            ->where([$db->quoteName('user_id') . ' > 0', $db->quoteName('published') . ' = 1'])
            ->whereIn($db->quoteName('id'), $ids)
            ->order($db->quoteName(['name', 'id']));

        return $db->setQuery($query)->loadAssocList('user_id', 'name');
    }

    /** @param array $displayData variables for the layout */
    private function render(string $layout, array $displayData): string
    {
        $this->loadLanguage();
        extract($displayData);
        ob_start();

        try {
            include PluginHelper::getLayoutPath('content', 'uddeim_contentlink', $layout);

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    /** Is there any point in a button for this visitor? */
    private function canWriteTo(int $recipient): bool
    {
        $api = $this->getApi();

        if (!$api || !$this->findUser('id', (string) $recipient)) {
            return false;
        }

        $config = $api->getConfiguration();
        $userId = (int) $this->getApplication()->getIdentity()?->id;

        if (!$userId) {
            return $config->pubfrontend && !\uddeIMisRecipientBlockedPublic($recipient, $config)
                && (\uddeIMexistsEMN($recipient) ? \uddeIMgetEMNpublic($recipient) : $config->pubfrontenddefault);
        }

        // For the other reasons the form tells the user why. Without the button, a user would know about being blocked.
        return $userId !== $recipient
            && ($api->canSendMessage($userId, $recipient, $reason) || !\in_array($reason, ['banned', 'group'], true));
    }

    /**
     * Joomla loads the content plugins for the form of an article, a module or a category. The button is
     * part of this plugin, so it only appears in an editor for content in which the codes can work.
     */
    public function addEditorButton(EditorButtonsSetupEvent $event): void
    {
        $name = 'uddeim_contentlink';

        if (!$this->params->get('editorbutton', 1) || \in_array($name, $event->getDisabledButtons(), true) || !$this->mayInsert() || !$this->getApi()) {
            return;
        }

        $this->loadLanguage();

        foreach (['BUTTON', 'USER', 'USER_HINT', 'NOBODY', 'TEXT', 'TEXT_HINT', 'INSERT', 'ERROR'] as $key) {
            Text::script('PLG_CONTENT_UDDEIM_CONTENTLINK_' . $key);
        }

        Text::script('JCANCEL');

        $assets = $this->getApplication()->getDocument()->getWebAssetManager();

        // The button loads the asset "editor-button.<name>".
        if (!$assets->assetExists('script', 'editor-button.' . $name)) {
            $assets->registerScript(
                'editor-button.' . $name,
                'plg_content_uddeim_contentlink/editor-button.js',
                ['version' => 'auto'],
                ['type' => 'module'],
                ['core', 'editors']
            );
        }

        $event->getButtonsRegistry()->add(new Button($name, [
            'action'  => 'uddeim-contentlink',
            'text'    => Text::_('PLG_CONTENT_UDDEIM_CONTENTLINK_BUTTON'),
            'icon'    => 'envelope',
            'iconSVG' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm1 3.2V17h16V8.2l-8 5.3zM5.2 7l6.8 4.5L18.8 7z"></path></svg>',
            'name'    => 'content_' . $name,
        ]));
    }

    /** Users for the dialog of the button: index.php?option=com_ajax&group=content&plugin=uddeim_contentlink&format=json */
    public function searchUsers(AjaxEvent $event): void
    {
        $api = $this->getApi();

        if (!$api || !$this->mayInsert() || !Session::checkToken()) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $search = trim($this->getApplication()->getInput()->post->getString('search', ''));
        $event->addResult(mb_strlen($search) < 2 ? [] : $this->findUsers($search, $api->getConfiguration()));
    }

    private function findUsers(string $search, object $config): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'username']))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('block') . ' = 0')
            ->order($db->quoteName('name') . ', ' . $db->quoteName('id'))
            ->setLimit(20);

        $user = $this->getApplication()->getIdentity();
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

        // Who cannot manage users, sees the same users as in the form of uddeIM.
        if (!$user->authorise('core.manage', 'com_users')) {
            $hidden = array_filter(array_map('intval', explode(',', (string) $config->hideusers)));

            if ($hidden) {
                $query->whereNotIn($db->quoteName('id'), $hidden);
            }

            // The list of users is not for this user: only find a complete name.
            if ($config->restrictallusers == 2 || ($config->restrictallusers == 1 && \uddeIMisReggedOnly(\uddeIMgetGID($user->id), $config))) {
                $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            }
        }

        $query->where('(' . $db->quoteName('name') . ' LIKE :name OR ' . $db->quoteName('username') . ' LIKE :username)')
            ->bind(':name', $like)
            ->bind(':username', $like);

        return $db->setQuery($query)->loadAssocList();
    }

    /** Can the current user write content? */
    private function mayInsert(): bool
    {
        $user = $this->getApplication()->getIdentity();

        if (!$user?->id) {
            return false;
        }

        foreach (['com_content', 'com_modules'] as $component) {
            foreach (['core.create', 'core.edit', 'core.edit.own'] as $action) {
                if ($user->authorise($action, $component)) {
                    return true;
                }
            }
        }

        // Authors can also have the permission for one category only.
        return (bool) $user->getAuthorisedCategories('com_content', 'core.create');
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if ($this->api === null && ComponentHelper::isEnabled('com_uddeim')) {
            $component = $this->getApplication()->bootComponent('com_uddeim');
            $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

            if ($api && method_exists($api, 'getQuickMessageAttributes')) {
                $this->api = $api;
            }
        }

        return $this->api;
    }

    /** @param string $text text for the link (HTML from the content), empty for an envelope */
    private function createLink(string $type, string $value, string $text): string
    {
        $api    = $this->getApi();
        $userId = $api ? $this->findUser($type, $value) : 0;

        // An unknown user is no reason to show an error to visitors.
        if (!$userId) {
            return $text;
        }

        if ($text === '') {
            $label = htmlspecialchars($type === 'id' ? _UDDEIM_COMPOSE : $value, ENT_QUOTES, 'UTF-8');
            $image = Uri::root() . 'components/com_uddeim/templates/' . rawurlencode($api->getConfiguration()->templatedir ?: 'default') . '/images/envelope.gif';
            $text  = '<img src="' . $image . '" alt="' . $label . '" title="' . $label . '">';
        }

        [$link, $quick] = $this->getLink($userId);

        return '<a href="' . $link . '"' . $quick . '>' . $text . '</a>';
    }

    /** @return string[] the address of the normal form and the attributes that open the short form, both ready for HTML */
    private function getLink(int $userId): array
    {
        $api     = $this->getApi();
        $display = $this->params->get('display', 'window');

        return [
            // The recipient is fixed in the normal form (nouserlist=7).
            Route::link('site', $api->getLinkToCompose($userId) . '&nouserlist=7', true, Route::TLS_IGNORE, true),
            $display === 'link' ? '' : $api->getQuickMessageAttributes($userId, $display),
        ];
    }

    private function findUser(string $type, string $value): int
    {
        $column = ['id' => 'id', 'username' => 'username', 'realname' => 'name'][$type];
        $db     = $this->getDatabase();
        $query  = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__users'))
            ->where([$db->quoteName($column) . ' = :value', $db->quoteName('block') . ' = 0'])
            ->order($db->quoteName('id'))
            ->bind(':value', $value)
            ->setLimit(1);

        return (int) $db->setQuery($query)->loadResult();
    }
}
