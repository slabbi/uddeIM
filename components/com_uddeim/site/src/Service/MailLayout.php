<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

/**
 * The e-mails of uddeIM with a layout. The plain text is always sent too, for a mail program without HTML.
 *
 * The HTML is in layouts/mail/message.php, a Joomla template can override it in
 * html/layouts/com_uddeim/mail/message.php. It only uses what Gmail and Outlook support.
 */
final class MailLayout
{
    /** The text of each e-mail. An administrator can change it with a language override of Joomla. */
    private const TEXTS = [
        'message'  => 'COM_UDDEIM_EMN_BODY_WITHMESSAGE',
        'notice'   => 'COM_UDDEIM_EMN_BODY_NOMESSAGE',
        'reminder' => 'COM_UDDEIM_EMN_FORGETMENOT',
        'guest'    => 'COM_UDDEIM_EMN_BODY_PUBLICWITHMESSAGE',
        'report'   => 'COM_UDDEIM_BODY_SPAMREPORT',
    ];

    private const BUTTONS = [
        'message'  => 'COM_UDDEIM_MAIL_BUTTON_REPLY',
        'notice'   => 'COM_UDDEIM_MAIL_BUTTON_READ',
        'reminder' => 'COM_UDDEIM_MAIL_BUTTON_INBOX',
        'report'   => 'COM_UDDEIM_MAIL_BUTTON_REPORTS',
        'test'     => 'COM_UDDEIM_MAIL_BUTTON_SITE',
    ];

    /** Why someone gets the e-mail. The others are the notifications that a user can switch off. */
    private const FOOTERS = [
        'reminder' => 'COM_UDDEIM_MAIL_FOOTER_REMINDER',
        'guest'    => 'COM_UDDEIM_MAIL_FOOTER_GUEST',
        'report'   => 'COM_UDDEIM_MAIL_FOOTER_REPORT',
        'test'     => 'COM_UDDEIM_MAIL_FOOTER_TEST',
    ];

    public const COLOUR = '#112855';

    private const INK = '#1c2127';

    /** The colours of the initials in the style "modern". */
    private const AVATARS = ['#5b6abf', '#a8553a', '#3b7d6b', '#8a5a9e', '#55708a'];

    /**
     * The HTML of an e-mail, or an empty text when e-mails have no layout.
     *
     * @param  string  $type    One of the types in TEXTS, or "test"
     * @param  array   $values  Placeholders of the text, such as %you%, with their value (plain text)
     * @param  array   $extra   url of the button, userId of the sender (0 for a guest) and itemId
     */
    public static function render(string $type, array $values, array $extra, object $config): string
    {
        if (!$config->mailhtml) {
            return '';
        }

        try {
            return self::layout()->render(self::data($type, $values, $extra, $config));
        } catch (\Throwable $e) {
            // The e-mail is still sent as plain text.
            Fault::log($e, 'e-mail');

            return '';
        }
    }

    /** The subject says who wrote the message, unless the administrator uses an own subject. */
    public static function subject(string $type, array $values, string $subject, object $config): string
    {
        $key = ['message' => 'COM_UDDEIM_MAIL_SUBJECT_MESSAGE', 'notice' => 'COM_UDDEIM_MAIL_SUBJECT_MESSAGE', 'guest' => 'COM_UDDEIM_MAIL_SUBJECT_GUEST'][$type] ?? '';

        if (!$config->mailhtml || $key === '' || !self::isStandardText('COM_UDDEIM_EMN_SUBJECT')) {
            return $subject;
        }

        return trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', strtr(Text::_($key), $values)));
    }

