<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service\Overview;

defined('_JEXEC') or die;

/**
 * The blocks of the page "My overview" and their number of lines, 0 for a block that is off.
 * The administrator sets where everybody starts. Users can have their own choice, stored as "messages=5,notices=0".
 */
final class Blocks
{
    public const NAMES = ['messages', 'notices', 'flagged', 'forum', 'connections'];

    public const LINES = [3, 5, 10];

    /** This block is always on, so that the page is never empty. */
    public const ALWAYS = 'messages';

    private const NORMAL = 5;

    /** @return array<string, int> block => lines, from the settings of the administrator */
    public static function getDefaults(object $config): array
    {
        $blocks = [];

        foreach (self::NAMES as $name) {
            $blocks[$name] = self::check($name, $config->{'overview' . $name} ?? null) ?? self::NORMAL;
        }

        return $blocks;
    }

    /**
     * @param ?string $stored Choice of the user. Blocks that are not in it have the setting of the administrator
     *
     * @return array<string, int> block => lines
     */
    public static function get(object $config, ?string $stored): array
    {
        return array_merge(self::getDefaults($config), $config->overviewchoice ? self::parse($stored) : []);
    }

    /**
     * The choice of the user after the form on the page.
     *
     * @param array   $lines  Block => lines, only for the blocks that were in the form
     * @param array   $shown  Block => 1 for the blocks that are on
     * @param ?string $stored Earlier choice, kept for blocks that were not in the form
     */
    public static function fromForm(array $lines, array $shown, ?string $stored): string
    {
        $blocks = self::parse($stored);

        foreach (self::NAMES as $name) {
            if (isset($lines[$name])) {
                $isOn  = $name === self::ALWAYS || !empty($shown[$name]);
                $value = self::check($name, $isOn ? $lines[$name] : 0);

                if ($value !== null) {
                    $blocks[$name] = $value;
                }
            }
        }

        return implode(',', array_map(static fn (string $name, int $value): string => $name . '=' . $value, array_keys($blocks), $blocks));
    }

    /** @return array<string, int> */
    private static function parse(?string $stored): array
    {
        $blocks = [];

        foreach (explode(',', (string) $stored) as $part) {
            [$name, $value] = explode('=', $part, 2) + [1 => null];
            $value          = self::check($name, $value);

            if ($value !== null) {
                $blocks[$name] = $value;
            }
        }

        return $blocks;
    }

    /** The number of lines, or null when this value is not possible. */
    private static function check(string $name, mixed $value): ?int
    {
        if (!\in_array($name, self::NAMES, true) || !is_numeric($value)) {
            return null;
        }

        $value = (int) $value;

        return \in_array($value, self::LINES, true) || ($value === 0 && $name !== self::ALWAYS) ? $value : null;
    }
}
