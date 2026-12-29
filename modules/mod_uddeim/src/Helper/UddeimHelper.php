<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Module\Uddeim\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/** The unread messages of the current user, for the module and for its automatic refresh. */
class UddeimHelper
{
    /** The browser remembers which of the newest unread messages it has announced. */
    private const MAX_IDS = 100;

    private ?\uddeIMAPI $api = null;

    /**
     * @return object notice (text for who cannot use the mailbox, otherwise null), count, ids, inbox (address for HTML),
     *                notify (may a notification be shown to this user?)
     */
    public function getState(Registry $params): object
    {
        $config = $this->getApi()->getConfiguration();
        $userId = $this->getUserId();
        $state  = (object) ['notice' => \uddeIMcheckMailboxAccess($userId, $config), 'count' => 0, 'ids' => [], 'inbox' => '', 'notify' => false];

        if ($state->notice !== null) {
            return $state;
        }

        $db    = \uddeIMgetDatabase();
        $query = 'SELECT id FROM `#__uddeim` WHERE ' . $this->getUnreadCondition($userId) . ' ORDER BY id DESC';

        $state->ids    = array_map('intval', $db->setQuery($query, 0, self::MAX_IDS)->loadColumn());
        $state->count  = \count($state->ids) < self::MAX_IDS ? \count($state->ids) : \uddeIMgetUnreadMessageCount($userId);
        $state->inbox  = $this->getApi()->getLinkToBox('inbox', 1);
        $state->notify = $params->get('uddeenablepopup', 0) && $config->allowpopup && \uddeIMgetEMNpopup($userId);

        return $state;
    }

    /**
     * The newest unread messages.
     *
     * @return object[] from, text ('' without teaser), link (address for HTML)
     */
    public function getMessages(Registry $params, bool $withText): array
    {
        $config = $this->getApi()->getConfiguration();
        $limit  = (int) $params->get('uddmanylines', 5);
        $length = (int) $params->get('uddmaxchars', 50) ?: 24;

        if ($limit <= 0) {
            return [];
        }

        $db   = \uddeIMgetDatabase();
        $name = $config->realnames ? 'name' : 'username';
        $db->setQuery(
            'SELECT a.*, b.' . $name . ' AS displayname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id'
            . ' WHERE ' . $this->getUnreadCondition($this->getUserId(), 'a.') . ' ORDER BY a.datum DESC, a.id DESC',
            0,
            $limit
        );
        $messages = [];

        foreach ($db->loadObjectList() as $row) {
            $from = $row->systemmessage ?: \uddeIMevaluateUsername($row->displayname, $row->fromid, $row->publicname);
            $from = $this->shorten((string) $from, max(3, intdiv($length, 2)));
            $text = $withText ? $this->shorten($this->getPlainText($row, $config), max(5, $length - mb_strlen($from) - 1)) : '';

            $messages[] = (object) ['from' => $from, 'text' => $text, 'link' => $this->getApi()->getLinkToMessage((int) $row->id, 1)];
        }

        return $messages;
    }

    /** The settings of uddeIM. */
    public function getConfiguration(): object
    {
        return $this->getApi()->getConfiguration();
    }

    /** The style of the module, and the module style that belongs to the selected style of uddeIM. */
    public function addStyle(): void
    {
        $this->getAssets()->useStyle('mod_uddeim.notifier');

        \uddeIMaddModuleStyle($this->getConfiguration());
    }

    /** The notification and the automatic refresh. The page needs a script only if one of them is on. */
    public function addScript(object $module, Registry $params, object $state): void
    {
        $refresh = $params->get('uddeenableajax', 0) ? max(5, (int) $params->get('uddeajaxtime', 60)) : 0;
        $app     = Factory::getApplication();
        $option  = $app->getInput()->getCmd('option');
        $off     = \in_array($option, (array) $params->get('excluded', []), true);

        if (!$refresh && (!$state->notify || $off)) {
            return;
        }

        $link = 'index.php?option=com_ajax&module=uddeim&method=refresh&format=json&moduleid=' . (int) $module->id;

        if ($itemId = $app->getInput()->getInt('Itemid')) {
            $link .= '&Itemid=' . $itemId;      // the module can be limited to some menu items
        }

        $positions = ['bottom-end', 'bottom-start', 'top-end', 'top-start'];
        $position  = $params->get('position', 'bottom-end');
        $sounds    = Uri::root(true) . '/media/mod_uddeim/sounds/alert.';

        $this->getAssets()->useStyle('mod_uddeim.notifier')->useScript('mod_uddeim.notifier');

        // The notification also has the look of a uddeIM style with its own HTML when the module itself is hidden.
        if (\uddeIMstyleHtmlPath($this->getConfiguration()) !== '') {
            \uddeIMaddModuleStyle($this->getConfiguration());
        }

        $app->getDocument()->addScriptOptions('mod_uddeim', [
            'user'    => $this->getUserId(),
            'idle'    => max(1, (int) $app->get('lifetime', 15)) * 60,
            'close'   => Text::_('JLIB_HTML_BEHAVIOR_CLOSE'),
            'modules' => ['m' . (int) $module->id => [
                'id'       => (int) $module->id,
                'refresh'  => $refresh,
                'url'      => $refresh ? Route::_($link, false) : '',
                // In uddeIM the user sees the new messages already.
                'quiet'    => $option === 'com_uddeim',
                // The administrator does not want a notification here. It comes on the next other page.
                'off'      => $off,
                'box'      => (int) $params->get('uddeDHTMLpopup', 2) !== 0,
                'sound'    => $params->get('uddeSound', 0) ? [$sounds . 'mp3', $sounds . 'ogg'] : [],
                'position' => \in_array($position, $positions, true) ? $position : $positions[0],
                'timeout'  => max(0, (int) $params->get('uddtimeout', 10000)),
                'state'    => $this->getScriptState($params, $state),
            ]],
        ]);
    }

