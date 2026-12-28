<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Helper\StatisticsChoice;

/** Keeps what an administrator wants to see on the page Statistics: POST only, with a token, for users with core.manage. */
class StatisticsController extends BaseController
{
    public function choose(): void
    {
        $this->checkToken();
        $user = $this->app->getIdentity();

        if (!$user->authorise('core.manage', 'com_uddeim')) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $post   = $this->input->post;
        $userId = (int) $user->id;

        if ($post->getBool('standard')) {
            StatisticsChoice::reset($userId);
        } else {
            (new StatisticsChoice([
                'parts'  => $post->get('parts', [], 'array'),
                'period' => $post->getCmd('period', ''),
                'from'   => $post->getString('from', ''),
                'to'     => $post->getString('to', ''),
            ]))->save($userId);
        }

        // Keep the list of parts open, with the focus on what was clicked.
        $open = $post->getCmd('open', '');
        $this->setRedirect(ReturnUrl::keep('index.php?option=com_uddeim&view=statistics' . ($open === '' ? '' : '&open=' . $open)));
    }
}
