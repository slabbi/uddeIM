<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * One-time conversion of historical setting values that the native settings
 * form cannot show (for example a yes/no setting stored as 2).
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class UddeimConfigValueNormalizer
{
    /** Yes/no settings. The site reads them as "non-zero means on". */
    public const BINARY = [
        'ReadMessagesLifespanNote', 'SentMessagesLifespanNote', 'TrashLifespanNote', 'UnreadMessagesLifespanNote',
        'actionicons', 'addccline', 'allowarchive', 'allowcopytome', 'allowflagged', 'allowforwards',
        'allowmultiplerecipients', 'allowmultipleuser', 'allowpopup', 'allowsmile', 'allowurltext', 'animated',
        'animatedex', 'blockalert', 'blocksystem', 'bottomlineicons', 'checkbanned',
        'dontsefmsglink', 'enabledownload', 'enablereply', 'enablesearch', 'enablesort', 'encodeheader', 'inboxlimit',
        'longwaitingemail', 'overwriteitemid', 'popupdefault', 'postboxavatars', 'pubemail', 'pubreplies',
        'pubsearchinstring', 'pubuseautocomplete', 'replytext', 'replytruncate', 'restrictrem', 'searchinstring',
        'showgroups', 'showhelp', 'showinboxlimit', 'showlistattachment',
        'showmenucount', 'showonline', 'showoverview', 'showtextcounter', 'stime', 'trashoriginal', 'trashoriginalsent',
        'unblockCBconnections', 'unprotectdownloads', 'useautocomplete', 'attachmentuploader',
    ];

    /** Choices with more than two values: the nearest offered value is used. */
    public const RANGE = ['restrictcon' => [0, 3], 'maxattachments' => [1, 3]];

    /**
     * Choices for forums that do not run on Joomla 5: Kunena before version 6 becomes "Kunena 6.0+",
     * FireBoard and Ninjaboard are turned off.
     */
    public const INTEGRATIONS = ['showcblink', 'showcbpic', 'showmenulink'];
    public const OLD_INTEGRATIONS = [2 => 0, 5 => 16, 9 => 16, 10 => 0, 11 => 16, 12 => 16, 15 => 16];

    /** Numbers: same bounds as ConfigFieldPolicy.json, which the settings save already applies. */
    public const NUMERIC = [
        'ReadMessagesLifespan', 'SentMessagesLifespan', 'TrashLifespan', 'UnreadMessagesLifespan', 'avatarh',
        'avatarw', 'captchalen', 'cols', 'firstwordsinbox', 'maxarchive', 'maxonlists', 'maxrecipients',
        'maxsizeattachment', 'perpage', 'rows', 'rsslimit', 'timedelay', 'timezone', 'useitemid', 'waitdays', 'width',
    ];

    /**
     * Return the converted settings and the list of changes (name => [old, new]).
     * Values that are already valid are returned unchanged, with their exact type.
     */
    public static function normalize(array $values, array $policy, array $defaults): array
    {
        $changes = [];
        foreach (self::BINARY as $name) {
            if (!array_key_exists($name, $values)) continue;
            $old = $values[$name];
            if (is_scalar($old) && in_array((string) $old, ['0', '1'], true)) continue;
            if (is_numeric($old)) {
                // popupdefault is compared with > 0 on the site; everything else is read as true/false.
                $new = $name === 'popupdefault' ? ((float) $old > 0 ? 1 : 0) : ((float) $old != 0 ? 1 : 0);
            } else {
                $new = ($old === null || $old === '' || $old === false) ? 0 : 1;
            }
            $changes[$name] = [$old, $new];
        }
        foreach (self::RANGE as $name => [$min, $max]) {
            if (!array_key_exists($name, $values)) continue;
            $old = $values[$name];
            if (is_scalar($old) && in_array((string) $old, array_map('strval', range($min, $max)), true)) continue;
            $new = is_numeric($old) ? (int) round((float) $old) : (int) $defaults[$name];
            $changes[$name] = [$old, max($min, min($max, $new))];
        }
        foreach (self::INTEGRATIONS as $name) {
            $old = $values[$name] ?? 0;
            if (!is_numeric($old) || !isset(self::OLD_INTEGRATIONS[(int) $old])) continue;
            $changes[$name] = [$old, self::OLD_INTEGRATIONS[(int) $old]];
        }
        foreach (self::NUMERIC as $name) {
            if (!array_key_exists($name, $values) || !isset($policy[$name])) continue;
            $rule = $policy[$name];
            $old = $values[$name];
            if (self::validNumber($old, $rule)) continue;
            $changes[$name] = [$old, self::number($old, $rule, $defaults[$name])];
        }
        foreach ($changes as $name => [, $new]) $values[$name] = $new;
        return [$values, $changes];
    }

    /** Same check the settings page used to decide between the native row and the old row. */
    private static function validNumber(mixed $value, array $rule): bool
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) return false;
        $text = (string) $value;
        $pattern = $rule['kind'] === 'decimal' ? '/^-?(0|[1-9][0-9]*)(?:\.[0-9]{1,6})?$/D' : '/^-?(0|[1-9][0-9]*)$/D';
        if (!preg_match($pattern, $text)) return false;
        $number = (float) $text;
        return !(isset($rule['min']) && $number < $rule['min']) && !(isset($rule['max']) && $number > $rule['max']);
    }

    private static function number(mixed $value, array $rule, int|float $default): int|float
    {
        $number = (is_int($value) || is_float($value) || (is_string($value) && is_numeric(trim($value)))) ? (float) (is_string($value) ? trim($value) : $value) : (float) $default;
        if (!is_finite($number)) $number = (float) $default;
        $number = $rule['kind'] === 'decimal' ? round($number, 6) : round($number);
        if (isset($rule['min'])) $number = max((float) $rule['min'], $number);
        if (isset($rule['max'])) $number = min((float) $rule['max'], $number);
        return floor($number) === $number && abs($number) < PHP_INT_MAX ? (int) $number : $number;
    }

    /** Short, safe text for the install message. */
    public static function describe(array $changes): string
    {
        $parts = [];
        foreach ($changes as $name => [$old, $new]) {
            $shown = is_scalar($old) ? (string) $old : ($old === null ? 'empty' : gettype($old));
            if (is_bool($old)) $shown = $old ? 'true' : 'false';
            if (strlen($shown) > 40) $shown = substr($shown, 0, 40) . '...';
            $parts[] = $name . ': ' . ($shown === '' ? 'empty' : $shown) . ' -> ' . $new;
        }
        return htmlspecialchars(implode(', ', $parts), ENT_QUOTES, 'UTF-8');
    }
}
