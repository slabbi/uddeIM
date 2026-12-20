<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

/**
 * Site dispatcher for uddeIM.
 *
 * Routes migrated tasks through Joomla MVC and keeps all remaining
 * requests on the legacy entry file. The component language is already
 * loaded by the parent constructor.
 */
class Dispatcher extends ComponentDispatcher
{
    public function dispatch()
    {
        // Guests may be routed to the public frontend by the legacy entry point.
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

            if (in_array($mailboxAction, ['', 'settings', 'showlists', 'help', 'trashcan', 'archive', 'inbox', 'outbox', 'postbox', 'postboxuser', 'show', 'showpass', 'forward', 'forwardpass', 'showout', 'showoutpass', 'forwardoutbox', 'forwardoutboxpass', 'recall', 'recallpass', 'muldelete', 'outboxmuldelete', 'archivetrash', 'archivedownload', 'mulpostboxdelete'], true)) {
                // Keep the original request task for Joomla's page rendering.
                $this->checkAccess();
                $controller = $this->getController('display', '', ['option' => $this->option]);
                $controller->execute($mailboxAction === '' ? 'defaultMailbox' : $mailboxAction);
                $controller->redirect();

                return;
            }

            $hasBulkSelection = false;
            if (in_array($mailboxAction, [
                'muldeletealluser',
                'deletelistsmultiple',
            ], true)) {
                $selection = $this->input->post->getString('arcmes');
                // The legacy page renders the message for an empty selection.
                $hasBulkSelection = is_array($selection) && $selection !== [];
            }

            if ($hasBulkSelection || in_array($mailboxAction, [
                'saveemn', 'saveresponderemn', 'saveforwardemn', 'saveuseremn',
                'blockuser', 'unblockuser', 'restore', 'archivemessage', 'unarchive',
                'markread', 'markunread', 'flag', 'unflag',
                'reportspam', 'unreportspam',
                'delete', 'deletefromoutbox',
                'postboxdeleteinbox', 'postboxdeleteoutbox', 'deletealluser', 'deletelists', 'savelists',
                'createlists', 'editlists',
            ], true)) {
                $this->input->set('task', $mailboxAction);
                $this->input->set('controller', 'display');
                parent::dispatch();

                return;
            }
        }

        $task = $this->input->getRaw('task');
        $attachmentDownload = $authenticated && in_array($task, ['downloadInbox', 'downloadOutbox'], true);

        // Keep the legacy page rendering for requests that ask for HTML.
        if (($task === 'ajaxGetNewMessages' || $attachmentDownload)
            && ($this->input->getBool('no_html') || $this->input->getString('format', 'html') === 'raw')
        ) {
            $this->input->set('controller', 'display');
            parent::dispatch();

            return;
        }

        if (in_array($this->input->getCmd('task', ''), ['captcha.image', 'rss'], true)) {
            parent::dispatch();

            return;
        }

        $path = JPATH_BASE . '/components/com_uddeim/uddeim.php';

        if (!is_file($path)) {
            throw new \Exception($this->app->getLanguage()->_('JLIB_APPLICATION_ERROR_COMPONENT_NOT_FOUND'), 404);
        }

        // Same isolated scope as LegacyComponentDispatcher: the legacy file's
        // top-level variables stay local to this closure.
        $loader = static function ($path) {
            require_once $path;
        };
        $loader($path);
    }
}