    /** Sends an example to this user, with the stored settings. */
    public static function sendTest(object $user, object $config): bool
    {
        $site   = uddeIMgetSitename();
        $url    = uddeIMgetPath('live_site') . '/';
        $values = ['%you%' => $user->name, '%user%' => $user->name, '%site%' => $site, '%pmessage%' => Text::_('COM_UDDEIM_MAIL_TEST_TEXT')];
        $html   = self::render('test', $values, ['userId' => (int) $user->id, 'url' => $url], $config);
        $sent   = uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $user->name, $user->email, strtr(Text::_('COM_UDDEIM_MAIL_TEST_SUBJECT'), $values),
            Text::_('COM_UDDEIM_MAIL_TEST_TEXT') . "\n\n" . $url, $user->email, '', '', $config, $html);

        return (int) $sent === 1;
    }

    /** The values for the layout. All texts are safe HTML. */
    private static function data(string $type, array $values, array $extra, object $config): array
    {
        $values += ['%livesite%' => uddeIMgetPath('live_site'), '%you%' => '', '%user%' => '', '%site%' => '', '%pmessage%' => ''];
        $data = [
            'site'       => self::escape($values['%site%']),
            'logo'       => self::logo((string) $config->maillogo),
            'colours'    => self::colours((string) $config->mailcolour),
            'heading'    => '',
            'sender'     => null,
            'paragraphs' => [],
            'quote'      => '',
            'rows'       => [],
            'after'      => [],
            'button'     => null,
            'footer'     => self::text('COM_UDDEIM_MAIL_FOOTER'),
            'settings'   => null,
        ];

        if (!empty($extra['url']) && isset(self::BUTTONS[$type])) {
            // Not every guest can get an answer, and nobody answers a system message.
            $button         = $type === 'message' && empty($extra['userId']) ? 'notice' : $type;
            $url            = $type === 'reminder' ? self::pageUrl('inbox', (int) ($extra['itemId'] ?? 0), $config) : $extra['url'];
            $data['button'] = ['url' => self::escape($url), 'text' => self::text(self::BUTTONS[$button])];
        }

        if (isset(self::FOOTERS[$type])) {
            $data['footer'] = self::text(self::FOOTERS[$type], $values);
        } else {
            $data['settings'] = ['url' => self::escape(self::pageUrl('settings', (int) ($extra['itemId'] ?? 0), $config)), 'text' => self::text('COM_UDDEIM_MAIL_SETTINGS')];
        }

        if (isset(self::TEXTS[$type]) && !self::isStandardText(self::TEXTS[$type])) {
            return self::ownText(self::current(self::TEXTS[$type]), $values, $extra) + $data;
        }

        switch ($type) {
            case 'reminder':
                $data['heading']    = self::text('COM_UDDEIM_MAIL_REMINDER_HEADING');
                $data['paragraphs'] = [self::text('COM_UDDEIM_MAIL_REMINDER_TEXT', $values)];
                break;

            case 'report':
                $data['heading'] = self::text('COM_UDDEIM_MAIL_REPORT_HEADING');
                $data['rows']    = [
                    [self::text('COM_UDDEIM_MAIL_REPORT_BY'), self::escape($values['%touser%'])],
                    [self::text('COM_UDDEIM_MAIL_REPORT_FROM'), self::escape($values['%fromuser%'])],
                    [self::text('COM_UDDEIM_MAIL_REPORT_REASON'), self::escape($values['%reason%'])],
                ];
                break;

            default:
                $userId         = (int) ($extra['userId'] ?? 0);
                $data['sender'] = [
                    'name'     => self::escape($values['%user%']),
                    'initials' => self::escape(self::initials($values['%user%'])),
                    'colour'   => $userId ? self::AVATARS[$userId % 5] : '#5f6b78',
                    'line'     => self::text($type === 'guest' ? 'COM_UDDEIM_MAIL_ANSWERED' : 'COM_UDDEIM_MAIL_WROTE'),
                ];

                if ($type === 'notice') {
                    $data['paragraphs'] = [self::text('COM_UDDEIM_MAIL_NOTICE_TEXT', $values)];
                } else {
                    $data['quote'] = self::textToHtml($values['%pmessage%']);
                }
        }

        return $data;
    }

    /**
     * The own text of the administrator. The message goes in its box, and the button replaces a line with only the
     * address or a drawn line.
     */
    private static function ownText(string $text, array $values, array $extra): array
    {
        $text  = preg_replace('/^[ \t]*(?:%msglink%|%livesite%(?:\/administrator)?|[_=-]{3,})[ \t]*$/m', '', str_replace("\r\n", "\n", $text));
        $parts = explode('%pmessage%', $text, 2);
        $quote = isset($parts[1]) ? self::textToHtml($values['%pmessage%']) : '';

        // Before the replacement: a name can have the text of a placeholder.
        $paragraphs = static fn(string $part): array => array_values(array_filter(array_map(
            static fn(string $paragraph): string => self::textToHtml(strtr(trim($paragraph), $values + ['%msglink%' => $extra['url'] ?? ''])),
            preg_split('/\n[ \t]*\n/', $part)
        ), 'strlen'));

        return ['paragraphs' => $paragraphs($parts[0]), 'quote' => $quote, 'after' => $paragraphs($parts[1] ?? '')];
    }

    /** The text that is in use now. An older translation is a file with constants, see uddeIMloadLanguage(). */
    private static function current(string $key): string
    {
        $constant = '_UDDEIM_' . substr($key, \strlen('COM_UDDEIM_'));

        return \defined($constant) ? \constant($constant) : Text::_($key);
    }

    /** False when the administrator or another translation changed this text of uddeIM. */
    private static function isStandardText(string $key): bool
    {
        static $texts = null;

        if ($texts === null) {
            $tag      = Factory::getApplication()->getLanguage()->getTag();
            $language = ['de' => 'de-DE', 'fr' => 'fr-FR', 'nl' => 'nl-NL'][substr($tag, 0, 2)] ?? 'en-GB';
            $folder   = JPATH_SITE . '/components/com_uddeim/language/';
            $texts    = LanguageHelper::parseIniFile($folder . $language . '/com_uddeim.ini') + LanguageHelper::parseIniFile($folder . 'en-GB/com_uddeim.ini');
        }

        return isset($texts[$key]) && str_replace('\n', "\n", $texts[$key]) === self::current($key);
    }

    /** Colours for a light and a dark mail program, all from one colour. */
    private static function colours(string $colour): array
    {
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $colour)) {
            $colour = self::COLOUR;
        }

        $light = self::mix($colour, '#ffffff', .25);

        return [
            'accent'       => $colour,
            'onAccent'     => self::contrast($colour, '#ffffff') >= 4.5 ? '#ffffff' : self::INK,
            // The name of the site is on the light background.
            'site'         => self::contrast($colour, '#eef1f5') >= 4.5 ? $colour : self::INK,
            'darkAccent'   => $light,
            'darkOnAccent' => self::INK,
        ];
    }

    /** @param  float  $share  part of the first colour, from 0 to 1 */
    private static function mix(string $first, string $second, float $share): string
    {
        $a = sscanf($first, '#%2x%2x%2x');
        $b = sscanf($second, '#%2x%2x%2x');

        return vsprintf('#%02x%02x%02x', array_map(static fn($x, $y): int => (int) round($x * $share + $y * (1 - $share)), $a, $b));
    }

    /** Contrast of two colours, as in the accessibility guidelines (WCAG). */
    private static function contrast(string $first, string $second): float
    {
        $light = static function (string $colour): float {
            [$r, $g, $b] = array_map(static fn($c): float => $c / 255 <= .04045 ? $c / 255 / 12.92 : (($c / 255 + .055) / 1.055) ** 2.4, sscanf($colour, '#%2x%2x%2x'));

            return .2126 * $r + .7152 * $g + .0722 * $b;
        };
        $values = [$light($first), $light($second)];

        return (max($values) + .05) / (min($values) + .05);
    }

    /** Address and size of the logo: at most 200 by 48 pixels, sharp on a phone when the file is larger. */
    private static function logo(string $path): ?array
    {
        $size = self::imageSize($path);

        if (!$size) {
            return null;
        }

        $scale = min(1, 200 / $size[0], 48 / $size[1]);

        return [
            'url'    => self::escape(uddeIMgetPath('live_site') . '/' . implode('/', array_map('rawurlencode', explode('/', $path)))),
            'width'  => max(1, (int) round($size[0] * $scale)),
            'height' => max(1, (int) round($size[1] * $scale)),
        ];
    }

    /**
     * Width and height of an image of this site that mail programs can show, otherwise null. Gmail and Outlook do
     * not show every SVG or WebP image.
     *
     * @param  string  $path  Path from the main folder of the site
     */
    public static function imageSize(string $path): ?array
    {
        if ($path === '' || !preg_match('~^[^\\\\:?#<>"\x00-\x1f]+\.(?:png|jpe?g|gif)$~iuD', $path) || str_starts_with($path, '/') || preg_match('~(?:^|/)\.~', $path)) {
            return null;
        }

        $file = JPATH_ROOT . '/' . $path;
        $size = is_file($file) ? @getimagesize($file) : false;

        return $size && $size[0] > 0 && $size[1] > 0 && \in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF], true) ? [$size[0], $size[1]] : null;
    }

    private static function pageUrl(string $task, int $itemId, object $config): string
    {
        $query = 'index.php?option=com_uddeim&task=' . $task . ($itemId ? '&Itemid=' . $itemId : '');

        return $config->dontsefmsglink
            ? uddeIMgetPath('live_site') . '/' . $query
            : Route::link('site', $query, false, Route::TLS_IGNORE, true);
    }

    /** The same initials as in the style "modern". */
    private static function initials(string $name): string
    {
        $words = preg_split('~[\s._-]+~u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];

        return mb_strtoupper(mb_substr($words[0], 0, 1) . (\count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }

    /** Plain text with working links. The full address stays visible, so a text cannot hide where a link goes. */
    private static function textToHtml(string $text): string
    {
        $html = preg_replace_callback(
            '~https?://[^\s<>"]+~iu',
            static function (array $match): string {
                $address = rtrim($match[0], '.,;:!?)\'');

                return "\x01" . $address . "\x02" . substr($match[0], \strlen($address));
            },
            str_replace(["\r\n", "\x01", "\x02"], ["\n", '', ''], trim($text))
        );
        $html = self::escape($html ?? trim($text));
        $html = preg_replace("/\x01(.*?)\x02/", '<a href="$1" style="color: inherit">$1</a>', $html);

        // Joomla removes a line that starts with "to:" or "cc:" from an e-mail, so everything stays on one line.
        return str_replace("\n", '<br>', $html);
    }

    private static function text(string $key, array $values = []): string
    {
        return self::escape(strtr(Text::_($key), $values));
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** The override in the template of the site is also used for an e-mail from the administrator or a scheduled task. */
    private static function layout(): FileLayout
    {
        $layout = new FileLayout('mail.message', null, ['component' => 'com_uddeim', 'client' => 0]);

        if (!Factory::getApplication()->isClient('site')) {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select($db->quoteName(['template', 'parent']))
                ->from($db->quoteName('#__template_styles'))
                ->where([$db->quoteName('client_id') . ' = 0', $db->quoteName('home') . ' = ' . $db->quote('1')]);
            $style = $db->setQuery($query)->loadObject();
            $paths = [JPATH_SITE . '/components/com_uddeim/layouts'];

            foreach (array_filter([$style->parent ?? '', $style->template ?? '']) as $template) {
                array_unshift($paths, JPATH_SITE . '/templates/' . $template . '/html/layouts/com_uddeim');
            }

            $layout->setIncludePaths($paths);
        }

        return $layout;
    }
}
