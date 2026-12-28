<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The choices of a user in words. */
final class UserSettingsText
{
    /** When a user gets an e-mail about a new message: stored value => language key. */
    public const NOTIFICATIONS = [
        0  => 'COM_UDDEIM_ADM_USERSET_NONOTIFICATION',
        1  => 'COM_UDDEIM_ADM_USERSET_ALWAYS',
        2  => 'COM_UDDEIM_ADM_USERSET_WHENOFFLINE',
        10 => 'COM_UDDEIM_ADM_USERSET_ALWAYSEXCEPT',
        20 => 'COM_UDDEIM_ADM_USERSET_WHENOFFLINEEXCEPT',
    ];

    public static function notification($value): string
    {
        return Text::_(self::NOTIFICATIONS[(int) $value] ?? 'COM_UDDEIM_ADM_USERSET_UNKNOWN');
    }
}
