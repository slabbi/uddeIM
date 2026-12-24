<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Where attachments are stored and how they are kept in #__uddeim_attachments.
 *
 * A row links a file in the attachment folder to one message (mid). Several
 * rows may share a file (same fileid), for example a forwarded copy or a copy
 * to the sender. Rows with mid = -1 belong to a system message that waits for
 * the confirmation of the sender.
 */
final class Attachments
{
    /** Folder of the files, relative to the site root. */
    public const FOLDER = '/images/uddeimfiles';

    /** Message id of the files of a system message that is not confirmed yet. */
    public const PENDING = -1;

    /** A file of a system message that is not confirmed is kept this long. */
    private const PENDING_LIFETIME = 86400;

    /** Absolute path of the attachment folder. */
    public static function folder(): string
    {
        return JPATH_SITE . self::FOLDER;
    }

    /** Absolute path of a stored file; only its name is used. */
    public static function path(string $tempname): string
    {
        return self::folder() . '/' . basename($tempname);
    }

    /** Whether the stored file still exists. */
    public static function exists(string $tempname): bool
    {
        return $tempname !== '' && is_file(self::path($tempname));
    }

    /**
     * Stores the uploaded files for a message.
     *
     * The arrays are those of uddeIMhandleAttachments(), with the same keys.
     *
     * @param  int    $messageId  Message id, or PENDING for a system message that waits
     * @param  array  $paths      Full paths of the stored files
     * @param  array  $names      Original file names
     * @param  array  $fileIds    Random file ids
     * @param  array  $sizes      File sizes in bytes
     * @param  int    $date       Time stamp of the message
     */
    public static function store(int $messageId, array $paths, array $names, array $fileIds, array $sizes, int $date): void
    {
        $db = self::db();

        foreach ($paths as $key => $path) {
            $row = (object) [
                'mid'      => $messageId,
                'tempname' => basename((string) $path),
                'filename' => (string) ($names[$key] ?? ''),
                'fileid'   => (string) ($fileIds[$key] ?? ''),
                'size'     => (int) ($sizes[$key] ?? 0),
                'datum'    => $date,
            ];
            $db->insertObject('#__uddeim_attachments', $row);
        }
    }

