<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Content\UddeimContentlink\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * Replaces codes in the content by a link to write a message to a user:
 * {pmslink:id=123}, {pmslink:username=jane} and {pmslink:realname=Jane Doe},
 * with an optional text for the link: {pmslink:id=123,Write to Jane}
 * A button in the editor inserts these codes.
 */
final class UddeimContentlink extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const CODE = '/\{pmslink:(?:(id)=(\d+)|(username|realname)=([^{}<>,]+))(?:,([^{}<>]+))?\}/';

    private ?\uddeIMAPI $api = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'         => 'replaceCodes',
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

        $display = $this->params->get('display', 'window');
        $quick   = $display === 'link' ? '' : $api->getQuickMessageAttributes($userId, $display);

        // The recipient is fixed in the normal form (nouserlist=7).
        $link = Route::link('site', $api->getLinkToCompose($userId) . '&nouserlist=7', true, Route::TLS_IGNORE, true);

        return '<a href="' . $link . '"' . $quick . '>' . $text . '</a>';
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
