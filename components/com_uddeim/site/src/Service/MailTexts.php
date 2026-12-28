<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;

/**
 * The texts of the e-mails, per language.
 *
 * Own texts of the page "E-mail templates" are in the setting mailtexts, as JSON: language, type of e-mail, field. Only
 * changed texts are stored. The others come from the language files, with the language overrides of Joomla.
 */
final class MailTexts
{
    /**
     * Fields of an e-mail with layout and their language key, the placeholders to choose from, and the key of the
     * complete text for an e-mail without layout ("text").
     */
    public const TYPES = [
        'message' => [
            'fields' => ['subject' => 'COM_UDDEIM_MAIL_SUBJECT_MESSAGE', 'intro' => '', 'outro' => '', 'button' => 'COM_UDDEIM_MAIL_BUTTON_REPLY'],
            'text'   => 'COM_UDDEIM_EMN_BODY_WITHMESSAGE',
            'tags'   => ['you', 'user', 'site'],
        ],
        'notice' => [
            'fields' => ['subject' => 'COM_UDDEIM_MAIL_SUBJECT_MESSAGE', 'intro' => 'COM_UDDEIM_MAIL_NOTICE_TEXT', 'button' => 'COM_UDDEIM_MAIL_BUTTON_READ'],
            'text'   => 'COM_UDDEIM_EMN_BODY_NOMESSAGE',
            'tags'   => ['you', 'user', 'site'],
        ],
        'reminder' => [
            'fields' => ['subject' => 'COM_UDDEIM_EMN_SUBJECT', 'heading' => 'COM_UDDEIM_MAIL_REMINDER_HEADING', 'intro' => 'COM_UDDEIM_MAIL_REMINDER_TEXT', 'button' => 'COM_UDDEIM_MAIL_BUTTON_INBOX'],
            'text'   => 'COM_UDDEIM_EMN_FORGETMENOT',
            'tags'   => ['you', 'site'],
        ],
        'guest' => [
            'fields' => ['subject' => 'COM_UDDEIM_MAIL_SUBJECT_GUEST', 'intro' => '', 'outro' => ''],
            'text'   => 'COM_UDDEIM_EMN_BODY_PUBLICWITHMESSAGE',
            'tags'   => ['you', 'user', 'site'],
        ],
        'report' => [
            'fields' => ['subject' => 'COM_UDDEIM_SUBJECT_SPAMREPORT', 'heading' => 'COM_UDDEIM_MAIL_REPORT_HEADING', 'intro' => '', 'button' => 'COM_UDDEIM_MAIL_BUTTON_REPORTS'],
            'text'   => 'COM_UDDEIM_BODY_SPAMREPORT',
            'tags'   => ['you', 'touser', 'fromuser', 'reason', 'site'],
        ],
    ];

    /** These fields are one line, and an empty one gets the standard text. */
    private const ONE_LINE = ['subject', 'button'];

    private const MAX_LENGTH = 5000;

    /** The texts that the administrator changed on the page "E-mail templates". */
    public static function own(string $type, string $tag, object $config): array
    {
        $texts = json_decode((string) $config->mailtexts, true);

        return \is_array($texts[$tag][$type] ?? null) ? $texts[$tag][$type] : [];
    }

    /** The texts without the page "E-mail templates". An own text from a language override goes in the layout too. */
    public static function defaults(string $type, string $tag): array
    {
        $rule  = self::TYPES[$type];
        $texts = array_map(static fn(string $key): string => $key === '' ? '' : self::get($key, $tag), $rule['fields']);
        $texts['text'] = self::get($rule['text'], $tag);

        if ($type !== 'report' && !self::isStandard('COM_UDDEIM_EMN_SUBJECT', $tag)) {
            $texts['subject'] = self::get('COM_UDDEIM_EMN_SUBJECT', $tag);
        }

        if (!self::isStandard($rule['text'], $tag)) {
            // The button replaces a line with only the address, and the message has its own box without a drawn line.
            $text  = preg_replace('/^[ \t]*(?:%msglink%|%livesite%(?:\/administrator)?|[_=-]{3,})[ \t]*$/m', '', $texts['text']);
            $parts = explode('%pmessage%', $text, 2);
            $texts['intro'] = self::tidy($parts[0]);

            if (isset($texts['outro'])) {
                $texts['outro'] = self::tidy($parts[1] ?? '');
            }

            if (isset($texts['heading'])) {
                $texts['heading'] = '';
            }
        }

        return $texts;
    }

