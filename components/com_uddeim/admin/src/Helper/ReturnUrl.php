<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/**
 * The page that the Back button of an administrator page returns to.
 *
 * A link from one uddeIM page to another passes its own page in "return"
 * (base64, as in Joomla). Without it, for example from the menu or the
 * dashboard, Back goes to the dashboard.
 */
final class ReturnUrl
{
    private const DASHBOARD = 'index.php?option=com_uddeim';

    /** Only uddeIM administrator pages, never a task or another address. */
    private const ALLOWED = '#^index\.php\?option=com_uddeim&view=[a-z]+(&layout=[a-z]+)?(&userid=[0-9]+)?(&return=[A-Za-z0-9%]+)?$#D';

    /** Address of the Back button. */
    public static function back(): string
    {
        return self::current() ?: self::DASHBOARD;
    }

    /** Add the return page of this request to an address, so a page keeps it after an action. */
    public static function keep(string $url): string
    {
        $current = self::current();

        return $current === '' ? $url : self::from($url, $current);
    }

    /** Address of a page whose Back button returns to $page. */
    public static function from(string $url, string $page): string
    {
        return $url . '&return=' . rawurlencode(base64_encode($page));
    }

    /** The checked return page of this request, or '' when there is none. */
    private static function current(): string
    {
        $url = (string) base64_decode(Factory::getApplication()->getInput()->getBase64('return', ''), true);

        return preg_match(self::ALLOWED, $url) ? $url : '';
    }
}