    /**
     * Answer for the automatic refresh, by way of com_ajax. Joomla only finds modules that this user can see on this
     * page. The answer is empty when there is nothing to refresh any more, for example because the session has ended.
     */
    public function refreshAjax(): array
    {
        $app = Factory::getApplication();
        $app->allowCache(false);

        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return [];
        }

        $module = ModuleHelper::getModuleById((string) $app->getInput()->getInt('moduleid'));
        $params = new Registry($module->params ?? '');

        if ($module->module !== 'mod_uddeim' || !$params->get('uddeenableajax', 0)) {
            return [];
        }

        $app->getLanguage()->load('mod_uddeim', JPATH_SITE) || $app->getLanguage()->load('mod_uddeim', JPATH_SITE . '/modules/mod_uddeim');
        $state = $this->getState($params);

        if ($state->notice !== null) {
            return [];
        }

        $answer = $this->getScriptState($params, $state);

        if (!$params->get('uddhidenotifier', 0)) {
            $answer['html'] = ModuleHelper::renderModule($module);
        }

        return $answer;
    }

    /** What the script has to know about the messages. */
    private function getScriptState(Registry $params, object $state): array
    {
        $result = ['ids' => $state->ids, 'notify' => (bool) $state->notify];

        if ($state->notify && $state->count) {
            $result += [
                'title' => Text::plural('MOD_UDDEIM_NOTICE_TITLE', $state->count),
                'text'  => Text::sprintf('MOD_UDDEIM_NOTICE_HELLO', $this->getUserName((int) $params->get('uddnametype', 0)))
                    . ' ' . Text::plural('MOD_UDDEIM_NOTICE_TEXT', $state->count),
                'link'  => Text::_('MOD_UDDEIM_NOTICE_LINK'),
                'inbox' => htmlspecialchars_decode($state->inbox),
            ];
        }

        return $result;
    }

    private function getUserName(int $type): string
    {
        $user = Factory::getApplication()->getIdentity();

        if ($type === 1) {
            return $user->username;
        }

        if ($type === 2 && ComponentHelper::isEnabled('com_comprofiler')) {
            $db = \uddeIMgetDatabase();
            $db->setQuery('SELECT firstname FROM `#__comprofiler` WHERE id=' . (int) $user->id);

            return $db->loadResult() ?: $user->name;
        }

        return $user->name;
    }

    private function getPlainText(object $row, object $config): string
    {
        $text = \uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey);
        $parts = explode($config->quotedivider ?: "\0", stripslashes((string) $text), 2);

        // An answer written below the quote: show that text instead of nothing.
        $text = trim($parts[0]) === '' && isset($parts[1]) ? str_replace($config->quotedivider, '', $parts[1]) : $parts[0];

        if ($row->systemmessage || $config->allowbb) {
            $text = \uddeIMbbcode_strip($text);
        }

        // Some browsers sent characters outside the character set as a number.
        $text = preg_replace_callback('/&#(\d+|x[0-9a-f]+);/i', static fn (array $m): string => html_entity_decode($m[0], ENT_QUOTES, 'UTF-8'), $text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '') ?: '…';
    }

    /** Shorten a text, if possible after a whole word. */
    private function shorten(string $text, int $length): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        $short = mb_substr($text, 0, $length - 1);
        $space = mb_strrpos($short, ' ');

        return rtrim($space ? mb_substr($short, 0, $space) : $short) . '…';
    }

    /** Unread messages of a user, without the trash, messages that wait for approval and notices of the forum that the inbox does not open with. */
    private function getUnreadCondition(int $userId, string $alias = ''): string
    {
        return "{$alias}toid=" . $userId . " AND {$alias}toread=0 AND {$alias}totrash=0 AND {$alias}`delayed`=0" . \uddeIMnotExpired($alias)
            . \uddeIMkindFilterSQL(\uddeIMgetInboxKind(), $alias);
    }

    private function getAssets(): \Joomla\CMS\WebAsset\WebAssetManager
    {
        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('mod_uddeim');

        return $assets;
    }

    private function getApi(): \uddeIMAPI
    {
        return $this->api ??= Factory::getApplication()->bootComponent('com_uddeim')->getApi();
    }

    private function getUserId(): int
    {
        return (int) Factory::getApplication()->getIdentity()?->id;
    }
}
