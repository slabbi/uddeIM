<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Site\Service\CaptchaImage;
use Uddeim\Component\Uddeim\Site\Service\PageCache;

class CaptchaController extends BaseController
{
    public function image(): void
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/config.class.php';

        $config = new \uddeimconfigclass();
        $app = Factory::getApplication();
        $session = $app->getSession();

        // The page made the code already. Only the button for a new code replaces it.
        if ($this->input->getBool('renew')) {
            CaptchaImage::renew($session, (int) $config->captchalen);
        } else {
            CaptchaImage::prepare($session, (int) $config->captchalen);
        }

        $captcha = new CaptchaImage(
            $session,
            JPATH_SITE . '/components/com_uddeim/fonts/ShareTechMono-Regular.ttf'
        );

        // The code is in the session of one guest. Another guest must not get the same image.
        PageCache::exclude();
        $app->allowCache(false);
        $app->getDocument()->setMimeEncoding('text/plain');
        echo $captcha->draw();
    }
}
