<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The link to the inbox in the user menu of Kunena. Kunena writes "New Private Messages: 2" as the text of a button. That needs
 * two lines, and a button centres them. Here the text becomes short, starts on the left like the other links, and the number is a badge.
 */
final class InboxLink
{
    /** The link in the layout widget/login/logout of Kunena 6.4, 7 and 8. */
    private const LINK = '~(<div id="mail">\s*<a\b[^>]*\bclass="btn btn-link)("[^>]*>)(.*?)(?=</a>)~s';

    /** If a later Kunena writes the link in another way, nothing is found and the link stays as Kunena made it. */
    public static function tidy(string $html): string
    {
        return preg_replace_callback(
            self::LINK,
            // The menu of Kunena 6.4 and 7 is narrow. Without the space on the right, the badge fits on the line.
            static fn (array $link): string => $link[1] . ' text-start pe-0' . $link[2] . self::useBadge($link[3]),
            $html
        ) ?? $html;
    }

    private static function useBadge(string $content): string
    {
        // "New Private Messages: %s" in the language of the page. The attributes of Kunena 8 have the same text with %d.
        $text = str_replace('%s', '(\d+)', preg_quote(Text::_('COM_KUNENA_PMS_INBOX_NEW'), '~'));

        return preg_replace_callback(
            '~' . $text . '~u',
            // With a hard space, a long text in another language does not leave the badge alone on the second line.
            static fn (array $found): string => isset($found[1])
                ? Text::_('COM_KUNENA_PMS_INBOX') . '&nbsp;<span class="badge rounded-pill bg-primary">' . $found[1] . '</span>'
                : $found[0],
            $content
        ) ?? $content;
    }
}
