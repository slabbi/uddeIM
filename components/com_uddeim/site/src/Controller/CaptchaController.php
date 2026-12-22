<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Site\Service\CaptchaImage;

class CaptchaController extends BaseController
{
    public function image(): void
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/config.class.php';

        $config = new \uddeimconfigclass();
        $app = Factory::getApplication();
        $captcha = new CaptchaImage(
            $app->getSession(),
            JPATH_SITE . '/components/com_uddeim/fonts/ShareTechMono-Regular.ttf'
        );

        $app->getDocument()->setMimeEncoding('text/plain');
        echo $captcha->generate((int) $config->captchalen);
    }
}
