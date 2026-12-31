<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service\Overview;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;

/**
 * Pictures of members, from the source that is selected in uddeIM. Without a source, those of Community Builder or else Kunena.
 */
final class Pictures
{
    /** Values of the setting "Show thumbnails" of uddeIM */
    private const COMMUNITY_BUILDER = 13;
    private const KUNENA            = 16;

    private object $config;

    private bool $isShown;

    public function __construct(object $config)
    {
        $this->config = clone $config;

        if (!$config->showcbpic && !$config->gravatar) {
            $this->config->showcbpic = match (true) {
                ComponentHelper::isEnabled('com_comprofiler') => self::COMMUNITY_BUILDER,
                ComponentHelper::isEnabled('com_kunena')      => self::KUNENA,
                default                                       => 0,
            };
        }

        $this->isShown = (bool) ($this->config->showcbpic || $this->config->gravatar);
    }

    /** Loads the pictures of a list together, if the source can do that. */
    public function prepare(array $ids): void
    {
        if ($this->isShown && $ids) {
            $this->load();
            \uddeIMpreloadPics($ids, $this->config);
        }
    }

    /** Address of the picture, or an empty string: the initial is clearer than a picture for "no picture". */
    public function get(int $id): string
    {
        if (!$this->isShown || $id < 1) {
            return '';
        }

        $this->load();
        $html = (string) \uddeIMgetPicOnly($id, $this->config, true);

        return preg_match('~<img\b[^>]*?\ssrc=(["\'])(.*?)\1~is', $html, $match) && !preg_match('~nophoto|noavatar|no_photo|pendphoto|svg/person~i', $match[2])
            ? html_entity_decode($match[2], ENT_QUOTES, 'UTF-8') : '';
    }

    private function load(): void
    {
        require_once JPATH_SITE . '/components/com_uddeim/getpiclink.php';
    }
}
