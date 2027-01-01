<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * The messages of a user as a file to download: a page to read and print, or a table for a spreadsheet.
 * It has the messages that the user sees in the mailbox, so not those in the trash.
 */
final class MessageExport
{
    /** The choices for the user => language key. */
    public const BOXES = [
        'all'      => 'COM_UDDEIM_DOWNLOAD_ALL',
        'received' => 'COM_UDDEIM_DOWNLOAD_RECEIVED',
        'sent'     => 'COM_UDDEIM_DOWNLOAD_SENT',
        'archive'  => 'COM_UDDEIM_ARCHIVE',
    ];

    public const FORMATS = [
        'html' => 'COM_UDDEIM_DOWNLOAD_HTML',
        'csv'  => 'COM_UDDEIM_DOWNLOAD_CSV',
    ];

    public function __construct(private int $userId, private object $config)
    {
    }

    /**
     * Sends the file to the browser and ends the request. Returns when there are no messages.
     *
     * @param string $box    a key of BOXES
     * @param string $format a key of FORMATS
     * @param int[]  $ids    only these messages, empty for all
     * @param string $from   only messages of this day (Y-m-d) and later, empty for all
     * @param string $until  only messages of this day (Y-m-d) and earlier, empty for all
     */
    public function send(string $box, string $format, array $ids = [], string $from = '', string $until = ''): void
    {
        if ($from !== '' && $until !== '' && $from > $until) {
            [$from, $until] = [$until, $from];
        }

        $period = $from !== '' || $until !== '' ? [
            $from !== '' ? $this->getStart($from) : 0,
            $until !== '' ? $this->getStart($until, 1) : PHP_INT_MAX,
        ] : [];
        $items  = $this->getItems($box, $ids, $period);

        if (!$items->valid()) {
            return;
        }

        $app = Factory::getApplication();
        // A large file takes time: the user can open other pages meanwhile, and the server must not stop halfway.
        $app->getSession()->close();

        if (\function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $app->setHeader('Content-Type', ($format === 'csv' ? 'text/csv' : 'text/html') . '; charset=utf-8', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="uddeim-' . $box . '-' . ($from !== '' ? $from . '_' : '') . ($until ?: $this->now()->format('Y-m-d')) . '.' . $format . '"', true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->setHeader('Cache-Control', 'private, no-store', true);
        $app->setHeader('Expires', '0', true);
        $app->sendHeaders();

        $format === 'csv' ? $this->writeCsv($items) : $this->writeHtml($items, $box, $from, $until);
        $app->close();
    }

    /** The start of a day for the user, as in the column datum: the reverse of uddeIMlocalDate(). */
    private function getStart(string $day, int $daysLater = 0): int
    {
        return (new \DateTime($day . ' +' . $daysLater . ' day', $this->now()->getTimezone()))->getTimestamp()
            + (int) ((float) $this->config->timezone * 3600);
    }

    /** @return \Generator<object> oldest first: date (\DateTime), sent, archived, from, to, text, locked and files (names) */
    private function getItems(string $box, array $ids, array $period): \Generator
    {
        $data = new UserData(Factory::getContainer()->get(DatabaseInterface::class));

        foreach ($data->getMessages($this->userId, '', $ids, $period) as $row) {
            // The same rules as in the lists of the mailbox. A message to oneself is in the inbox.
            $received = (int) $row->toid === $this->userId && !$row->totrash;
            $sent     = (int) $row->fromid === $this->userId && !$row->totrashoutbox && !$row->systemflag;
            $archived = $received && $row->archived;

            if (!match ($box) {
                'received' => $received,
                'sent'     => $sent,
                'archive'  => $archived,
                default    => $received || $sent,
            }) {
                continue;
            }

            $locked = \in_array((int) $row->cryptmode, [2, 4], true);
            $text   = $locked ? Text::_('COM_UDDEIM_DOWNLOAD_LOCKED') : \uddeIMbbcode_strip(stripslashes((string) \uddeIMgetMessage(
                $row->message, '', $row->cryptmode, $row->crypthash, $this->config->cryptkey
            )));

            yield (object) [
                'date'     => \uddeIMlocalDate($row->datum, $this->config),
                'longDate' => (string) \uddeLdate($row->datum, $this->config),
                'sent'     => !$received || $box === 'sent',
                'archived' => $archived,
                'from'     => $row->systemflag ? (string) $row->systemmessage : $this->getName($row, 'from'),
                'to'       => $this->getName($row, 'to'),
                'text'     => trim(mb_scrub((string) $text, 'UTF-8')),
                'locked'   => $locked,
                'files'    => $row->files,
            ];
        }
    }

    private function getName(object $row, string $side): string
    {
        return (string) \uddeIMevaluateUsername(
            $row->{$side . ($this->config->realnames ? 'name' : 'username')}, $row->{$side . 'id'}, $row->publicname
        );
    }

    private function now(): \DateTime
    {
        return \uddeIMlocalDate(\uddetime($this->config->timezone), $this->config);
    }

    private function writeHtml(\Generator $items, string $box, string $from, string $until): void
    {
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $app    = Factory::getApplication();
        $title  = $escape(Text::_('COM_UDDEIM_MESSAGEDOWNLOAD') . ' - ' . $app->get('sitename'));
        $day    = static fn (string $label, string $date): string => $date === '' ? '' : Text::_($label) . ' ' . HTMLHelper::_('date', $date, Text::_('DATE_FORMAT_LC4'), null);
        $about  = $escape(implode(' · ', array_filter([
            $app->getIdentity()->name,
            Text::_(self::BOXES[$box]),
            $day('COM_UDDEIM_DOWNLOAD_SINCE', $from),
            $day('COM_UDDEIM_DOWNLOAD_UNTIL', $until),
            \uddeLdate(\uddetime($this->config->timezone), $this->config),
        ])));
        $lang   = $app->getLanguage();
        ?>
<!DOCTYPE html>
<html lang="<?php echo $escape($lang->getTag()); ?>" dir="<?php echo $lang->isRtl() ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'">
<title><?php echo $title; ?></title>
<style>
body { max-width: 46rem; margin: 2rem auto; padding: 0 1rem; color: #1f2933; background: #fff; font: 1rem/1.5 system-ui, sans-serif; }
h1 { margin: 0; font-size: 1.5rem; }
header { margin-bottom: 1.5rem; }
header p, time, .files { color: #52606d; font-size: .875rem; }
header p { margin: .25rem 0; }
article { margin: 0 0 1rem; padding: .75rem 1rem; border: 1px solid #cbd2d9; border-radius: .5rem; }
article.sent { border-inline-start: 4px solid #2f6fab; }
article h2 { margin: 0; font-size: 1rem; }
article p { margin: .5rem 0 0; white-space: pre-wrap; overflow-wrap: anywhere; }
article p.locked { font-style: italic; }
@media screen { article { content-visibility: auto; contain-intrinsic-size: auto 8rem; } }
@media print { body { margin: 0; max-width: none; } article { break-inside: avoid; } }
</style>
</head>
<body>
<header>
<h1><?php echo $title; ?></h1>
<p><?php echo $about; ?></p>
</header>
<?php foreach ($items as $item) : ?>
<article<?php echo $item->sent ? ' class="sent"' : ''; ?>>
<h2><?php echo $escape($item->from . ' → ' . $item->to); ?></h2>
<time datetime="<?php echo $item->date->format('c'); ?>"><?php echo $escape($item->longDate); ?></time>
<p<?php echo $item->locked ? ' class="locked"' : ''; ?>><?php echo $escape($item->text); ?></p>
<?php if ($item->files) : ?>
<p class="files"><?php echo $escape(Text::_('COM_UDDEIM_DOWNLOAD_FILES') . ': ' . implode(', ', $item->files)); ?></p>
<?php endif; ?>
</article>
<?php endforeach; ?>
</body>
</html>
        <?php
    }

    private function writeCsv(\Generator $items): void
    {
        $out = fopen('php://output', 'w');
        // Excel expects the separator of the language, and recognises UTF-8 by the first bytes.
        $separator = str_starts_with(Factory::getApplication()->getLanguage()->getTag(), 'en-') ? ',' : ';';
        // A spreadsheet would run a text that starts with one of these characters as a formula.
        $safe = static fn (string $text): string => preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;

        fwrite($out, "\u{FEFF}");
        fputcsv($out, array_map([Text::class, '_'], [
            'COM_UDDEIM_DATE', 'COM_UDDEIM_DOWNLOAD_FROM', 'COM_UDDEIM_DOWNLOAD_TO', 'COM_UDDEIM_MESSAGE', 'COM_UDDEIM_DOWNLOAD_FILES', 'COM_UDDEIM_ARCHIVE',
        ]), $separator, '"', '');

        foreach ($items as $item) {
            fputcsv($out, [
                $item->date->format('Y-m-d H:i'), $safe($item->from), $safe($item->to), $safe($item->text),
                $safe(implode(', ', $item->files)), $item->archived ? Text::_('JYES') : '',
            ], $separator, '"', '');
        }

        fclose($out);
    }
}
