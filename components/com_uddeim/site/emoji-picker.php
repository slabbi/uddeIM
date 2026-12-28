<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

/** uddeIM — native Unicode emoji picker. GPL-3.0-or-later; see uddeIM copyright notices. */
defined('_JEXEC') or die('Direct Access');

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class UddeimEmojiPicker
{
    /** Read-only readiness check, at most once per request. Never migrate from the frontend. */
    public static function ready(object $config): bool
    {
        if ((int)($config->allowemoji ?? 0) !== 1) return false;
        static $ready = null;
        if ($ready === null) {
            try {
                require_once uddeIMgetPath('admin') . '/UnicodeSchemaMigration.php';
                $ready = UddeimUnicodeSchemaMigration::inspect(Factory::getContainer()->get(DatabaseInterface::class)) === [];
            } catch (\Throwable $e) {
                $ready = false; // Optional UI must not interrupt the existing compose form.
            }
        }
        return $ready;
    }

    /** Load the script and the style of the picker. */
    public static function load(): void
    {
        $base = uddeIMgetPath('live_site') . '/components/com_uddeim/js/';
        uddeIMaddScript($base . 'emoji-picker.js');
        uddeIMaddCSS($base . 'emoji-picker.css');
    }

    public static function render(object $config): void
    {
        if (!self::ready($config)) return;
        self::load();
        self::output($config);
    }

    /** Only the HTML, for a form that is already on the page. */
    public static function output(object $config): void
    {
        $tag = strtolower(substr(Factory::getApplication()->getLanguage()->getTag(), 0, 2));
        $catalog = json_decode(file_get_contents(__DIR__ . '/js/emoji-catalog.json'), true, 512, JSON_THROW_ON_ERROR);
        $strings = $catalog[$tag] ?? $catalog['en'];
        $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        echo '<details class="uddeim-emoji-picker" data-theme="' . $escape((string)($config->templatedir ?? '')) . '" data-max="' . max(0, (int)$config->maxlength) . '" data-limit="' . $escape($strings['limit']) . '">';
        echo '<summary>' . $escape($strings['title']) . '</summary>';
        echo '<select class="uddeim-emoji-category" aria-label="' . $escape($strings['category']) . '" hidden>';
        foreach ($strings['groups'] as $index => $group) {
            echo '<option value="' . $index . '">' . $escape($group['label']) . '</option>';
        }
        echo '</select><div class="uddeim-emoji-panel">';
        foreach ($strings['groups'] as $index => $group) {
            echo '<fieldset class="uddeim-emoji-group" data-category="' . $index . '"><legend>' . $escape($group['label']) . '</legend><div class="uddeim-emoji-grid">';
            foreach ($group['items'] as $item) {
                echo '<button type="button" class="uddeim-emoji-button" data-emoji="' . $escape($item['value']) . '" aria-label="' . $escape($item['label']) . '" title="' . $escape($item['label']) . '"><span aria-hidden="true">' . $escape($item['value']) . '</span></button>';
            }
            echo '</div></fieldset>';
        }
        echo '</div><span class="uddeim-emoji-status" role="status" aria-live="polite"></span></details>';
    }
}
