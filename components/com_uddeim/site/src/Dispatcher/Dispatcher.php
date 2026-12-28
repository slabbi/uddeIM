<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * Site dispatcher for uddeIM.
 *
 * Routes every request through Joomla MVC. The component language is
 * already loaded by the parent constructor.
 */
class Dispatcher extends ComponentDispatcher
{
    public function dispatch()
    {
        $level = ob_get_level();

        try {
            $this->route();
        } catch (\Throwable $e) {
            // The debug mode of Joomla shows everything.
            if (JDEBUG) {
                throw $e;
            }

            // Leave out the part of the page that was ready already.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            if ($level) {
                ob_clean();
            }

            Fault::show($e);
        }
    }

    private function route(): void
    {
        $authenticated = (int) ($this->app->getIdentity()->id ?? 0) !== 0;
        $mailboxAction = $this->input->getString('task', '');
        if ($authenticated && is_string($mailboxAction)) {
            $mailboxAction = trim($mailboxAction);

            // Mailbox, Settings and Contacts menu items use the select view without a task.
            if (!$mailboxAction) {
                $view = $this->input->getString('view', '');
                if (is_string($view) && trim($view) === 'select') {
                    $selection = $this->input->getString('id', 0);
                    if ($selection == 1) {
                        $mailboxAction = 'inbox';
                    } elseif ($selection == 2) {
                        $mailboxAction = 'outbox';
                    } elseif ($selection == 3) {
                        $mailboxAction = 'trashcan';
                    } elseif ($selection == 4) {
                        $mailboxAction = 'archive';
                    } elseif ($selection == 5) {
                        $mailboxAction = 'settings';
                    } elseif ($selection == 6) {
                        $mailboxAction = 'showlists';
                    } elseif ($selection == 7 || $selection == 8) {
                        $mailboxAction = $selection == 7 ? 'new' : 'postbox';
                    }
                }
            }

            if (in_array($mailboxAction, ['', 'settings', 'showlists', 'help', 'trashcan', 'archive', 'inbox', 'outbox', 'postbox', 'postboxuser', 'show', 'showpass', 'forward', 'forwardpass', 'showout', 'showoutpass', 'forwardoutbox', 'forwardoutboxpass', 'recall', 'recallpass', 'report', 'muldelete', 'outboxmuldelete', 'archivetrash', 'archivedownload', 'mulpostboxdelete', 'muldeletealluser', 'deletelistsmultiple', 'postboxdeleteinbox', 'postboxdeleteoutbox', 'deletealluser', 'new', 'reply', 'sysgm', 'save', 'savesysgm', 'prune', 'fileprune'], true)) {
                // Keep the original request task for Joomla's page rendering.
                $this->checkAccess();
                $controller = $this->getController('display', '', ['option' => $this->option]);
                $controller->execute($mailboxAction === '' ? 'defaultMailbox' : $mailboxAction);
                $controller->redirect();

                return;
            }

            if (in_array($mailboxAction, [
                'saveemn', 'saveresponderemn', 'saveforwardemn', 'saveuseremn', 'saveforumnoticesemn',
                'blockuser', 'unblockuser', 'restore', 'archivemessage', 'unarchive',
                'markread', 'markunread', 'flag', 'unflag',
                'reportspam', 'unreportspam',
                'delete', 'deletefromoutbox',
                'deletelists', 'savelists',
                'createlists', 'editlists',
            ], true)) {
                $this->input->set('task', $mailboxAction);
                $this->input->set('controller', 'display');
                parent::dispatch();

                return;
            }
        }

        $task = $this->input->getRaw('task');
        $task = is_string($task) ? trim($task) : $task;

        if (in_array($task, ['ajaxGetNewMessages', 'autocomplete'], true) || ($authenticated && in_array($task, ['downloadInbox', 'downloadOutbox'], true))) {
            $this->input->set('controller', 'display');
            parent::dispatch();

            return;
        }

        if (in_array($this->input->getCmd('task', ''), ['captcha.image', 'rss', 'quickmessage.send', 'quickmessage.emoji'], true)) {
            parent::dispatch();

            return;
        }

        // Every other address: guests get the public frontend or the request to log in,
        // users get their default mailbox.
        $this->checkAccess();
        $controller = $this->getController('display', '', ['option' => $this->option]);
        $controller->execute($authenticated ? 'defaultMailbox' : 'guestPage');
        $controller->redirect();
    }
}
