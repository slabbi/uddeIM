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
    /** @var array<string, array<string, string>> */
    private static array $texts = [];

    /** Plain text, or empty when no extension knows this name. */
    public static function getLabel(string $origin): string
    {
        return self::getTexts($origin)['label'];
    }

    /** One word for a small mark at the message, such as "Chat". Empty when the extension does not give it. */
    public static function getShortLabel(string $origin): string
    {
        return self::getTexts($origin)['short'];
    }

    private static function getTexts(string $origin): array
    {
        $texts = ['label' => '', 'short' => ''];

        if ($origin === '') {
            return $texts;
        }

        if (!isset(self::$texts[$origin])) {
            $event = Factory::getApplication()->getDispatcher()
                ->dispatch('onUddeimGetOrigin', new Event('onUddeimGetOrigin', ['origin' => $origin] + $texts));

            foreach ($texts as $name => $text) {
                self::$texts[$origin][$name] = trim(strip_tags((string) $event->getArgument($name)));
            }
        }

        return self::$texts[$origin];
    }
}