    /** The subject of an e-mail without layout. */
    public static function plainSubject(string $type, string $tag): string
    {
        return self::get($type === 'report' ? 'COM_UDDEIM_SUBJECT_SPAMREPORT' : 'COM_UDDEIM_EMN_SUBJECT', $tag);
    }

    /** One text in this language. An override for the site also counts in the administrator and in a scheduled task. */
    public static function get(string $key, string $tag): string
    {
        static $overrides = [];

        $overrides[$tag] ??= self::file(JPATH_SITE . '/language/overrides/' . $tag . '.override.ini');

        if (isset($overrides[$tag][$key])) {
            return self::lines($overrides[$tag][$key]);
        }

        if ($tag === self::currentTag()) {
            // An older translation is a file with constants, see uddeIMloadLanguage().
            $constant = '_UDDEIM_' . substr($key, \strlen('COM_UDDEIM_'));

            return \defined($constant) ? \constant($constant) : Text::_($key);
        }

        return self::lines(self::translation($tag)[$key] ?? self::shipped($tag)[$key] ?? $key);
    }

    public static function currentTag(): string
    {
        return Factory::getApplication()->getLanguage()->getTag();
    }

    /** The languages of the site: tag => name. */
    public static function languages(): array
    {
        $names = array_map(static fn(array $language): string => $language['nativeName'] ?? $language['name'], LanguageHelper::getKnownLanguages(JPATH_SITE));
        asort($names);

        return $names;
    }

    /**
     * Checks submitted texts and leaves out what is the same as the standard text.
     *
     * @throws \DomainException when the texts are not usable
     */
    public static function normalise(string $json): string
    {
        if ($json === '') {
            return '';
        }

        try {
            $input = json_decode($json, true, 6, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \DomainException('Invalid texts.');
        }

        if (!\is_array($input)) {
            throw new \DomainException('Invalid texts.');
        }

        $result = [];

        foreach ($input as $tag => $types) {
            if (!preg_match('/^[a-z]{2,3}-[A-Z]{2}$/D', (string) $tag) || !\is_array($types)) {
                throw new \DomainException('Invalid language.');
            }

            foreach ($types as $type => $fields) {
                if (!isset(self::TYPES[$type]) || !\is_array($fields)) {
                    throw new \DomainException('Invalid type.');
                }

                $defaults = self::defaults($type, $tag);

                foreach ($fields as $field => $text) {
                    if (!isset($defaults[$field]) || !\is_string($text) || mb_strlen($text) > self::MAX_LENGTH) {
                        throw new \DomainException('Invalid text.');
                    }

                    $text = str_replace(["\r\n", "\r"], "\n", $text);
                    $text = trim(preg_replace(\in_array($field, self::ONE_LINE, true) || $field === 'heading' ? '/[\x00-\x1f\x7f]+/' : '/[\x00-\x09\x0b-\x1f\x7f]+/', ' ', $text));

                    if ($text !== trim($defaults[$field]) && ($text !== '' || !\in_array($field, [...self::ONE_LINE, 'text'], true))) {
                        $result[$tag][$type][$field] = $text;
                    }
                }
            }
        }

        return $result ? json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : '';
    }

    /** False when the administrator or another translation changed this text of uddeIM. */
    private static function isStandard(string $key, string $tag): bool
    {
        return self::get($key, $tag) === self::lines(self::shipped($tag)[$key] ?? '');
    }

    /** The texts that are part of uddeIM. */
    private static function shipped(string $tag): array
    {
        static $texts = [];

        $language = ['de' => 'de-DE', 'fr' => 'fr-FR', 'nl' => 'nl-NL'][substr($tag, 0, 2)] ?? 'en-GB';
        $folder   = JPATH_SITE . '/components/com_uddeim/language/';

        return $texts[$language] ??= self::file($folder . $language . '/com_uddeim.ini') + self::file($folder . 'en-GB/com_uddeim.ini');
    }

    /** A translation in the language folder of Joomla. */
    private static function translation(string $tag): array
    {
        static $texts = [];

        return $texts[$tag] ??= self::file(JPATH_SITE . '/language/' . $tag . '/com_uddeim.ini');
    }

    private static function file(string $file): array
    {
        return is_file($file) ? LanguageHelper::parseIniFile($file) : [];
    }

    private static function lines(string $text): string
    {
        return str_replace(['\n', "\r\n"], "\n", $text);
    }

    private static function tidy(string $text): string
    {
        return trim(preg_replace('/\n(?:[ \t]*\n){2,}/', "\n\n", $text));
    }
}
