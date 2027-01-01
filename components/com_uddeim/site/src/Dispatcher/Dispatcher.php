<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\ContactPage;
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
            $this->prepareDocument();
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

    /** The title, description and robots setting of the menu item or the Global Configuration, as in the components of Joomla. */
    private function prepareDocument(): void
    {
        $document = $this->app->getDocument();

        // Feeds, downloads and other answers without a page have no place for a robots tag.
        if (!$document instanceof HtmlDocument) {
            $this->app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);

            return;
        }

        $params = $this->app->getParams();
        $title = (string) $params->get('page_title', '');
        $site = $this->app->get('sitename');
        $position = (int) $this->app->get('sitename_pagetitles', 0);

        if ($title === '') {
            $title = $site;
        } elseif ($position === 1) {
            $title = Text::sprintf('JPAGETITLE', $site, $title);
        } elseif ($position === 2) {
            $title = Text::sprintf('JPAGETITLE', $title, $site);
        }

        $document->setTitle($title);

        if ($params->get('menu-meta_description')) {
            $document->setDescription($params->get('menu-meta_description'));
        }

        $robots = $this->isPageOfMenuItem() ? $params->get('robots') : 'noindex, nofollow';

        if ($robots) {
            $document->setMetaData('robots', $robots);
        }
    }

    /** Not a form for one member, a message or another page that only exists as a link: search engines have no use for those. */
    private function isPageOfMenuItem(): bool
    {
        $menu = $this->app->getMenu()->getActive();
        $query = $menu && $menu->component === 'com_uddeim' ? $menu->query : [];

        foreach (['task', 'recip', 'runame'] as $name) {
            if ($this->input->exists($name) && $this->input->getString($name) !== (string) ($query[$name] ?? '')) {
                return false;
            }
        }

        return true;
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
                    } elseif ($selection == 9) {
                        $mailboxAction = 'overview';
                    }
                } elseif (is_string($view) && trim($view) === 'contact' && ContactPage::find($this->app)) {
                    $mailboxAction = 'contact';
                }
            }

            if (in_array($mailboxAction, ['', 'contact', 'settings', 'showlists', 'help', 'overview', 'trashcan', 'archive', 'inbox', 'outbox', 'postbox', 'postboxuser', 'show', 'showpass', 'forward', 'forwardpass', 'showout', 'showoutpass', 'forwardoutbox', 'forwardoutboxpass', 'recall', 'recallpass', 'report', 'muldelete', 'outboxmuldelete', 'archivetrash', 'archivedownload', 'download', 'mulpostboxdelete', 'muldeletealluser', 'deletelistsmultiple', 'postboxdeleteinbox', 'postboxdeleteoutbox', 'deletealluser', 'new', 'reply', 'sysgm', 'save', 'savesysgm', 'prune', 'fileprune'], true)) {
                // Keep the original request task for Joomla's page rendering.
                $this->checkAccess();
                $controller = $this->getController('display', '', ['option' => $this->option]);
                $controller->execute($mailboxAction === '' ? 'defaultMailbox' : $mailboxAction);
                $controller->redirect();

                return;
            }

            if (in_array($mailboxAction, [
                'saveemn', 'saveresponderemn', 'saveforwardemn', 'saveuseremn', 'saveforumnoticesemn', 'savelistview',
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

        if (in_array($this->input->getCmd('task', ''), ['captcha.image', 'rss', 'quickmessage.send', 'quickmessage.emoji', 'overview.answer', 'overview.save'], true)) {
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
