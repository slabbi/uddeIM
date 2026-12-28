<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Event\Event;

/**
 * The extension where a user wrote a message, for example a chat window. The message keeps its short name. The extension
 * gives the text for the user, see the event onUddeimGetOrigin in DEVELOPER/API.md.
 */
final class MessageOrigin
{
    /** @var array<string, string> */
    private static array $labels = [];

    /** Plain text, or empty when no extension knows this name. */
    public static function getLabel(string $origin): string
    {
        if ($origin === '') {
            return '';
        }

        return self::$labels[$origin] ??= trim(strip_tags((string) Factory::getApplication()->getDispatcher()->dispatch(
            'onUddeimGetOrigin',
            new Event('onUddeimGetOrigin', ['origin' => $origin, 'label' => ''])
        )->getArgument('label')));
    }
}