    /**
     * All attachments of a message, in the order they were added.
     *
     * @return object[]
     */
    public static function forMessage(int $messageId): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = :mid')
            ->order($db->quoteName('id'))
            ->bind(':mid', $messageId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /** Number of attachments of a message. */
    public static function count(int $messageId): int
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select('COUNT(' . $db->quoteName('id') . ')')
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = :mid')
            ->bind(':mid', $messageId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    /**
     * The attachment a user may download, or null.
     *
     * Inbox: the user is the recipient and the message is not held back.
     * Outbox: the user is the sender.
     */
    public static function forDownload(string $box, int $userId, int $messageId, int $fileId): ?object
    {
        if ($box !== 'downloadInbox' && $box !== 'downloadOutbox') {
            return null;
        }

        $db = self::db();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName('#__uddeim_attachments', 'a'))
            ->join('INNER', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'))
            ->where([$db->quoteName('a.mid') . ' = :mid', $db->quoteName('a.id') . ' = :fileid'])
            ->bind(':mid', $messageId, ParameterType::INTEGER)
            ->bind(':fileid', $fileId, ParameterType::INTEGER)
            ->bind(':userid', $userId, ParameterType::INTEGER);

        if ($box === 'downloadOutbox') {
            $query->where($db->quoteName('b.fromid') . ' = :userid');
        } else {
            $query->where([$db->quoteName('b.delayed') . ' = 0', $db->quoteName('b.toid') . ' = :userid']);
        }

        return $db->setQuery($query, 0, 1)->loadObject() ?: null;
    }

    /**
     * Files of a system message that waits for confirmation, in upload order.
     *
     * @param  string[]  $fileIds
     *
     * @return object[]
     */
    public static function pending(array $fileIds): array
    {
        if (!$fileIds) {
            return [];
        }

        $db = self::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = ' . self::PENDING)
            ->whereIn($db->quoteName('fileid'), array_values($fileIds), ParameterType::STRING)
            ->order($db->quoteName('id'));

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Removes the waiting markers once the system message is sent; the files stay.
     *
     * @param  string[]  $fileIds
     */
    public static function forgetPending(array $fileIds): void
    {
        if (!$fileIds) {
            return;
        }

        $db = self::db();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = ' . self::PENDING)
            ->whereIn($db->quoteName('fileid'), array_values($fileIds), ParameterType::STRING);
        $db->setQuery($query)->execute();
    }

    /**
     * Removes waiting files and their markers.
     *
     * @param  string[]|null  $fileIds  Only these files; null removes all waiting files
     */
    public static function removePending(?array $fileIds = null): void
    {
        if ($fileIds !== null && !$fileIds) {
            return;
        }

        $db = self::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = ' . self::PENDING);

        if ($fileIds !== null) {
            $query->whereIn($db->quoteName('fileid'), array_values($fileIds), ParameterType::STRING);
        }

        $rows = $db->setQuery($query)->loadObjectList() ?: [];

        if (!$rows) {
            return;
        }

        foreach ($rows as $row) {
            self::deleteFile((string) $row->tempname);
        }

        $delete = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = ' . self::PENDING);

        if ($fileIds !== null) {
            $delete->whereIn($db->quoteName('fileid'), array_values($fileIds), ParameterType::STRING);
        }

        $db->setQuery($delete)->execute();
    }

    /**
     * Files that no longer belong to any message, one row per file.
     *
     * A file of a system message that waits for confirmation counts only after one day.
     *
     * @param  int  $now  Current uddeIM time stamp
     *
     * @return object[] Rows with id, filename, tempname and fileid
     */
    public static function unused(int $now): array
    {
        $db = self::db();
        $since = $now - self::PENDING_LIFETIME;
        $query = $db->getQuery(true)
            ->select([
                'MIN(' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('id'),
                'MIN(' . $db->quoteName('a.filename') . ') AS ' . $db->quoteName('filename'),
                'MIN(' . $db->quoteName('a.tempname') . ') AS ' . $db->quoteName('tempname'),
                $db->quoteName('a.fileid'),
            ])
            ->from($db->quoteName('#__uddeim_attachments', 'a'))
            ->join('LEFT', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'))
            ->where('(' . $db->quoteName('a.mid') . ' <> ' . self::PENDING . ' OR ' . $db->quoteName('a.datum') . ' < :since)')
            ->group($db->quoteName('a.fileid'))
            ->having('COUNT(' . $db->quoteName('b.id') . ') = 0')
            ->bind(':since', $since, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /** Deletes the files that no longer belong to any message, and their rows. */
    public static function pruneUnused(int $now): void
    {
        $db = self::db();

        foreach (self::unused($now) as $row) {
            self::deleteFile((string) $row->tempname);
            $fileId = (string) $row->fileid;
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim_attachments'))
                ->where($db->quoteName('fileid') . ' = :fileid')
                ->bind(':fileid', $fileId);
            $db->setQuery($query)->execute();
        }
    }

    /**
     * Whether an uploaded file passes Joomla's own check for unsafe files, the
     * same check as in the Media Manager: no forbidden extension anywhere in the
     * name (such as "photo.php.jpg"), no PHP code in the content, and no PHP
     * files inside an archive.
     *
     * @param  array  $file  One uploaded file (name, type, tmp_name, error, size)
     */
    public static function isSafeUpload(array $file): bool
    {
        return InputFilter::isSafeFile($file);
    }

    /**
     * Sends a stored file to the browser as a download and ends the request.
     *
     * @param  object  $row  Row of #__uddeim_attachments
     * @param  string  $mimeType  Content type of the file
     *
     * @throws \RuntimeException  404 when the file no longer exists
     */
    public static function send(object $row, string $mimeType): void
    {
        $tempname = (string) $row->tempname;

        if (!self::exists($tempname)) {
            throw new \RuntimeException(\defined('_UDDEIM_ATT_FILENOTEXISTS') ? strip_tags(_UDDEIM_ATT_FILENOTEXISTS) : 'File not found', 404);
        }

        $name = (string) $row->filename;
        $asciiName = preg_replace('/[^\x20-\x7E]|["\\\\%]/', '_', $name);
        $path = self::path($tempname);
        $app = Factory::getApplication();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $app->setHeader('Content-Type', $mimeType, true);
        $app->setHeader('Content-Disposition', 'attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($name), true);
        $app->setHeader('Content-Length', (string) filesize($path), true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->setHeader('Cache-Control', 'private, no-cache, must-revalidate', true);
        $app->setHeader('Expires', '0', true);
        $app->sendHeaders();
        readfile($path);
        $app->close();
    }

    /** Deletes a stored file, if it exists. */
    public static function deleteFile(string $tempname): void
    {
        if (self::exists($tempname)) {
            unlink(self::path($tempname));
        }
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
