<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\Event;

/**
 * What a message is about, for example a post in a forum: a title with a link, above the text of the message.
 *
 * The browser only sends a short reference such as "kunena:12". A plugin gives the title and the address, see the event
 * onUddeimGetReference in DEVELOPER/API.md. The first line of the message keeps them as BB code.
 */
final class MessageReference
{
    /** A page of this site that shows one item. No tasks, because a user can also type this code. */
    private const ADDRESS = 'index\.php\?option=com_[a-z0-9_]+(?:&(?:amp;)?(?:view=[a-z]+|layout=show|[a-z]*id=\d+))+(?:#[a-z0-9_-]+)?';

    /** The words of the item that the user selected, directly below the first line. */
    private const QUOTE = '\r?\n\[quote\]([^\[\]]*)\[/quote\]';

    /** Also for the text as HTML, after nl2br(). */
    private const CODE = '~\A\[topurl=(' . self::ADDRESS . ')\](\[b\][^\r\n]*?\[/b\])\[/topurl\]'
        . '(?:(?:<br />)?' . self::QUOTE . '(?:<br />\s*)*)?~i';

    private const MAX_TITLE = 150;

    /** The most characters of a quote, also for the short form. */
    public const MAX_QUOTE = 500;

    private function __construct(
        public readonly string $reference,
        public readonly string $title,
        private string $address,
        public readonly string $quote
    ) {
    }

    /**
     * The item, or null when no plugin knows it or the current user may not see it.
     *
     * @param string $selected Words of the item that the user wants to quote. Nobody can quote what is not there
     */
    public static function find(CMSApplicationInterface $app, string $reference, string $selected = ''): ?self
    {
        if (!preg_match('/\A[a-z][a-z0-9_]*:\d+\z/', $reference)) {
            return null;
        }

        $event = $app->getDispatcher()->dispatch(
            'onUddeimGetReference',
            new Event('onUddeimGetReference', ['reference' => $reference, 'title' => '', 'link' => '', 'quote' => $selected, 'text' => ''])
        );
        $address = (string) $event->getArgument('link');
        // On one line and without brackets, so that it cannot contain BB code.
        $title = strtr(\uddeIMstripTags((string) $event->getArgument('title')), '[]', '()');
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if (mb_strlen($title) > self::MAX_TITLE) {
            $title = rtrim(mb_substr($title, 0, self::MAX_TITLE - 1)) . '…';
        }

        if ($title === '' || !preg_match('~\A' . self::ADDRESS . '\z~i', $address)) {
            return null;
        }

        return new self($reference, $title, $address, self::findQuote($selected, (string) $event->getArgument('text')));
    }

    /** The selected lines that are in the text of the item, which is HTML. The browser can send anything. */
    private static function findQuote(string $selected, string $html): string
    {
        if ($selected === '' || $html === '') {
            return '';
        }

        // The browser shows other spaces and line breaks than the HTML has.
        $simplify = static fn (string $text): string => mb_strtolower((string) preg_replace('/[\s\p{Z}\p{C}]+/u', '', $text));
        $text     = $simplify(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $lines    = [];

        foreach (preg_split('/\R/u', mb_scrub($selected)) ?: [] as $line) {
            $words = $simplify($line);

            // On its own, so that a hidden part between two lines does no harm.
            if ($words !== '' && str_contains($text, $words)) {
                // Without brackets, so that it cannot contain BB code.
                $lines[] = trim(strtr(\uddeIMstripTags($line), '[]', '()'));
            }
        }

        $quote = implode("\n", array_filter($lines, static fn (string $line): bool => $line !== ''));

        return mb_strlen($quote) > self::MAX_QUOTE ? rtrim(mb_substr($quote, 0, self::MAX_QUOTE - 1)) . '…' : $quote;
    }

    /** The first line of the message and the quote, with an empty line below it. */
    public function toText(object $config): string
    {
        if ($config->allowbb) {
            $text = '[topurl=' . $this->address . '][b]' . $this->title . '[/b][/topurl]'
                . ($this->quote === '' ? '' : "\n[quote]" . $this->quote . '[/quote]');
        } else {
            $text = $this->title . ' (' . Uri::root() . $this->address . ')' . self::markLines($this->quote);
        }

        return $text . "\n\n";
    }

    /** A quote in plain text, as in an e-mail. */
    private static function markLines(string $quote): string
    {
        return $quote === '' ? '' : "\n> " . preg_replace('/\r?\n/', "\n> ", $quote);
    }

    /** The first line as a link, also when users may not write links, and the quote. $text is escaped for output already. */
    public static function addLink(string $text): string
    {
        return (string) preg_replace_callback(
            self::CODE,
            static fn (array $match): string => '<a href="' . Uri::root(true) . '/' . $match[1] . '">' . $match[2] . '</a>'
                . (($match[3] ?? '') === '' ? '' : '<blockquote class="uddeim-quote">' . $match[3] . '</blockquote>'),
            $text
        );
    }

    /** The first line apart from the text, for a list where both are on one line. */
    public static function separate(string $text, bool &$found = false): string
    {
        $found = (bool) preg_match(self::CODE, $text, $match);

        return $found ? $match[2] . ' – ' . self::remove($text) : $text;
    }

    /** The first line as plain text, without the address, and the quote. */
    public static function toTitle(string $text): string
    {
        return (string) preg_replace_callback(
            self::CODE,
            static fn (array $match): string => $match[2] . self::markLines($match[3] ?? ''),
            $text
        );
    }

    /** The same text with the quote as plain text. The first line keeps its code. */
    public static function quoteToPlainText(string $text): string
    {
        return (string) preg_replace_callback(
            '~\A(\[topurl=' . self::ADDRESS . '\][^\r\n]*\[/topurl\])' . self::QUOTE . '~i',
            static fn (array $match): string => $match[1] . self::markLines($match[2]),
            $text
        );
    }

    /** What the user wrote, without the first line and the quote. */
    public static function remove(string $text): string
    {
        return preg_match(self::CODE, $text, $match) ? ltrim(substr($text, \strlen($match[0]))) : $text;
    }
}
