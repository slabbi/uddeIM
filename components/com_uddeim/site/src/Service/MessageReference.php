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

    private const CODE = '~\A\[topurl=(' . self::ADDRESS . ')\](\[b\][^\r\n]*?\[/b\])\[/topurl\]~i';

    private const MAX_TITLE = 150;

    private function __construct(public readonly string $reference, public readonly string $title, private string $address)
    {
    }

    /** The item, or null when no plugin knows it or the current user may not see it. */
    public static function find(CMSApplicationInterface $app, string $reference): ?self
    {
        if (!preg_match('/\A[a-z][a-z0-9_]*:\d+\z/', $reference)) {
            return null;
        }

        $event = $app->getDispatcher()->dispatch(
            'onUddeimGetReference',
            new Event('onUddeimGetReference', ['reference' => $reference, 'title' => '', 'link' => ''])
        );
        $address = (string) $event->getArgument('link');
        // On one line and without brackets, so that it cannot contain BB code.
        $title = strtr(\uddeIMstripTags((string) $event->getArgument('title')), '[]', '()');
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if (mb_strlen($title) > self::MAX_TITLE) {
            $title = rtrim(mb_substr($title, 0, self::MAX_TITLE - 1)) . '…';
        }

        return $title !== '' && preg_match('~\A' . self::ADDRESS . '\z~i', $address) ? new self($reference, $title, $address) : null;
    }

    /** The first line of the message, with an empty line below it. */
    public function toText(object $config): string
    {
        return ($config->allowbb
            ? '[topurl=' . $this->address . '][b]' . $this->title . '[/b][/topurl]'
            : $this->title . ' (' . Uri::root() . $this->address . ')') . "\n\n";
    }

    /** The first line as a link, also when users may not write links. $text is escaped for output already. */
    public static function addLink(string $text): string
    {
        return (string) preg_replace_callback(
            self::CODE,
            static fn (array $match): string => '<a href="' . Uri::root(true) . '/' . $match[1] . '">' . $match[2] . '</a>',
            $text
        );
    }

    /** The first line apart from the text, for a list where both are on one line. */
    public static function separate(string $text, bool &$found = false): string
    {
        $found = (bool) preg_match(self::CODE, $text, $match);

        return $found ? $match[2] . ' – ' . self::remove($text) : $text;
    }

    /** The first line as plain text, without the address. */
    public static function toTitle(string $text): string
    {
        return (string) preg_replace(self::CODE, '$2', $text);
    }

    /** What the user wrote, without the first line. */
    public static function remove(string $text): string
    {
        return preg_match(self::CODE, $text, $match) ? ltrim(substr($text, \strlen($match[0]))) : $text;
    }
}
