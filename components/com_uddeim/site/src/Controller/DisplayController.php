<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Event\Event;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Site\Service\ContactPage;
use Uddeim\Component\Uddeim\Site\Service\DownloadConfirmation;
use Uddeim\Component\Uddeim\Site\Service\GuestForm;
use Uddeim\Component\Uddeim\Site\Service\MessageExport;
use Uddeim\Component\Uddeim\Site\Service\MessageForm;
use Uddeim\Component\Uddeim\Site\Service\MessageReference;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

class DisplayController extends BaseController
{
    public function rss(): void
    {
        $context = $this->loadLegacyContext();
        $plugin = \uddeIMcheckPlugin('rss');

        if ($plugin && $context['config']->enablerss) {
            include_once $plugin;

            if (\uddeIMcheckVersionPlugin('rss')) {
                $this->app->getDocument()->setMimeEncoding('application/xml');
                \uddeIMrssFeedPlugin($context['versionstring'], $context['userid'], $context['config']);
            }

            return;
        }

        // Without a feed, this address shows the public pages or the mailbox.
        if ($context['userid']) {
            $this->renderMailboxPage('');
        } else {
            $this->renderGuestPage($context);
        }
    }

    public function ajaxGetNewMessages(): void
    {
        if (!$this->isRawRequest()) {
            $this->renderMailboxPage('ajaxGetNewMessages');

            return;
        }

        $context = $this->loadLegacyContext();
        $accessError = \uddeIMcheckMailboxAccess($context['userid'], $context['config']);

        echo $accessError ?? \uddeIMgetUnreadMessageCount($context['userid']);
    }

    public function downloadInbox(): void
    {
        $this->downloadAttachment('downloadInbox');
    }

    public function downloadOutbox(): void
    {
        $this->downloadAttachment('downloadOutbox');
    }

    /** A file with the messages of the user, or with those that are selected in the archive. */
    private function downloadMessages(int $userId, int $itemId, object $config): void
    {
        $isArchive = $this->input->getCmd('from') === 'archive';
        $back      = 'index.php?option=com_uddeim&Itemid=' . $itemId . '&task=' . ($isArchive ? 'archive' : 'settings&part=download');

        if (!$config->enabledownload) {
            \uddeJSEFredirect('index.php?option=com_uddeim&task=inbox&Itemid=' . $itemId, Text::_('COM_UDDEIM_DOWNLOAD_OFF'), '', 'warning');
        }

        $ids = array_values(array_filter(array_map('intval', (array) $this->input->post->get('arcmes', [], 'array'))));

        if ($isArchive && !$ids) {
            \uddeJSEFredirect($back, _UDDEIM_NOMSGSELECTED, '', 'warning');
        }

        $box    = $isArchive ? 'archive' : $this->input->getCmd('box', 'all');
        $format = $this->input->getCmd('type', 'html');
        $box    = isset(MessageExport::BOXES[$box]) ? $box : 'all';
        $format = isset(MessageExport::FORMATS[$format]) ? $format : 'html';
        [$from, $until] = array_map(function (string $name) use ($isArchive): string {
            $day = $isArchive ? '' : $this->input->post->getString($name, '');

            return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $day, $part) && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $day : '';
        }, ['since', 'until']);

        if ($this->confirmDownload($userId, $itemId, $config, $isArchive
            ? [['from', 'archive'], ['type', $format], ...array_map(static fn (int $id): array => ['arcmes[]', $id], $ids)]
            : [['box', $box], ['since', $from], ['until', $until], ['type', $format]])) {
            return;
        }

