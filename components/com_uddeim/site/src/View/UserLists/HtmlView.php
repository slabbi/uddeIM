<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\UserLists;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The contact lists of the user. */
class HtmlView extends MailboxHtmlView
{
    /** @var bool contact lists are available for this user */
    public $enabled = false;

    /** @var bool the user is an administrator, who also sees the type of a list and the lists others share */
    public $isAdmin = false;

    /** @var object[] lists on this page, see prepareItem() for the values */
    public $items = [];

    /** @var string address the list is sent to */
    public $formAction = '';

    /** @var string address that deletes the checked lists */
    public $deleteUrl = '';

    /** @var string address of the page for a new list */
    public $newUrl = '';

    /** @var string HTML of the page numbers, empty for one page */
    public $pagination = '';

    /** @var string address that shows all lists on one page */
    public $showAllUrl = '';

    public function display($tpl = null)
    {
        $this->menu = $this->renderMenu('lists');
        $this->prepareContent();
        $this->footer = $this->renderFooter();

        parent::display($tpl);
    }

    /** The lists without the page around them, also for a style that shows them beside the form for one list. */
    public function prepareContent(): void
    {
        $this->isAdmin = $this->isAdministrator();
        $this->enabled = $this->config->allowmultiplerecipients && $this->canUseLists();

        if ($this->enabled) {
            $this->prepareList();
        }
    }

    private function prepareList(): void
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\UserListsModel $model */
        $model  = $this->getModel();
        $config = $this->config;
        $total  = $model->getTotal($config);
        $limit  = $model->getLimit($config);
        $start  = $model->getStart($config);

        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/uddeimtools.js');

        foreach ($model->getItems($config) as $row) {
            $this->items[] = $this->prepareItem($row, '&limit=' . $limit . '&limitstart=' . $start);
        }

        $this->formAction = $this->link('listsfork');
        $this->deleteUrl  = $this->link('deletelistsmultiple', '&limitstart=0&limit=' . $limit);
        $this->newUrl     = $this->link('createlists');

        if ($total > $limit) {
            $links = (new \uddeIMmosPageNav($total, $start, $limit))->writePagesLinks(
                'index.php?option=com_uddeim&task=showlists&Itemid=' . $this->itemId
            );
            $this->pagination = \uddeIMarrowReplace($links, $config);
            $this->showAllUrl = $this->link('showlists', '&limitstart=0&limit=' . $total);
        }
    }

    /**
     * id, name, description, creator (only for a list of another user), members (number), type,
     * url and actions (edit, delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    private function prepareItem(object $row, string $pageQuery): object
    {
        $list = '&listid=' . $row->id;

        return (object) [
            'id'          => (int) $row->id,
            'name'        => $this->escapeText($row->name),
            'description' => $this->escapeText($row->description),
            'creator'     => $row->userid == $this->userId
                ? '' : $this->escapeText(\uddeIMgetNameFromID($row->userid, $this->config)),
            'members'     => $row->userids ? substr_count($row->userids, ',') + 1 : 0,
            'type'        => match ((int) $row->global) {
                0       => _UDDEIM_LISTGLOBAL_NORMAL,
                1       => _UDDEIM_LISTGLOBAL_GLOBAL,
                2       => _UDDEIM_LISTGLOBAL_RESTRICTED,
                default => '',
            },
            'url'         => $this->link('editlists', $list),
            'actions'     => [
                'edit'   => [
                    'url'   => $this->link('editlists', $list . $pageQuery),
                    'label' => _UDDEIM_EDITLINK,
                    'icon'  => 'edit.gif',
                ],
                'delete' => [
                    'url'   => $this->link('deletelists', $list . $pageQuery),
                    'label' => _UDDEIM_DELETELINK,
                    'icon'  => 'trash.gif',
                ],
            ],
        ];
    }
}
