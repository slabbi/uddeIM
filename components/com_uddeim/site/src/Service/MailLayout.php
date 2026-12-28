<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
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
    /** Values of the setting mailhtml. */
    public const PLAIN = 0;
    public const SITE  = 1;
    public const OWN   = 2;

    /** Why someone gets the e-mail. The others are the notifications that a user can switch off. */
    private const FOOTERS = [
        'reminder' => 'COM_UDDEIM_MAIL_FOOTER_REMINDER',
        'guest'    => 'COM_UDDEIM_MAIL_FOOTER_GUEST',
        'report'   => 'COM_UDDEIM_MAIL_FOOTER_REPORT',
    ];

    private const REPORT_ROWS = [
        '%touser%'   => 'COM_UDDEIM_MAIL_REPORT_BY',
        '%fromuser%' => 'COM_UDDEIM_MAIL_REPORT_FROM',
        '%reason%'   => 'COM_UDDEIM_MAIL_REPORT_REASON',
    ];

    public const COLOUR = '#112855';

    public const BACK = '#eef1f5';

    private const INK = '#1c2127';

    private const MUTED = '#56606b';

    private const FONTS = [
        'arial'   => 'Arial, Helvetica, sans-serif',
        'georgia' => "Georgia, 'Times New Roman', serif",
        'verdana' => 'Verdana, Geneva, sans-serif',
    ];

    /** Setting mailcorners: radius of the card, the message and the button. */
    private const CORNERS = [0 => [0, 0, 0], 1 => [6, 6, 5], 2 => [16, 14, 10]];

    /** The colours of the initials in the style "modern". */
    private const AVATARS = ['#5b6abf', '#a8553a', '#3b7d6b', '#8a5a9e', '#55708a'];

    /**
     * The complete e-mail: subject, plain text and HTML (empty without layout).
     *
     * @param  string  $type     One of the types in MailTexts
     * @param  array   $values   Placeholders of the text, such as %you%, with their value (plain text)
     * @param  array   $extra    url of the button, userId of the sender (0 for a guest) and itemId
     * @param  string  $subject  The subject and the text from the language files, for an e-mail without layout
     *
     * @return  string[]
     */
    public static function compose(string $type, array $values, array $extra, string $subject, string $body, object $config): array
    {
        $tag     = MailTexts::currentTag();
        $own     = MailTexts::own($type, $tag, $config);
        $values += self::emptyValues($extra);
        $layout  = (int) $config->mailhtml !== self::PLAIN;
        $html    = '';

        if ($layout) {
            try {
                $texts = $own + MailTexts::defaults($type, $tag);
                $html  = self::render($type, $tag, $texts, $values, $extra, $config);
                $subject = self::line($texts['subject'], $values);

                if (array_intersect_key($own, ['heading' => 1, 'intro' => 1, 'outro' => 1])) {
                    return [$subject, self::plain($type, $tag, $texts, $values), $html];
                }
            } catch (\Throwable $e) {
                // The e-mail is still sent as plain text.
                Fault::log($e, 'e-mail');
            }
        } elseif (isset($own['subject'])) {
            $subject = self::line($own['subject'], $values);
        }

        return [$subject, isset($own['text']) ? strtr($own['text'], $values) : $body, $html];
    }

    /**
     * An example in this language, for the administrator.
     *
     * @param  bool  $edit  Mark the texts that can be changed, for the page "E-mail templates"
     *
     * @return  string[]  subject, plain text and HTML (empty without layout)
     */
    public static function example(string $type, string $tag, string $recipient, object $config, bool $edit = false): array
    {
        $own    = MailTexts::own($type, $tag, $config);
        $texts  = $own + MailTexts::defaults($type, $tag);
        $extra  = ['url' => uddeIMgetPath('live_site') . '/', 'userId' => 3, 'edit' => $edit];
        $sender = MailTexts::get('COM_UDDEIM_MAIL_SAMPLE_SENDER', $tag);
        $values = [
            '%you%'      => $recipient,
            '%user%'     => $sender,
            '%fromuser%' => $sender,
            '%touser%'   => MailTexts::get('COM_UDDEIM_MAIL_SAMPLE_REPORTER', $tag),
            '%reason%'   => MailTexts::get('COM_UDDEIM_MAIL_SAMPLE_REASON', $tag),
            '%site%'     => uddeIMgetSitename(),
            '%pmessage%' => MailTexts::get('COM_UDDEIM_MAIL_SAMPLE_MESSAGE', $tag),
        ] + self::emptyValues($extra);

        if ((int) $config->mailhtml === self::PLAIN) {
            return [self::line($own['subject'] ?? MailTexts::plainSubject($type, $tag), $values), strtr($texts['text'], $values), ''];
        }

        return [self::line($texts['subject'], $values), self::plain($type, $tag, $texts, $values), self::render($type, $tag, $texts, $values, $extra, $config)];
    }

    /**
     * What an e-mail can take over from the website: the colour and the logo of Cassiopeia and its child templates.
     * Every other template stores its colours in its own way. A logo in a parameter logoFile is used from any template.
     *
     * @return  array{name: string, colour: string, logo: string}  colour and logo are empty when they are not known
     */
    public static function siteStyle(): array
    {
        static $result = null;

        if ($result !== null) {
            return $result;
        }

        $style  = self::siteTemplate();
        $result = ['name' => $style->template ?? '', 'colour' => '', 'logo' => ''];
        $params = json_decode($style->params ?? '', true) ?: [];
        $logo   = explode('#', (string) ($params['logoFile'] ?? ''), 2)[0];

        if (($params['brand'] ?? 1) && self::imageSize($logo)) {
            $result['logo'] = $logo;
        }

        $folders = array_filter([$style->template ?? '', $style->parent ?? '']);

        if (\in_array('cassiopeia', $folders, true)) {
            $name = preg_replace('/[^\w-]/', '', (string) ($params['colorName'] ?? 'colors_standard'));

            // The own style of the administrator goes first.
            foreach (['css/user.css', 'css/global/' . $name . '.css'] as $file) {
                foreach ($folders as $folder) {
                    $path = JPATH_SITE . '/media/templates/site/' . $folder . '/' . $file;

                    if ($result['colour'] === '' && is_file($path)
                        && preg_match('/--cassiopeia-color-primary\s*:\s*#([0-9a-f]{6}|[0-9a-f]{3})\b/i', (string) file_get_contents($path), $match)) {
                        $hex = \strlen($match[1]) === 3 ? preg_replace('/./', '$0$0', $match[1]) : $match[1];
                        $result['colour'] = '#' . strtolower($hex);
                    }
                }
            }
        }

        return $result;
    }

    private static function emptyValues(array $extra): array
    {
        return ['%livesite%' => uddeIMgetPath('live_site'), '%msglink%' => $extra['url'] ?? '', '%you%' => '', '%user%' => '', '%site%' => '', '%pmessage%' => ''];
    }

    private static function render(string $type, string $tag, array $texts, array $values, array $extra, object $config): string
    {
        return self::layout()->render(self::data($type, $tag, $texts, $values, $extra, $config));
    }

    /** The values for the layout. All texts are safe HTML. */
    private static function data(string $type, string $tag, array $texts, array $values, array $extra, object $config): array
    {
        $own  = (int) $config->mailhtml === self::OWN;
        $site = self::siteStyle();
        $data = [
            'site'       => self::escape($values['%site%']),
            'logo'       => self::logo($config->maillogo === 'site' ? $site['logo'] : (string) $config->maillogo),
            'colours'    => $own ? self::colours((string) $config->mailcolour, (string) $config->mailback) : self::colours($site['colour'], self::BACK),
            'font'       => self::FONTS[$own ? $config->mailfont : 'arial'] ?? self::FONTS['arial'],
            'corners'    => self::CORNERS[$own ? (int) $config->mailcorners : 2] ?? self::CORNERS[2],
            'heading'    => self::escape(self::line($texts['heading'] ?? '', $values)),
            'sender'     => null,
            'paragraphs' => self::paragraphs($texts['intro'], $values),
            'quote'      => self::hasMessage($type) ? self::textToHtml($values['%pmessage%']) : '',
            'rows'       => [],
            'after'      => self::paragraphs($texts['outro'] ?? '', $values),
            'button'     => null,
            'footer'     => self::escape(strtr(MailTexts::get(self::FOOTERS[$type] ?? 'COM_UDDEIM_MAIL_FOOTER', $tag), $values)),
            'settings'   => null,
            'edit'       => !empty($extra['edit']),
        ];

        if (!isset(self::FOOTERS[$type])) {
            $data['settings'] = [
                'url'  => self::escape(self::pageUrl('settings', (int) ($extra['itemId'] ?? 0), $config)),
                'text' => self::escape(MailTexts::get('COM_UDDEIM_MAIL_SETTINGS', $tag)),
            ];
        }

        if (!empty($extra['url']) && isset($texts['button'])) {
            $text = $texts['button'];

            // Not every guest can get an answer, and nobody answers a system message.
            if ($type === 'message' && empty($extra['userId']) && $text === MailTexts::get('COM_UDDEIM_MAIL_BUTTON_REPLY', $tag)) {
                $text = MailTexts::get('COM_UDDEIM_MAIL_BUTTON_READ', $tag);
            }

            $url            = $type === 'reminder' ? self::pageUrl('inbox', (int) ($extra['itemId'] ?? 0), $config) : $extra['url'];
            $data['button'] = ['url' => self::escape($url), 'text' => self::escape(self::line($text, $values))];
        }

        foreach (self::reportRows($type, $tag, $texts, $values) as $label => $value) {
            $data['rows'][] = [self::escape($label), self::escape($value)];
        }

        if (!isset($texts['heading'])) {
            $userId         = (int) ($extra['userId'] ?? 0);
            $data['sender'] = [
                'name'     => self::escape($values['%user%']),
                'initials' => self::escape(self::initials($values['%user%'])),
                'colour'   => $userId ? self::AVATARS[$userId % 5] : '#5f6b78',
                'line'     => self::escape(self::senderLine($type, $tag)),
            ];
        }

        return $data;
    }

    /** The same e-mail as plain text. */
    private static function plain(string $type, string $tag, array $texts, array $values): string
    {
        $parts = [self::line($texts['heading'] ?? '', $values)];

        if (!isset($texts['heading']) && !str_contains($texts['intro'], '%user%')) {
            $parts[] = $values['%user%'] . ' ' . self::senderLine($type, $tag) . '.';
        }

        $parts[] = strtr($texts['intro'], $values);
        $rows    = self::reportRows($type, $tag, $texts, $values);
        $parts[] = implode("\n", array_map(static fn(string $label, string $value): string => $label . ': ' . $value, array_keys($rows), $rows));

        if (self::hasMessage($type)) {
            $parts[] = "__________________\n" . $values['%pmessage%'] . "\n__________________";
        }

        $parts[] = strtr($texts['outro'] ?? '', $values);

        if (isset($texts['button'])) {
            $parts[] = $values['%msglink%'];
        }

        return implode("\n\n", array_filter($parts, 'strlen'));
    }

    private static function hasMessage(string $type): bool
    {
        return \in_array($type, ['message', 'guest'], true);
    }

    private static function senderLine(string $type, string $tag): string
    {
        return MailTexts::get($type === 'guest' ? 'COM_UDDEIM_MAIL_ANSWERED' : 'COM_UDDEIM_MAIL_WROTE', $tag);
    }

    /** Who reported which message: label => value, without what the text already says. */
    private static function reportRows(string $type, string $tag, array $texts, array $values): array
    {
        $rows = [];

        foreach ($type === 'report' ? self::REPORT_ROWS : [] as $placeholder => $key) {
            if (!str_contains($texts['intro'], $placeholder)) {
                $rows[MailTexts::get($key, $tag)] = $values[$placeholder] ?? '';
            }
        }

        return $rows;
    }

    /** One line of text, such as the subject. */
    private static function line(string $text, array $values): string
    {
        return trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', strtr($text, $values)));
    }

    /** Splits before the replacement: a name can have the text of a placeholder. */
    private static function paragraphs(string $text, array $values): array
    {
        return array_values(array_filter(array_map(
            static fn(string $paragraph): string => self::textToHtml(strtr(trim($paragraph), $values)),
            preg_split('/\n[ \t]*\n/', $text)
        ), 'strlen'));
    }

    /** Colours for a light and a dark mail program, from the main colour and the background. */
    private static function colours(string $colour, string $back): array
    {
        $colour = preg_match('/^#[0-9a-f]{6}$/iD', $colour) ? $colour : self::COLOUR;
        $back   = preg_match('/^#[0-9a-f]{6}$/iD', $back) ? $back : self::BACK;
        $light  = self::mix($colour, '#ffffff', .25);

        // The first colour that is easy to read on the background.
        $readable = static function (string $background, string ...$colours): string {
            foreach ($colours as $text) {
                if (self::contrast($text, $background) >= 4.5) {
                    return $text;
                }
            }

            return self::contrast('#ffffff', $background) > self::contrast(self::INK, $background) ? '#ffffff' : self::INK;
        };

        return [
            'accent'       => $colour,
            'onAccent'     => $readable($colour, '#ffffff'),
            'back'         => $back,
            // The name of the site and the last lines are on the background.
            'site'         => $readable($back, $colour),
            'footer'       => $readable($back, self::MUTED),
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

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** The override in the template of the site is also used for an e-mail from the administrator or a scheduled task. */
    private static function layout(): FileLayout
    {
        $layout = new FileLayout('mail.message', null, ['component' => 'com_uddeim', 'client' => 0]);

        if (!Factory::getApplication()->isClient('site')) {
            $style = self::siteTemplate();
            $paths = [JPATH_SITE . '/components/com_uddeim/layouts'];

            foreach (array_filter([$style->parent ?? '', $style->template ?? '']) as $template) {
                array_unshift($paths, JPATH_SITE . '/templates/' . $template . '/html/layouts/com_uddeim');
            }

            $layout->setIncludePaths($paths);
        }

        return $layout;
    }

    /** The standard template of the site: template, parent and params. */
    private static function siteTemplate(): ?object
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['template', 'parent', 'params']))
            ->from($db->quoteName('#__template_styles'))
            ->where([$db->quoteName('client_id') . ' = 0', $db->quoteName('home') . ' = ' . $db->quote('1')]);

        return $db->setQuery($query)->loadObject();
    }
}
