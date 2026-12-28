<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJoomcck\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\System\UddeimJoomcck\Helper\Notices;
use Uddeim\Plugin\System\UddeimJoomcck\Helper\Records;

/**
 * JoomCCK with uddeIM: a button at each record to write to its author, and the notices of JoomCCK in the inbox.
 */
final class UddeimJoomcck extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const REFERENCE = 'joomcck:';

    private ?Records $records = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterDispatch'      => 'addButton',
            'onUddeimGetReference' => 'describeRecord',
            'onNotification'       => 'sendNotice',
        ];
    }

    /** JoomCCK has no event for its record page, so the button goes in the finished page: above the comments. */
    public function addButton(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site') || !$this->params->get('button', 1)) {
            return;
        }

        $input    = $app->getInput();
        $document = $app->getDocument();

        if (
            $input->getCmd('option') !== 'com_joomcck' || $input->getCmd('view') !== 'record' || $input->getBool('print')
            || !$document instanceof HtmlDocument
        ) {
            return;
        }

        $this->guard(function () use ($document, $input): void {
            $html = (string) $document->getBuffer('component');
            $mark = strpos($html, '<div id="comments"');

            // Without this part JoomCCK did not show the record.
            if ($mark === false) {
                return;
            }

            $button = $this->createButton($input->getInt('id'));

            if ($button !== '') {
                $document->setBuffer(substr_replace($html, $button, $mark, 0), 'component');
            }
        });
    }

    /** The record that a private message is about. */
    public function describeRecord(EventInterface $event): void
    {
        if (!preg_match('/\A' . self::REFERENCE . '(\d+)\z/', (string) $event->getArgument('reference'), $match)) {
            return;
        }

        $this->guard(function () use ($event, $match): void {
            $record = $this->isReady() ? $this->getRecords()->find((int) $match[1]) : null;

            if ($record && $this->getRecords()->mayRead($record, $this->getApplication()->getIdentity())) {
                $event->setArgument('title', (string) $record->title);
                $event->setArgument('link', Records::getLink((int) $record->id));
            }
        });
    }

    /** JoomCCK calls this for each user who gets a notice, just before it stores its own. */
    public function sendNotice(EventInterface $event): void
    {
        $userId = $event->getArgument(0);
        $notice = $event->getArgument(1);

        // The name of the event is general, so another extension can use it too.
        if (!$this->params->get('notices', 1) || !is_numeric($userId) || !\is_array($notice) || !isset($notice['type'], $notice['record_id'])) {
            return;
        }

        $this->guard(function () use ($userId, $notice): void {
            $api = $this->isReady() ? $this->getApi() : null;

            if ($api) {
                (new Notices($api, $this->params, $this->getRecords()))->send((int) $userId, $notice);
            }
        });
    }

    private function createButton(int $recordId): string
    {
        $api    = $this->getApi();
        $record = $api ? $this->getRecords()->find($recordId) : null;
        $user   = $this->getApplication()->getIdentity();

        if (!$record || !$user || $user->guest || !$this->showsAuthor($recordId)) {
            return '';
        }

        $authorId = (int) $record->user_id;
        $author   = $authorId ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($authorId) : null;

        // For the other reasons the form tells the user why. Without the button, a user would know about being blocked.
        if (
            !$author?->id || $author->block || $authorId === (int) $user->id
            || (!$api->canSendMessage($user->id, $authorId, $reason) && \in_array($reason, ['banned', 'group'], true))
        ) {
            return '';
        }

        $display    = (string) $this->params->get('display', 'window');
        $attributes = $display === 'link' ? '' : $api->getQuickMessageAttributes($authorId, $display);
        $about      = self::REFERENCE . $recordId;

        if ($attributes !== '') {
            $attributes .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                . htmlspecialchars((string) $record->title, ENT_QUOTES, 'UTF-8') . '"';
        }

        $link = Route::_($api->getLinkToCompose($authorId) . '&about=' . $about);
        $this->loadLanguage('plg_system_uddeim_joomcck', \dirname(__DIR__, 2));
        ob_start();

        try {
            include PluginHelper::getLayoutPath('system', 'uddeim_joomcck');

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    /** The button must not tell that there is an author when the template of JoomCCK hides the author. */
    private function showsAuthor(int $recordId): bool
    {
        $item     = \ItemsStore::getRecord($recordId);
        $type     = \ItemsStore::getType($item->type_id);
        $menu     = $this->getApplication()->getMenu()->getParams($this->getApplication()->getInput()->getInt('Itemid'));
        $template = $menu->get('tmpl_article') ? new Registry(['name' => $menu->get('tmpl_article')]) : new Registry(['name' => $type->params->get('properties.tmpl_article', 'default')]);

        return (bool) \CTmpl::prepareTemplate('default_record_', 'name', $template)->get('tmpl_core.item_author', 1);
    }

    private function getRecords(): Records
    {
        return $this->records ??= new Records($this->getDatabase());
    }

    private function isReady(): bool
    {
        return ComponentHelper::isEnabled('com_joomcck');
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        return $api && method_exists($api, 'sendNotice') ? $api : null;
    }

    /** After a fault JoomCCK goes on, the reason is in the log of Joomla. */
    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_system_uddeim_joomcck');
            }
        }
    }
}