        (new MessageExport($userId, $config))->send($box, $format, $isArchive ? $ids : [], $from, $until);
        \uddeJSEFredirect($back, Text::_('COM_UDDEIM_DOWNLOAD_NONE'), '', 'warning');
    }

    /**
     * Asks for the password or a code before a download.
     *
     * @param array<int, array{string, string|int}> $fields what the user wants to download
     *
     * @return bool whether the page was shown, so the download has to wait
     */
    private function confirmDownload(int $userId, int $itemId, object $config, array $fields): bool
    {
        $confirmation = new DownloadConfirmation($userId, $config);
        $action       = $this->input->post->getCmd('confirm', '');

        if ($confirmation->isConfirmed() && $action === '') {
            return false;
        }

        $error = match ($action) {
            'password' => $confirmation->checkPassword((string) $this->input->post->get('accountpass', '', 'raw')),
            'code'     => $confirmation->checkCode($this->input->post->getString('code', '')),
            'send'     => $confirmation->sendCode(),
            default    => '',
        };

        $view         = $this->createMailboxView('Download', $userId, $itemId, $config);
        $view->fields = $fields;
        $view->error  = $error;
        $view->email  = $confirmation->getHiddenEmail();
        $view->allowsPassword = $confirmation->allowsPassword();
        $view->step   = match (true) {
            $confirmation->isConfirmed()                                                        => 'ready',
            \in_array($action, ['send', 'code'], true) && $view->email && $confirmation->hasCode() => 'code',
            $view->allowsPassword                                                               => 'password',
            default                                                                             => 'send',
        };
        $view->display();

        return true;
    }

    /** Why this visitor cannot open the mailbox. Who is not logged in, can do that first and then comes back here. */
    private function showAccessError(string $text): void
    {
        if ($this->isRawRequest()) {
            echo $text;

            return;
        }

        // Do not lose the text of a message that cannot be sent any more.
        $message = \uddeIMinputMessage($this->input->post, 'pmessage');

        if ($this->app->getIdentity()?->id) {
            \uddeIMshowNotice($text, 'warning', '', '', $message);

            return;
        }

        $return = $this->input->getMethod() === 'GET'
            ? Uri::getInstance()->toString() : Route::_('index.php?option=com_uddeim', false, Route::TLS_IGNORE, true);
        \uddeIMshowNotice(
            $text, 'info', 'index.php?option=com_users&view=login&return=' . urlencode(base64_encode($return)), Text::_('JLOGIN'),
            $message
        );
    }

    /** Suggestions for the name of the recipient while typing: a JSON list, empty for guests and when the user may not write a message. */
    public function autocomplete(): void
    {
        $context = $this->loadLegacyContext();
        $config  = $context['config'];
        $userId  = (int) $context['userid'];
        $term    = $this->input->get('term', '', 'raw');
        $term    = is_string($term) ? $term : '';

        $isAllowed = $userId && $config->useautocomplete && \uddeIMcheckMailboxAccess($userId, $config) === null;

        $this->app->getDocument()->setMimeEncoding('application/json');
        $this->app->allowCache(false);

        echo json_encode(
            $isAllowed && mb_strlen($term) >= max(1, (int) $config->autocompletestart)
                ? \uddeIMcompleteUserName($userId, $config, $term) : [],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    /** Requests without the uddeIM page around the answer. */
    private function isRawRequest(): bool
    {
        return $this->input->getBool('no_html') || $this->input->getString('format', 'html') === 'raw';
    }

    private function downloadAttachment(string $task): void
    {
        if (!$this->isRawRequest()) {
            $this->renderMailboxPage($task);

            return;
        }

        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $attachmentsEnabled = \uddeIMloadAttachments($config);
        $accessError = \uddeIMcheckMailboxAccess($context['userid'], $config);

        // A download has no page of its own, the mailbox shows what is wrong.
        if ($accessError !== null || !$attachmentsEnabled || !$config->enableattachment) {
            \uddeJSEFredirect(
                'index.php?option=com_uddeim&task=inbox&Itemid=' . $this->input->getInt('Itemid'),
                $accessError === null ? _UDDEIM_VIOLATION : '', '', 'warning'
            );
        }

        \uddeIMdownloadAttachments(
            $task,
            $context['userid'],
            $this->input->getInt('Itemid'),
            $this->input->getInt('messageid'),
            $this->input->getInt('fileid'),
            $config
        );
    }

    public function saveemn(): void
    {
        $this->runMailboxAction('saveemn');
    }

    public function saveresponderemn(): void
    {
        $this->runMailboxAction('saveresponderemn');
    }

    public function saveforwardemn(): void
    {
        $this->runMailboxAction('saveforwardemn');
    }

    public function saveuseremn(): void
    {
        $this->runMailboxAction('saveuseremn');
    }

    public function saveforumnoticesemn(): void
    {
        $this->runMailboxAction('saveforumnoticesemn');
    }

    public function savelistview(): void
    {
        $this->runMailboxAction('savelistview');
    }

    public function blockuser(): void
    {
        $this->runMailboxAction('blockuser');
    }

    public function unblockuser(): void
    {
        $this->runMailboxAction('unblockuser');
    }

    public function markread(): void
    {
        $this->runMailboxAction('markread');
    }

    public function markunread(): void
    {
        $this->runMailboxAction('markunread');
    }

    public function flag(): void
    {
        $this->runMailboxAction('flag');
    }

    public function unflag(): void
    {
        $this->runMailboxAction('unflag');
    }

    public function reportspam(): void
    {
        $this->runMailboxAction('reportspam');
    }

    public function unreportspam(): void
    {
        $this->runMailboxAction('unreportspam');
    }

    public function restore(): void
    {
        $this->runMailboxAction('restore');
    }

    public function archivemessage(): void
    {
        $this->runMailboxAction('archivemessage');
    }

    public function unarchive(): void
    {
        $this->runMailboxAction('unarchive');
    }

    public function delete(): void
    {
        $this->runMailboxAction('delete');
    }

    public function deletefromoutbox(): void
    {
        $this->runMailboxAction('deletefromoutbox');
    }

    public function muldelete(): void
    {
        $this->renderMailboxPage('muldelete');
    }

    public function outboxmuldelete(): void
    {
        $this->renderMailboxPage('outboxmuldelete');
    }

    public function archivetrash(): void
    {
        $this->renderMailboxPage('archivetrash');
    }

    public function archivedownload(): void
    {
        $this->renderMailboxPage('archivedownload');
    }

    public function download(): void
    {
        $this->renderMailboxPage('download');
    }

    public function postboxdeleteinbox(): void
    {
        $this->renderMailboxPage('postboxdeleteinbox');
    }

    public function postboxdeleteoutbox(): void
    {
        $this->renderMailboxPage('postboxdeleteoutbox');
    }

    public function mulpostboxdelete(): void
    {
        $this->renderMailboxPage('mulpostboxdelete');
    }

    public function deletealluser(): void
    {
        $this->renderMailboxPage('deletealluser');
    }

    public function muldeletealluser(): void
    {
        $this->renderMailboxPage('muldeletealluser');
    }

    public function deletelists(): void
    {
        $this->runMailboxAction('deletelists');
    }

    public function deletelistsmultiple(): void
    {
        $this->renderMailboxPage('deletelistsmultiple');
    }

    public function savelists(): void
    {
        $this->runMailboxAction('savelists');
    }

    public function help(): void
    {
        $this->renderMailboxPage('help');
    }

    public function overview(): void
    {
        $this->renderMailboxPage('overview');
    }

    public function trashcan(): void
    {
        $this->renderMailboxPage('trashcan');
    }

    public function archive(): void
    {
        $this->renderMailboxPage('archive');
    }

    public function save(): void
    {
        $this->renderMailboxPage('save');
    }

    public function savesysgm(): void
    {
        $this->renderMailboxPage('savesysgm');
    }

    public function prune(): void
    {
        $this->renderMailboxPage('prune');
    }

    public function fileprune(): void
    {
        $this->renderMailboxPage('fileprune');
    }

    public function defaultMailbox(): void
    {
        $this->renderMailboxPage('');
    }

    /**
     * Every page for visitors who are not logged in.
     */
    public function guestPage(): void
    {
        $this->renderGuestPage($this->loadLegacyContext());
    }

    /** The menu item "Contact form" for a user who is logged in: the normal form, with the recipient filled in. Several recipients: first a page to choose one. */
    public function contact(): void
    {
        $users = Factory::getContainer()->get(UserFactoryInterface::class);
        $page = ContactPage::find($this->app)?->filter(static function (int $userId) use ($users): bool {
            $user = $users->loadUserById($userId);

            return $user->id && !$user->block;
        });

        if (!$page || $page->isEmpty()) {
            $this->showContactClosed();

            return;
        }

        $recipientId = $page->getUserId($this->input->getCmd(ContactPage::FIELD, ''));

        if (!$recipientId) {
            $choices = [];

            foreach ($page->getChoices() as $code => $label) {
                $choices[Route::_(
                    'index.php?option=com_uddeim&view=contact&' . ContactPage::FIELD . '=' . $code . '&Itemid=' . $page->itemId, false
                )] = $label;
            }

            // The only recipient who is left has no choices, but an old address can have the code of another one.
            if (!$choices) {
                $this->showContactClosed();

                return;
            }

            echo LayoutHelper::render('contactchoice', [
                'title' => $page->title, 'intro' => $page->intro, 'text' => Text::_('COM_UDDEIM_CONTACT_CHOOSE'), 'choices' => $choices,
            ], null, ['component' => 'com_uddeim', 'client' => 0]);

            return;
        }

        $this->input->set('recip', $recipientId);
        // Without the lists of users, and the recipient cannot be changed.
        $this->input->set('nouserlist', 7);
        // The other pages of the mailbox do not belong to this menu item.
        $this->input->set('Itemid', 0);
        $this->renderMailboxPage('new');
    }

    /** The user of a contact form cannot get messages from visitors, or the public frontend is off. */
    private function showContactClosed(): void
    {
        require_once JPATH_SITE . '/components/com_uddeim/uddeimlib50.php';

        // Do not lose the text of a message that cannot be sent any more.
        \uddeIMshowNotice(Text::_('COM_UDDEIM_CONTACT_CLOSED'), 'info', '', '', \uddeIMinputMessage($this->input->post, 'pmessage'));
    }

    public function postbox(): void
    {
        $this->renderMailboxPage('postbox');
    }

    public function postboxuser(): void
    {
        $this->renderMailboxPage('postboxuser');
    }

    public function show(): void
    {
        $this->renderMailboxPage('show');
    }

    public function showpass(): void
    {
        $this->renderMailboxPage('showpass');
    }

    public function forward(): void
    {
        $this->renderMailboxPage('forward');
    }

    public function forwardpass(): void
    {
        $this->renderMailboxPage('forwardpass');
    }

    public function showout(): void
    {
        $this->renderMailboxPage('showout');
    }

    public function showoutpass(): void
    {
        $this->renderMailboxPage('showoutpass');
    }

    public function forwardoutbox(): void
    {
        $this->renderMailboxPage('forwardoutbox');
    }

    public function forwardoutboxpass(): void
    {
        $this->renderMailboxPage('forwardoutboxpass');
    }

    public function recall(): void
    {
        $this->renderMailboxPage('recall');
    }

    public function recallpass(): void
    {
        $this->renderMailboxPage('recallpass');
    }

    public function report(): void
    {
        $this->renderMailboxPage('report');
    }

    public function inbox(): void
    {
        $this->renderMailboxPage('inbox');
    }

    public function outbox(): void
    {
        $this->renderMailboxPage('outbox');
    }

    public function new(): void
    {
        $this->renderMailboxPage('new');
    }

    public function reply(): void
    {
        $this->renderMailboxPage('reply');
    }

    public function sysgm(): void
    {
        $this->renderMailboxPage('sysgm');
    }

    private function renderMailboxPage(string $task): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $userId = $context['userid'];
        $config->flags = $this->input->getInt('nouserlist', 0) & 0x07;

        if (!\uddeIMloadPostbox($config)) {
            $config->enablepostbox = 0;
        }
        if (!\uddeIMloadAttachments($config)) {
            $config->enableattachment = 0;
        }
        if (!\uddeIMcheckPlugin('rss')) {
            $config->enablerss = 0;
        }
        if (!\uddeIMcheckPlugin('pfrontend')) {
            $config->pubfrontend = 0;
        }

        $accessError = \uddeIMcheckMailboxAccess($userId, $config);

        if ($accessError !== null) {
            $this->showAccessError($accessError);

            return;
        }

        $config->templatedir = $config->templatedir ?: 'default';

        if ($config->enablepostbox && ($task === 'inbox' || $task === 'outbox')) {
            $task = 'postbox';
        }

        $itemId = \uddeIMresolveMailboxItemid($this->input, $config);
        // The default mailbox has no task of its own, so look at the requested one.
        $requested = $task === '' ? \uddeIMinputString($this->input, 'task', '') : $task;
        // The page was open for too long. A message is not lost, the form shows it again.
        $expired = in_array($requested, ['save', 'savesysgm'], true) && !\uddeIMhasFormToken();
        if (!$expired && in_array($requested, \uddeIMtokenTasks(), true)) {
            \uddeIMrequireFormToken($itemId);
        }

        if ($config->enablesearch && $this->input->getMethod() === 'POST' && $this->input->post->exists('searchterm')) {
            $this->storeSearch($task, $itemId, $config);

            return;
        }

        $versionstring = $context['versionstring'];
        \uddeIMinitMailboxIcons($task, $config);
        // The default route uses the empty task for icons, even in Postbox mode.
        if ($task === '') {
            $task = $config->enablepostbox ? 'postbox' : 'inbox';
        }

        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        if ($expired && $requested === 'savesysgm') {
            \uddeIMrequireSystemMessageRight($itemId, $config);
            $this->showMessageForm(\uddeIMgetSystemForm(
                $userId, $itemId, \uddeIMinputMessage($this->input->post, 'pmessage'), MessageForm::EXPIRED, $config
            ), $userId, $itemId, $config);
        } elseif ($expired) {
            $this->showMessageForm(\uddeIMgetFormAgain(
                $userId, $itemId, (string) \uddeIMinputString($this->input->post, 'to_name', ''),
                \uddeIMinputMessage($this->input->post, 'pmessage'), MessageForm::EXPIRED, $config
            ), $userId, $itemId, $config);
        } elseif (in_array($task, ['muldelete', 'outboxmuldelete', 'archivetrash'], true)) {
            $this->trashSelectedMessages($userId, $itemId, $config, $task);
        } elseif (in_array($task, ['postboxdeleteinbox', 'postboxdeleteoutbox', 'deletealluser'], true)) {
            if ($config->enablepostbox) {
                $this->trashPostboxMessages($userId, $itemId, $config, $task);
            }
        } elseif ($task === 'mulpostboxdelete') {
            if ($config->enablepostbox) {
                [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
                \uddeIMdeleteMessagePostboxMultiple(
                    $userId, $this->input->getInt('recip'), \uddeIMinputString($this->input->post, 'arcmes'),
                    $limit, $limitStart, $itemId, $config
                );
            }
        } elseif ($task === 'muldeletealluser') {
            if ($config->enablepostbox) {
                [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
                \uddeIMdeletePostbox(
                    $userId, \uddeIMinputString($this->input->post, 'arcmes'),
                    $limit, $limitStart, $itemId, $config
                );
            }
        } elseif ($task === 'deletelistsmultiple') {
            require_once \uddeIMgetPath('user') . '/userlists.php';
            [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
            \uddeIMdeleteListsMultiple(
                $userId, $itemId, \uddeIMinputString($this->input->post, 'arcmes'), $limit, $limitStart, $config
            );
        } elseif (in_array($task, ['new', 'reply', 'sysgm'], true)) {
            $this->renderWriteForm($userId, $itemId, $config, $task);
        } elseif ($task === 'archivedownload') {
            require_once \uddeIMgetPath('user') . '/archive.php';
            [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
            \uddeIMarchiveDownload(
                $userId, $itemId, \uddeIMinputString($this->input->post, 'arcmes'), $limit, $limitStart,
                \uddeIMinputString($this->input->post, 'cryptpass'), $config
            );
        } elseif ($task === 'download') {
            $this->downloadMessages($userId, $itemId, $config);
        } elseif (in_array($task, ['showpass', 'forwardpass', 'showoutpass', 'forwardoutboxpass', 'recallpass'], true)) {
            $view = $this->createMailboxView('Password', $userId, $itemId, $config);
            $view->messageId = (int) $this->input->getInt('messageid');
            $view->task = substr($task, 0, -strlen('pass'));
            $view->display();
        } elseif ($task === 'report') {
            $this->showReportForm($userId, $itemId, $config);
        } elseif (in_array($task, ['show', 'forward', 'showout', 'forwardoutbox'], true)) {
            $this->showMessage($userId, $itemId, $config, $task);
        } elseif ($task === 'recall') {
            require_once \uddeIMgetPath('user') . '/outbox.php';
            $form = \uddeIMrecallMessage(
                $userId, $itemId, (int) $this->input->getInt('messageid'),
                \uddeIMinputString($this->input->post, 'cryptpass'), $config
            );
            $this->showMessageForm($form, $userId, $itemId, $config, ['notice' => _UDDEIM_RECALLEDMESSAGE_INFO]);
        } elseif ($task === 'save' || $task === 'savesysgm') {
            $this->sendMessage($userId, $itemId, $config, $task);
        } elseif ($task === 'ajaxGetNewMessages') {
            echo \uddeIMgetUnreadMessageCount($userId);
        } elseif ($task === 'downloadInbox' || $task === 'downloadOutbox') {
            if ($config->enableattachment) {
                \uddeIMdownloadAttachments(
                    $task, $userId, $itemId, $this->input->getInt('messageid'), $this->input->getInt('fileid'), $config
                );
            }
        } elseif ($task === 'prune') {
            // Clean-up by address (cron); the setting decides who may start it.
            \uddeIMpruneMessages($userId, $itemId, 0, $task, $config);
        } elseif ($task === 'fileprune') {
            \uddeIMpruneFiles($userId, $itemId, 0, $task, $config);
        } elseif ($task === 'overview') {
            $this->runInboxTasks($userId, $itemId, $config);
            $this->createMailboxView('Overview', $userId, $itemId, $config)->display();
        } elseif ($task === 'trashcan') {
            \uddeIMemit('onTrashcan', ['userid' => $userId]);
            $this->showMessageList('Trashcan', $userId, $itemId, $config);
        } elseif ($task === 'archive') {
            \uddeIMemit('onArchive', ['userid' => $userId]);
            $this->showMessageList('Archive', $userId, $itemId, $config);
        } elseif ($task === 'inbox') {
            \uddeIMemit('onInbox', ['userid' => $userId]);
            $this->runInboxTasks($userId, $itemId, $config);
            $this->showMessageList('Inbox', $userId, $itemId, $config);
        } elseif ($task === 'outbox') {
            \uddeIMemit('onOutbox', ['userid' => $userId]);
            $this->showMessageList('Outbox', $userId, $itemId, $config);
        } elseif ($task === 'postbox') {
            if ($config->enablepostbox) {
                \uddeIMemit('onPostbox', ['userid' => $userId]);
                $this->runInboxTasks($userId, $itemId, $config);
                $this->showMessageList('Postbox', $userId, $itemId, $config);
            }
        } elseif ($task === 'postboxuser') {
            if ($config->enablepostbox) {
                $partner = (int) $this->input->getInt('recip');
                $this->showMessageList('Conversation', $userId, $itemId, $config, ['conversation.partner' => $partner]);
            }
        } else {
            \uddeIMemit('onHelp', ['userid' => $userId]);
            $this->createMailboxView('Help', $userId, $itemId, $config)->display();
        }
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    /** What uddeIM does when a user opens the inbox or the conversations: clean up, and no reminder for this user. */
    private function runInboxTasks(int $userId, int $itemId, $config): void
    {
        $isAdmin = \uddeIMisAdmin($config->usergid) || \uddeIMisAdmin2($config->usergid, $config);

        // The sender chose when a system message expires, so it does not wait for the clean-up.
        \uddeIMdeleteExpired($userId, $config);

        // 0 = every user starts the clean-up, 1 = only administrators
        if ($config->adminignitiononly == 0 || ($config->adminignitiononly == 1 && $isAdmin)) {
            \uddeIMpruneMessages($userId, $itemId, $config->usergid, 'inbox', $config);
        }
        if ($config->fileadminignitiononly == 0 || ($config->fileadminignitiononly == 1 && $isAdmin)) {
            \uddeIMpruneFiles($userId, $itemId, $config->usergid, 'inbox', $config);
        }

        \uddeIMupdateEMNreminder($userId, \uddetime($config->timezone));
    }

    /** One page of the inbox, outbox, archive, trash can, the conversations or one conversation. */
    private function showMessageList(string $name, int $userId, int $itemId, $config, array $state = []): void
    {
        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $list = \uddeIMgetMailboxListState($this->input, $config) + ['limit' => (int) $limit, 'limitstart' => $limitStart];

        // A message that is opened from this page goes back to it.
        if ($name !== 'Conversation') {
            $this->app->setUserState('com_uddeim.list.' . strtolower($name), $list);
        }

        $this->createListView($name, $userId, $itemId, $config, $state + $this->getModelState($list))->display();
    }

    /** The values of a list from its address, for the model. */
    private function getModelState(array $list): array
    {
        return [
            'filter.user'    => $list['filter_user'],
            'filter.unread'  => $list['filter_unread'],
            'filter.flagged' => $list['filter_flagged'],
            'filter.kind'    => $list['filter_kind'],
            'list.sort'      => $list['sort_mode'],
            'list.start'     => $list['limitstart'],
            'list.limit'     => $list['limit'],
        ];
    }

    /** The page of the list that the user saw last, with its filter and sorting. Otherwise the first page. */
    private function getLastList(string $page, $config): array
    {
        return (array) $this->app->getUserState('com_uddeim.list.' . $page, []) + [
            'filter_user' => 0, 'filter_unread' => 0, 'filter_flagged' => 0, 'filter_kind' => \uddeIMgetInboxKind(),
            'sort_mode' => 0, 'limit' => (int) $config->perpage, 'limitstart' => 0,
        ];
    }

    /** The part of an address that opens the list at the page that the user saw last. */
    private function getLastListQuery(string $page, $config): string
    {
        $list  = $this->getLastList($page, $config);
        $limit = $list['limit'] !== (int) $config->perpage ? $list['limit'] : 0;

        unset($list['limit']);

        return \uddeIMmailboxListQuery(($page === 'inbox' ? [] : ['filter_kind' => null]) + ['limit' => $limit] + $list);
    }

    /** The view of a list of messages, with its model. */
    private function createListView(string $name, int $userId, int $itemId, $config, array $state)
    {
        $model = $this->getModel($name, 'Site', ['ignore_request' => true]);
        $model->setState('user.id', $userId);
        foreach ($state as $key => $value) {
            $model->setState($key, $value);
        }

        $view = $this->createMailboxView($name, $userId, $itemId, $config);
        $view->setModel($model, true);
        $view->cryptpass = \uddeIMinputString($this->input->post, 'cryptpass');

        return $view;
    }

    /** One received or sent message, or the form to forward it. */
    private function showMessage(int $userId, int $itemId, $config, string $task): void
    {
        $forward = in_array($task, ['forward', 'forwardoutbox'], true);
        $sent = in_array($task, ['showout', 'forwardoutbox'], true);

        $model = $this->getModel('Message', 'Site', ['ignore_request' => true]);
        $model->setState('user.id', $userId);
        $model->setState('message.id', (int) $this->input->getInt('messageid'));
        $model->setState('message.sent', $sent);

        if (!$model->getItem($config)) {
            \uddeIMshowNoMessageAccess($itemId);

            return;
        }

        $view = $this->createMailboxView('Message', $userId, $itemId, $config);
        $view->setModel($model, true);
        $view->cryptpass = \uddeIMinputString($this->input->post, 'cryptpass');
        $view->forward = $forward;
        $view->display();
    }

    /** Asks for the reason, before a message is reported. */
    private function showReportForm(int $userId, int $itemId, $config): void
    {
        $messages = $config->reportspam
            ? \uddeIMselectInboxMessage($userId, (int) $this->input->getInt('messageid'), $config) : [];

        if (!$messages) {
            \uddeIMshowNoMessageAccess($itemId);

            return;
        }

        $view = $this->createMailboxView('Report', $userId, $itemId, $config);
        $view->message = $messages[0];
        $view->returnQuery = $this->getReportReturnQuery();
        $view->display();
    }

    /** The page with the reported message: in a conversation, or in the inbox. */
    private function getReportReturnQuery(): string
    {
        $query = \uddeIMinputString($this->input, 'ret') === 'postboxuser' ? '&ret=postboxuser' : '';

        foreach (['recip', 'limit', 'limitstart'] as $name) {
            $value = (int) $this->input->getInt($name);
            $query .= $value ? '&' . $name . '=' . $value : '';
        }

        return $query;
    }

    private function createMailboxView(string $name, int $userId, int $itemId, $config)
    {
        $view = $this->getView($name, 'Html', 'Site');
        $view->config = $config;
        $view->userId = $userId;
        $view->itemId = $itemId;
        $view->listFactory = fn (string $page) => $this->createListView(
            ucfirst($page), $userId, $itemId, $config, $this->getModelState($this->getLastList($page, $config))
        );
        $view->listQuery = fn (string $page): string => $this->getLastListQuery($page, $config);

        return $view;
    }

    /**
     * Keep the search in the session until the user clears it, and show the list
     * with a normal page request. The search term never becomes part of an address.
     */
    private function storeSearch(string $task, int $itemId, $config): void
    {
        \uddeIMrequireFormToken($itemId);

        $post = $this->input->post;
        $term = $post->exists('searchclear') ? '' : MessageSearch::cleanTerm(\uddeIMinputMessage($post, 'searchterm'));

        if ($term !== '' && mb_strlen($term) < MessageSearch::MIN_LENGTH) {
            $this->app->getLanguage()->load('com_uddeim', JPATH_SITE . '/components/com_uddeim');
            $this->app->enqueueMessage(Text::sprintf('COM_UDDEIM_SEARCH_TOO_SHORT', MessageSearch::MIN_LENGTH), 'warning');
        } else {
            $this->app->setUserState('com_uddeim.search', $term);
        }

        $task = in_array($task, ['inbox', 'outbox', 'archive', 'postbox', 'postboxuser'], true) ? $task : 'inbox';
        $link = 'index.php?option=com_uddeim&task=' . $task . '&Itemid=' . $itemId
            . ($task === 'postboxuser' ? '&recip=' . $this->input->getInt('recip') : '')
            . \uddeIMmailboxListQuery(\uddeIMgetMailboxListState($this->input, $config));
        $this->setRedirect(Route::_($link, false));
    }

    /**
     * Send the posted message form: a normal message or a system message.
     * The fields are read as the legacy entry file did.
     */
    private function sendMessage(int $userId, int $itemId, $config, string $task): void
    {
        $post = $this->input->post;
        $message = \uddeIMinputMessage($post, 'pmessage');
        if (!$message && !empty($config->allowurltext)) {
            $message = \uddeIMinputMessage($this->input, 'pm');
        }

        $toId = (int) $post->getInt('to_id');
        $toName = \uddeIMinputString($post, 'to_name');
        $cryptpass = \uddeIMinputString($post, 'cryptpass');
        $toBeDeleted = (int) $post->getInt('tobedeleted', 0);
        $toBeDeletedSent = (int) $post->getInt('tobedeletedsent', 0);
        $forceEmbedded = (int) $post->getInt('forceembedded', 0);
        $messageId = (int) $this->input->getInt('messageid');

        if ($task === 'savesysgm') {
            $result = \uddeIMsaveSysgm(
                $userId, $toName, $toId, $message, $toBeDeleted, $toBeDeletedSent, $forceEmbedded, $itemId, $messageId,
                \uddeIMinputString($post, 'sysgm_sys'), \uddeIMinputString($post, 'sysgm_nonotify'),
                \uddeIMinputString($post, 'sysgm_universe'), $post->getInt('sysgm_validfor'),
                \uddeIMinputString($post, 'sysgm_really'), $cryptpass, $config
            );

            if ($result instanceof MessageForm) {
                $this->showMessageForm($result, $userId, $itemId, $config);
            } elseif ($result) {
                $view = $this->createMailboxView('SystemMessage', $userId, $itemId, $config);
                $view->data = $result;
                $view->display();
            }

            return;
        }

        $form = \uddeIMsaveMessage(
            $userId, $toName, $toId, $message, $toBeDeleted, $toBeDeletedSent, $forceEmbedded, $itemId, $messageId,
            (int) $post->getInt('copytome', 0), $config->addccline ? (int) $post->getInt('addccinfo', 0) : 0,
            \uddeIMinputString($post, 'sendeform_showallusers', ''), $cryptpass, \uddeIMgetPostedReturnUrl(), $config,
            (string) $this->findReference()?->toText($config)
        );

        if ($form) {
            $this->showMessageForm($form, $userId, $itemId, $config);
        }
    }

    private function renderWriteForm(int $userId, int $itemId, $config, string $task): void
    {
        $post = $this->input->post;
        $message = \uddeIMinputMessage($post, 'pmessage');
        if (!$message && !empty($config->allowurltext)) {
            $message = \uddeIMinputMessage($this->input, 'pm');
        }

        if ($task === 'sysgm') {
            \uddeIMrequireSystemMessageRight($itemId, $config);
            $this->showMessageForm(\uddeIMgetSystemForm($userId, $itemId, $message, 0, $config), $userId, $itemId, $config);

            return;
        }

        if ($task === 'new') {
            \uddeIMemit('onCompose', ['userid' => $userId]);
        }

        $form = new MessageForm($config, $userId, $itemId);
        $form->recipient = $this->getRecipientName($config);
        $form->text = $message;
        $form->messageId = $task === 'reply' ? (int) $this->input->getInt('messageid') : 0;
        $form->returnUrl = \uddeIMgetReturnUrl('com_pms');
        $this->showMessageForm($form, $userId, $itemId, $config, ['isNew' => true]);
    }

    /** Name of the recipient in the address of the page: a user id (recip) or a user name (runame). */
    private function getRecipientName($config): string
    {
        $userId = $this->input->getInt('recip');
        $userName = (string) \uddeIMinputString($this->input, 'runame');

        if ($userId) {
            return (string) \uddeIMgetRecipientNameFromID($userId, $config);
        }

        return $userName
            ? (string) (\uddeIMgetRecipientNameFromID(\uddeIMgetIDfromUsername($userName), $config) ?: $userName) : '';
    }

    /** The item that a new message is about, from the address of the page or from the form. */
    private function findReference(): ?MessageReference
    {
        return MessageReference::find($this->app, $this->input->getString('about', ''), \uddeIMinputQuote($this->input->post));
    }

    /** The page with the form to write a message. $values are other properties of the view. */
    private function showMessageForm(MessageForm $form, int $userId, int $itemId, $config, array $values = []): void
    {
        $form->about = $form->isReply || $form->isSystem ? null : $this->findReference();

        $view = $this->createMailboxView('Compose', $userId, $itemId, $config);
        $view->messageForm = $form;
        foreach ($values as $name => $value) {
            $view->$name = $value;
        }
        $view->display();
    }

    /**
     * The public frontend: write a message as a guest, send it, or the page after sending.
     * The address of the page contains the recipient. Guests cannot choose or look for one, so a page
     * without a recipient asks them to log in, and so does every page without the public frontend.
     * A menu item "Contact form" has its own recipient, see ContactPage.
     */
    private function renderGuestPage(array $context): void
    {
        $config = $context['config'];
        $task = \uddeIMinputString($this->input, 'task', '');
        $plugin = \uddeIMcheckPlugin('pfrontend');
        $contact = ContactPage::find($this->app);

        // The unread counter never shows the public form, and neither do the links in the e-mails to users.
        if (!$plugin || !$config->pubfrontend || \in_array($task, ['ajaxGetNewMessages', 'show', 'showpass', 'inbox', 'settings'], true)) {
            // A visitor who wants to contact somebody has no use for the request to log in.
            if ($contact && !$config->pubfrontend && \in_array($task, ['', 'publicsave'], true)) {
                $this->showContactClosed();

                return;
            }

            $this->showAccessError(\uddeIMcheckMailboxAccess($context['userid'], $config));

            return;
        }

        require_once $plugin;

        if (!\uddeIMcheckVersionPlugin('pfrontend')) {
            return;
        }

        $recipientId = 0;
        $userName = '';

        if ($contact && $task !== 'publicsent') {
            $contact = $contact->filter(fn (int $userId): bool => $this->canGetGuestMessages($userId, $config, true));
            // 0 when the visitor has not chosen yet
            $recipientId = $contact->getUserId($this->input->getCmd(ContactPage::FIELD, ''));

            if ($contact->isEmpty()) {
                $this->showContactClosed();

                return;
            }
        } elseif ($task !== 'publicsent') {
            [$recipientId, $isGiven, $userName] = $this->getGuestRecipient($config);

            // One text for every reason. Otherwise guests can find out which users exist.
            if (!$recipientId) {
                $this->showAccessError($isGiven ? _UDDEIM_NOPUBLICMSG : \uddeIMcheckMailboxAccess(0, $config));

                return;
            }
        }

        $config->templatedir = $config->templatedir ?: 'default';
        $post = $this->input->post;
        $itemId = $contact ? $contact->itemId : $this->getGuestItemid($config);
        $versionstring = $context['versionstring'];
        $withFrame = !$this->input->get('no_html', false);

        if ($withFrame) {
            \uddeIMstartPublicOutput($config, $versionstring);
        }

        if ($task === 'publicsent') {
            $view = $this->createMailboxView('GuestSent', 0, $itemId, $config);
            $view->contact = $contact;
            $view->display();
        } else {
            $form = new GuestForm($config, $itemId, $recipientId, $userName, $contact);
            $form->text = \uddeIMinputMessage($post, 'pmessage');
            if ($task === 'publicsave') {
                $this->sendGuestMessage($form, $recipientId, $itemId, $config);
            } else {
                $form->returnUrl = \uddeIMgetReturnUrl('com_pms');
            }
            $view = $this->createMailboxView('GuestCompose', 0, $itemId, $config);
            $view->guestForm = $form;
            $view->contact = $contact;
            $view->display();
        }

        if ($withFrame) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    private function getGuestItemid($config): int
    {
        $itemId = \uddeIMinputString($this->input, 'Itemid');

        if (!$itemId) {
            return (int) \uddeIMgetItemid($config);
        }

        return (int) ($config->overwriteitemid ? $config->useitemid : $itemId);
    }

    /**
     * The recipient in the address of the page: a user id (recip) or a user name (runame).
     *
     * @return array{0: int, 1: bool, 2: string} id of the user, 0 when this user cannot get messages from guests;
     *                                           is there a recipient in the address?; the user name in the address
     */
    private function getGuestRecipient($config): array
    {
        $userId = $this->input->getInt('recip');
        $userName = $userId ? '' : (string) \uddeIMinputString($this->input, 'runame');
        $isGiven = $userId || $userName !== '';

        if ($userName !== '') {
            $userId = (int) \uddeIMgetIDfromUsername($userName);
        }

        return [$this->canGetGuestMessages((int) $userId, $config) ? $userId : 0, $isGiven, $userName];
    }

    private function canGetGuestMessages(int $userId, $config, bool $isAssigned = false): bool
    {
        return $userId && \uddeIMcanGetGuestMessages($userId, $config, $isAssigned) && !\uddeIMisBanned($userId, $config);
    }

    /** Send the message and go to the next page. Returns only after a fault, then the form is shown again. */
    private function sendGuestMessage(GuestForm $form, int $recipientId, int $itemId, $config): void
    {
        $post = $this->input->post;
        $getText = static fn (string $name): string => is_string($text = \uddeIMinputString($post, $name)) ? $text : '';
        $form->senderName = $getText('from_name');
        $form->senderEmail = $getText('from_email');
        $form->checkRobot($getText('subject'), $getText('started'));

        // The page was open for too long. The form shows the message again.
        if (!\uddeIMhasFormToken()) {
            $form->error = GuestForm::EXPIRED;

            return;
        }

        // Only in a contact form where visitors choose the recipient.
        if (!$recipientId) {
            $form->error = GuestForm::BAD_RECIPIENT;

            return;
        }

        \uddeIMpublicSaveMessage($form, $recipientId, $itemId, $config);
    }

    public function settings(): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $userId = $context['userid'];
        $accessError = \uddeIMcheckMailboxAccess($userId, $config);

        if ($accessError !== null) {
            $this->showAccessError($accessError);

            return;
        }

        if (!\uddeIMloadPostbox($config)) {
            $config->enablepostbox = 0;
        }
        $config->templatedir = $config->templatedir ?: 'default';

        $itemId = \uddeIMresolveMailboxItemid($this->input, $config);
        $versionstring = $context['versionstring'];
        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        \uddeIMemit('onSettings', ['userid' => $userId]);
        $this->createMailboxView('Settings', $userId, $itemId, $config)->display();
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    public function showlists(): void
    {
        $this->renderUserLists(null);
    }

    public function createlists(): void
    {
        $this->renderUserLists(0);
    }

    public function editlists(): void
    {
        $this->renderUserLists($this->input->getInt('listid', 0));
    }

    /** The contact lists (null) or the form for one list (0 = a new list). */
    private function renderUserLists(?int $listId): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $userId = $context['userid'];
        $accessError = \uddeIMcheckMailboxAccess($userId, $config);

        if ($accessError !== null) {
            $this->showAccessError($accessError);

            return;
        }

        // Match the legacy menu and template setup for the list pages.
        if (!\uddeIMloadPostbox($config)) {
            $config->enablepostbox = 0;
        }
        if (!\uddeIMcheckPlugin('pfrontend')) {
            $config->pubfrontend = 0;
        }
        $config->templatedir = $config->templatedir ?: 'default';

        require_once \uddeIMgetPath('user') . '/userlists.php';

        $itemId = \uddeIMresolveMailboxItemid($this->input, $config);
        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $versionstring = $context['versionstring'];
        $model = $this->getModel('UserLists', 'Site', ['ignore_request' => true]);
        $model->setState('user.id', $userId);
        $model->setState('list.id', (int) $listId);
        if ($listId && !$model->getItem($config)) {
            \uddeJSEFredirect('index.php?option=com_uddeim&task=showlists&Itemid=' . $itemId, _UDDEIM_NOSUCHLIST, '', 'warning');
        }
        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        $model->setState('list.start', $limitStart);
        $model->setState('list.limit', $limit);
        $view = $this->createMailboxView($listId === null ? 'UserLists' : 'UserList', $userId, $itemId, $config);
        $view->setModel($model, true);
        if ($listId !== null) {
            $view->listsFactory = function () use ($model, $userId, $itemId, $config) {
                $lists = $this->createMailboxView('UserLists', $userId, $itemId, $config);
                $lists->setModel($model, true);

                return $lists;
            };
        }
        $view->display();
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    private function runMailboxAction(string $task): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $userId = $context['userid'];
        $accessError = \uddeIMcheckMailboxAccess($userId, $config);

        if ($accessError !== null) {
            $this->showAccessError($accessError);

            return;
        }

        $itemId = \uddeIMresolveMailboxItemid($this->input, $config);
        \uddeIMrequireFormToken($itemId);
        $post = $this->input->post;

        match ($task) {
            'saveemn' => \uddeIMsaveEMN(
                $userId, $itemId, $post->getInt('emailradio', 0), $post->getInt('emailreplycheck', 0), $config
            ),
            'saveresponderemn' => \uddeIMsaveAutoresponderEMN(
                $userId, $itemId, \uddeIMinputMessage($post, 'autorespondertext'),
                \uddeIMinputString($post, 'autorespondercheck', 0), $config
            ),
            'saveforwardemn' => \uddeIMsaveAutoforwardEMN(
                $userId, $itemId, $post->getInt('autoforwardid', 0), $post->getInt('autoforwardcheck', 0), $config
            ),
            'saveuseremn' => \uddeIMsaveUserEMN(
                $userId, $itemId, $post->getInt('popupcheck', 0), $post->getInt('publiccheck', 0), $config,
                $post->getInt('overviewcheck', -1)
            ),
            'saveforumnoticesemn' => \uddeIMsaveForumNoticesEMN(
                $userId, $itemId, $post->getInt('forumnoticescheck', 0),
                (array) $post->get('forumnoticekinds', [], 'array'), $config, $post->getInt('forumnoticesemail', -1)
            ),
            'savelistview' => $this->storeListView($userId, $itemId, $config),
            'blockuser' => \uddeIMblockUserUdde(
                $userId, $itemId, $this->input->getInt('recip'), \uddeIMinputString($this->input, 'ret'), $config
            ),
            'unblockuser' => \uddeIMunblockUserUdde(
                $userId, $itemId, $this->input->getInt('recip'), \uddeIMinputString($this->input, 'ret'), $config
            ),
            'markread', 'markunread', 'flag', 'unflag' => $this->updateMessageStatus(
                $userId, $itemId, $config, $context['versionstring'], $task
            ),
            'reportspam', 'unreportspam' => $this->updateSpamReport(
                $userId, $itemId, $config, $context['versionstring'], $task === 'reportspam'
            ),
            'restore' => $this->restoreTrashedMessage($userId, $itemId, $config),
            'archivemessage' => $this->updateMessageArchive($userId, $itemId, $config, true),
            'unarchive' => $this->updateMessageArchive($userId, $itemId, $config, false),
            'delete' => $this->trashMessageCopy($userId, $itemId, $config, false),
            'deletefromoutbox' => $this->trashMessageCopy($userId, $itemId, $config, true),
            'deletelists' => $this->deleteUserList($userId, $itemId, $config),
            'savelists' => $this->saveUserList($userId, $itemId, $config, $context['versionstring']),
        };
    }

    /** The view of the list that the user chose: beside the message, or over the full width. */
    private function storeListView(int $userId, int $itemId, $config): void
    {
        $post = $this->input->post;

        if (!\uddeIMexistsEMN($userId)) {
            \uddeIMinsertEMNdefaults($userId, $config);
        }

        \uddeIMupdateEMNlistview($userId, $post->getInt('listview') === 1 ? 1 : 0);

        // The page already shows the chosen view when it asks for JSON.
        if ($this->input->getString('format') === 'raw') {
            $this->app->getDocument()->setMimeEncoding('application/json');
            echo json_encode(['saved' => true]);

            return;
        }

        $page = $post->getCmd('page');
        $page = in_array($page, ['inbox', 'outbox', 'postbox', 'archive', 'trashcan'], true) ? $page : 'inbox';

        \uddeJSEFredirect('index.php?option=com_uddeim&task=' . $page . '&Itemid=' . $itemId . $this->getLastListQuery($page, $config));
    }

    private function updateMessageStatus(int $userId, int $itemId, $config, $versionstring, string $task): void
    {
        if (in_array($task, ['markread', 'markunread'], true)
            && \uddeIMinputString($this->input, 'ret') === 'postboxclick'
            && $this->input->getString('format') === 'raw'
        ) {
            $messageId = $this->input->getInt('messageid');
            \uddeIMupdateToread($userId, $messageId, (int) ($task === 'markread'));
            $this->app->getDocument()->setMimeEncoding('application/json');
            echo json_encode(['read' => \uddeIMgetReadStatus($userId, $messageId)]);

            return;
        }

        if (!\uddeIMloadPostbox($config)) {
            $config->enablepostbox = 0;
        }

        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $handler = match ($task) {
            'markread' => 'uddeIMmarkRead',
            'markunread' => 'uddeIMmarkUnread',
            'flag' => 'uddeIMmarkFlagged',
            'unflag' => 'uddeIMmarkUnflagged',
        };
        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        $handler(
            $userId, $this->input->getInt('messageid'), $limit, $limitStart, $itemId,
            $this->input->getInt('recip'), \uddeIMinputString($this->input, 'ret'), $config
        );
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    private function updateSpamReport(int $userId, int $itemId, $config, $versionstring, bool $report): void
    {
        $reason = trim($this->input->post->getString('reason', ''));

        // Without a reason, such as from an old link, ask for it first.
        if ($report && !isset(Reports::reasons($config)[$reason])) {
            $this->setRedirect(Route::_(
                'index.php?option=com_uddeim&task=report&Itemid=' . $itemId . '&messageid=' . (int) $this->input->getInt('messageid')
                    . $this->getReportReturnQuery(),
                false
            ));

            return;
        }

        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $handler = $report ? 'uddeIMreportSpam' : 'uddeIMunreportSpam';
        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        $handler(
            $userId, $itemId, $this->input->getInt('messageid'), $this->input->getInt('recip'),
            \uddeIMinputString($this->input, 'ret'), $limit, $limitStart, $config, $reason
        );
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    private function restoreTrashedMessage(int $userId, int $itemId, $config): void
    {
        require_once \uddeIMgetPath('user') . '/trashcan.php';

        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        \uddeIMrestoreMessage($userId, $this->input->getInt('messageid'), $limit, $limitStart, $itemId, $config);
    }

    private function updateMessageArchive(int $userId, int $itemId, $config, bool $archive): void
    {
        require_once \uddeIMgetPath('user') . '/archive.php';

        $messageId = $this->input->getInt('messageid');
        if ($archive) {
            $passphrase = \uddeIMinputString($this->input->post, 'cryptpass');
            \uddeIMarchiveMessage($userId, $itemId, $messageId, $passphrase, $config);

            return;
        }

        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $listQuery = \uddeIMmailboxListQuery(\uddeIMgetMailboxListState($this->input, $config));
        \uddeIMunarchiveMessage($userId, $messageId, $limit, $limitStart, $itemId, $config, $listQuery);
    }

    private function trashMessageCopy(int $userId, int $itemId, $config, bool $outbox): void
    {
        $sitePath = \uddeIMgetPath('user');
        $messageId = $this->input->getInt('messageid');
        $returnPage = \uddeIMinputString($this->input, 'ret');
        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $listQuery = \uddeIMmailboxListQuery(\uddeIMgetMailboxListState($this->input, $config));

        if ($outbox) {
            require_once $sitePath . '/outbox.php';
            \uddeIMdeleteMessageOutbox($userId, $messageId, $limit, $limitStart, $itemId, $returnPage, $config, $listQuery);

            return;
        }

        require_once $sitePath . '/inbox.php';
        \uddeIMdeleteMessageInbox($userId, $messageId, $limit, $limitStart, $itemId, $returnPage, $config, $listQuery);
    }

    private function trashSelectedMessages(int $userId, int $itemId, $config, string $task): void
    {
        [$source, $handler] = match ($task) {
            'muldelete' => ['inbox.php', 'uddeIMdeleteInbox'],
            'outboxmuldelete' => ['outbox.php', 'uddeIMdeleteOutbox'],
            'archivetrash' => ['archive.php', 'uddeIMarchiveTrash'],
        };
        require_once \uddeIMgetPath('user') . '/' . $source;

        $selection = \uddeIMinputString($this->input->post, 'arcmes');
        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        $listQuery = \uddeIMmailboxListQuery(\uddeIMgetMailboxListState($this->input, $config));
        $handler($userId, $itemId, $selection, $limit, $limitStart, $config, $listQuery);
    }

    private function trashPostboxMessages(int $userId, int $itemId, $config, string $task): void
    {
        $recipient = $this->input->getInt('recip');
        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);

        match ($task) {
            'postboxdeleteinbox', 'postboxdeleteoutbox' => \uddeIMdeleteMessagePostbox(
                $userId, $this->input->getInt('messageid'), $recipient,
                $task === 'postboxdeleteinbox' ? 'inbox' : 'outbox', $limit, $limitStart, $itemId, $config
            ),
            'deletealluser' => \uddeIMdeletePostboxUser($userId, $recipient, $limit, $limitStart, $itemId, $config),
        };
    }

    private function deleteUserList(int $userId, int $itemId, $config): void
    {
        require_once \uddeIMgetPath('user') . '/userlists.php';

        [$limit, $limitStart] = \uddeIMgetMailboxPageLimits($this->input, $config);
        \uddeIMdeleteLists($userId, $itemId, $this->input->getInt('listid', 0), $limit, $limitStart, $config);
    }

    private function saveUserList(int $userId, int $itemId, $config, $versionstring): void
    {
        require_once \uddeIMgetPath('user') . '/userlists.php';

        $renderedFrontend = \uddeIMstartFrontendOutput($this->input, $config, $versionstring);
        \uddeIMsaveLists(
            $userId,
            $itemId,
            $this->input->getInt('listid', 0),
            \uddeIMinputString($this->input, 'listname'),
            \uddeIMinputMessage($this->input, 'listdesc'),
            $this->input->post->getString('listids', ''),
            $this->input->getInt('listglobal', 0),
            $config
        );
        if ($renderedFrontend) {
            \uddeIMendFrontendOutput($versionstring);
        }
    }

    /** The uddeIM template for this page. A plugin can choose another one than the setting. */
    private function getStyle(string $style): string
    {
        $event = $this->app->getDispatcher()->dispatch('onUddeimGetStyle', new Event('onUddeimGetStyle', ['style' => $style]));
        $chosen = (string) $event->getArgument('style');

        return preg_match('/\A[A-Za-z0-9_-]+\z/', $chosen) && is_dir(JPATH_SITE . '/components/com_uddeim/templates/' . $chosen) ? $chosen : $style;
    }

    private function loadLegacyContext(): array
    {
        global $versionstring;

        $userPath = JPATH_SITE . '/components/com_uddeim';

        require_once $userPath . '/uddeimlib50.php';

        $adminPath = \uddeIMgetPath('admin');
        $userPath = \uddeIMgetPath('user');

        require_once $adminPath . '/admin.shared.php';
        require_once $userPath . '/bbparser.php';
        require_once $userPath . '/includes.php';
        require_once $userPath . '/includes.db.php';
        require_once $userPath . '/crypt.class.php';
        require_once $userPath . '/getpiclink.php';
        require_once $userPath . '/send.php';
        require $adminPath . '/config.class.php';

        $config = new \uddeimconfigclass();
        $userId = \uddeIMgetUserID();
        $userGroup = \uddeIMgetGID($userId);
        $config->userid = $userId;
        $config->usergid = $userGroup;
        $config->cbitemid = \uddeIMinitGetPicLink($config);

        \uddeIMcheckConfig($userPath, $adminPath, $config);
        \uddeIMloadLanguage($adminPath, $config);
        $config->flags = 0;
        $config->templatedir = $this->getStyle((string) $config->templatedir);

        return [
            'config' => $config,
            'userid' => $userId,
            'versionstring' => $versionstring,
        ];
    }
}
