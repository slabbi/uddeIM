<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Actions of the Message Control Center: deliver or delete the selected
 * held messages. Moved from the legacy code (admin.mcp.php).
 */
class McpController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=mcp';

    /** Release the selected messages to their recipients. */
    public function deliver(): void
    {
        $ids = $this->selectedMessages();

        if ($ids) {
            $legacy  = LegacyBootstrap::load();
            $senders = Actions::sendersOfMessages($ids);
            $count   = $this->getModel('Mcp', 'Administrator', ['ignore_request' => true])->deliver($ids, $legacy['config']);
            $this->setMessage(Text::sprintf('COM_UDDEIM_MCP_N_DELIVERED', $count));

            if ($count) {
                Actions::tell('messages.deliver', $senders, ['number' => $count]);
            }
        }
    }

    /** Delete the selected messages from the database. */
    public function delete(): void
    {
        $ids = $this->selectedMessages();

        if ($ids) {
            $senders = Actions::sendersOfMessages($ids);
            $count   = $this->getModel('Mcp', 'Administrator', ['ignore_request' => true])->delete($ids);
            $this->setMessage(Text::sprintf('COM_UDDEIM_MCP_N_DELETED', $count));

            if ($count) {
                Actions::tell('messages.delete', $senders, ['number' => $count]);
            }
        }
    }

    /**
     * Checks shared by both actions: POST with a valid token, core.manage, and
     * every posted id is a message that is still held for moderation.
     *
     * @return int[]
     */
    private function selectedMessages(): array
    {
        $this->setRedirect(ReturnUrl::keep(self::LIST_URL));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $posted = (array) $this->input->post->get('cid', [], 'array');
        $ids    = $this->getModel('Mcp', 'Administrator', ['ignore_request' => true])->heldIds($posted);

        if (!$posted || \count($ids) !== \count(array_unique(array_map('intval', $posted)))) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return [];
        }

        return $ids;
    }
}
