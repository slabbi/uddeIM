<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\UserList;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The form to make or change a contact list. */
class HtmlView extends MailboxHtmlView
{
    /** @var object the list: name, description, type (0-2) and userIds (comma-separated text) */
    public $item;

    /** @var bool the user is an administrator, who can share a list with other users */
    public $isAdmin = false;

    /** @var string[] users that can be added, user id => name */
    public $candidates = [];

    /** @var string[] members of the list, user id => name */
    public $members = [];

    /** @var int maximum number of members */
    public $maxMembers = 0;

    /** @var string text that the list is full or too long, can be empty */
    public $limitWarning = '';

    /** @var string text for the script, when the user adds too many members */
    public $limitText = '';

    /** @var string address the form is sent to */
    public $formAction = '';

    public function display($tpl = null)
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\UserListsModel $model */
        $model  = $this->getModel();
        $config = $this->config;
        $row    = $model->getItem($config);
        $ids    = $row ? array_values(array_filter(array_map('intval', explode(',', (string) $row->userids)))) : [];
        $limit  = _UDDEIM_LISTSLIMIT_1 . $config->maxonlists . ')';

        $this->menu = $this->capture('uddeIMprintMenu', $this->userId, 'none', $this->itemId, $config);
        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/uddeimtools.js');

        $this->item = (object) [
            'name'        => $this->escapeText($row->name ?? ''),
            'description' => $this->escapeText($row->description ?? ''),
            'type'        => (int) ($row->global ?? 0),
            'userIds'     => implode(',', $ids),
        ];
        $this->isAdmin    = $this->isAdministrator();
        $this->candidates = $this->prepareNames($model->getCandidates($ids, $config));
        $this->members    = $this->prepareNames($model->getMembers($ids, $config));
        $this->maxMembers = (int) $config->maxonlists;
        $this->limitText  = $this->escapeText($limit);
        $this->formAction = $this->link('savelists', '&listid=' . (int) $model->getState('list.id'));

        if (count($ids) > $this->maxMembers) {
            $this->limitWarning = _UDDEIM_LISTSLIMIT_3 . $this->maxMembers . '!' . _UDDEIM_LISTSLIMIT_NOSAVE;
        } elseif (count($ids) === $this->maxMembers) {
            $this->limitWarning = $limit;
        }

        $this->footer = \uddeIMcontentBottomborder(
            $this->userId, $this->itemId, 'userlist', _UDDEIM_LISTSLIMIT_2 . ' ' . $config->maxonlists, $config
        );

        parent::display($tpl);
    }

    private function prepareNames(array $users): array
    {
        $names = [];

        foreach ($users as $user) {
            $names[(int) $user->id] = $this->escapeText($user->displayname);
        }

        return $names;
    }
}
