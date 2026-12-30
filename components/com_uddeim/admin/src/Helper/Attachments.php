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
    /** See isDangerousType(). */
    private const DANGEROUS_TYPES = [
        'ade', 'apk', 'app', 'appx', 'atom', 'bat', 'chm', 'cmd', 'com', 'cpl', 'deb', 'dll', 'dmg', 'docm', 'dotm', 'exe', 'gadget', 'hta', 'htm',
        'html', 'img', 'inf', 'iso', 'jar', 'js', 'jse', 'lnk', 'mht', 'mhtml', 'mjs', 'msc', 'msi', 'msix', 'msp', 'pif', 'pkg', 'potm',
        'ppam', 'ppsm', 'pptm', 'ps1', 'psm1', 'py', 'rdf', 'reg', 'rpm', 'rss', 'scf', 'scr', 'sh', 'shtml', 'svg', 'svgz', 'swf', 'sys', 'url', 'vb',
        'vbe', 'vbs', 'vhd', 'vhdx', 'wsc', 'wsf', 'wsh', 'xht', 'xhtml', 'xlam', 'xll', 'xlsm', 'xltm', 'xml', 'xsl',
        'xslt',
    ];

    public const FOLDER = '/images/uddeimfiles';

    /** File in a folder outside the website that tells which site uses it, see isForeign(). */
    private const OWNER_FILE = '.uddeim-site';

    /** Files in the attachment folder that are not attachments. */
    private const OWN_FILES = ['index.html', '.htaccess', self::OWNER_FILE];

    /** Message id of the files of a system message that is not confirmed yet. */
    public const PENDING = -1;

    /** A file of a system message that is not confirmed is kept this long. */
    private const PENDING_LIFETIME = 86400;

    /** Folder chosen in the settings; null until it is read. */
    private static ?string $configured = null;

    /** @var int[] Number of attachments per message, see preloadCounts() */
    private static array $counts = [];

    /** Absolute path of the attachment folder. */
    public static function folder(): string
    {
        $folder = self::configuredFolder();

        return $folder === '' ? JPATH_SITE . self::FOLDER : $folder;
    }

    /** Whether the files are in the standard folder inside the website (/images/uddeimfiles). */
    public static function isStandardFolder(): bool
    {
        return self::configuredFolder() === '';
    }

    /**
     * Folder from the setting "attachmentfolder": '' for the standard folder,
     * otherwise an absolute path, normally outside the website.
     */
    public static function configuredFolder(): string
    {
        if (self::$configured === null) {
            $db = self::db();
            $query = $db->getQuery(true)
                ->select($db->quoteName('payload'))
                ->from($db->quoteName('#__uddeim_config'))
                ->where($db->quoteName('id') . ' = 1');
            $payload = json_decode((string) $db->setQuery($query)->loadResult(), true);
            $folder = \is_array($payload) ? (string) ($payload['attachmentfolder'] ?? '') : '';
            self::$configured = rtrim($folder, '/\\');
        }

        return self::$configured;
    }

    /**
     * Whether the folder outside the website belongs to another site.
     *
     * A copy of a site has the same path in its settings, but its messages are
     * its own: a file that the copy no longer needs can still be in use on the
     * original site. After a move to another server the answer is also true,
     * until an administrator confirms the folder with claim().
     */
    public static function isForeign(): bool
    {
        $file = self::folder() . '/' . self::OWNER_FILE;

        return !self::isStandardFolder() && is_file($file) && trim((string) @file_get_contents($file)) !== self::siteId();
    }

    /** Marks the folder outside the website as the folder of this site. */
    public static function claim(): bool
    {
        return self::isStandardFolder() || @file_put_contents(self::folder() . '/' . self::OWNER_FILE, self::siteId() . "\n") !== false;
    }

    /** Marks the folder, unless a site already uses it. */
    private static function claimUnused(): void
    {
        if (!self::isStandardFolder() && !is_file(self::folder() . '/' . self::OWNER_FILE)) {
            self::claim();
        }
    }

    /** The location of the website and its tables. A copy differs in at least one of these. */
    private static function siteId(): string
    {
        return hash('sha256', (realpath(JPATH_ROOT) ?: JPATH_ROOT) . '|' . Factory::getApplication()->get('db') . '|' . self::db()->getPrefix());
    }

    /**
     * Problem with the folder that an administrator has to solve.
     *
     * @return string  '' or a language key
     */
    public static function problem(): string
    {
        if (self::isForeign()) {
            return 'COM_UDDEIM_ATTFOLDER_FOREIGN';
        }

        // The newest files are enough to see that the folder is wrong.
        $names = self::storedNames(20);

        if ($names && (!is_writable(self::folder()) || !self::countFiles($names, self::folder()))) {
            return 'COM_UDDEIM_ATTFOLDER_MISSING';
        }

        return '';
    }

    /** Number of attachment files in the folder. */
    public static function fileCount(): int
    {
        return \count(self::filesIn(self::folder()));
    }

    /** @return string[] Names of the attachment files in a folder */
    private static function filesIn(string $folder): array
    {
        $names = [];

        if (is_dir($folder)) {
            foreach (new \FilesystemIterator($folder, \FilesystemIterator::SKIP_DOTS) as $entry) {
                if ($entry->isFile() && !\in_array($entry->getFilename(), self::OWN_FILES, true)) {
                    $names[] = $entry->getFilename();
                }
            }
        }

        return $names;
    }

    /** @return string[] Names of the stored files according to the database, the newest first */
    private static function storedNames(int $limit = 0): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select($db->quoteName('tempname'))
            ->from($db->quoteName('#__uddeim_attachments'))
            ->order($db->quoteName('id') . ' DESC');

        return array_unique($db->setQuery($query, 0, $limit)->loadColumn() ?: []);
    }

    /** Number of these files that are in the folder. */
    private static function countFiles(array $names, string $folder): int
    {
        return \count(array_filter($names, static fn ($name): bool => $name !== '' && is_file($folder . '/' . basename((string) $name))));
    }

    /**
     * Uses a folder that already holds the files, for example after the site
     * moved to another server. Only when none of the files is in the current
     * folder; otherwise the files have to be moved.
     *
     * @return int[]|null  Number of files found and expected, null when this does not apply
     *
     * @throws \RuntimeException  With a language key as message
     */
    public static function adopt(string $target): ?array
    {
        $target = rtrim(trim($target), '/\\');

        if (self::checkTarget($target) !== 'COM_UDDEIM_ATTFOLDER_ERROR_NOTEMPTY') {
            return null;
        }

        $names = self::storedNames();
        $found = self::countFiles($names, $target);

        if (!$found || self::countFiles($names, self::folder())) {
            return null;
        }

        if (!self::ensureFolder(true, $target)) {
            throw new \RuntimeException('COM_UDDEIM_ATTFOLDER_ERROR_CREATE');
        }

        self::storeFolder($target);
        self::claimUnused();

        return [$found, \count($names)];
    }

    /** Forget the folder read from the settings, after it was changed. */
    public static function clearFolderCache(): void
    {
        self::$configured = null;
    }

    /**
     * Creates the attachment folder when it does not exist, with an empty
     * index.html and, unless downloads are unprotected, a .htaccess that
     * blocks direct access on Apache.
     */
    public static function ensureFolder(bool $protect = true, ?string $folder = null): bool
    {
        $folder ??= self::folder();

        if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
            return false;
        }

        if (!is_file($folder . '/index.html')) {
            @file_put_contents($folder . '/index.html', "<!DOCTYPE html>\n<html><head><title></title></head><body></body></html>\n");
        }

        if ($protect && !is_file($folder . '/.htaccess')) {
            @file_put_contents($folder . '/.htaccess', "deny from all\n");
        }

        return is_dir($folder) && is_writable($folder);
    }

    /**
     * Checks a folder that the files should move to.
     *
     * @return string  '' when it can be used, otherwise a language key with the reason
     */
    public static function checkTarget(string $target): string
    {
        $target = rtrim(trim($target), '/\\');

        if ($target === '') {
            return self::isStandardFolder() ? 'COM_UDDEIM_ATTFOLDER_ERROR_SAME' : '';
        }

        $real = static fn (string $path): string => str_replace('\\', '/', rtrim((string) (realpath($path) ?: $path), '/\\'));
        $root = $real(JPATH_ROOT);

        if (!preg_match('#^([a-zA-Z]:)?[/\\\\]#', $target) || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $target)) {
            return 'COM_UDDEIM_ATTFOLDER_ERROR_ABSOLUTE';
        }

        $existing = $target;
        while (!is_dir($existing) && \dirname($existing) !== $existing) {
            $existing = \dirname($existing);
        }
        $resolved = $real($existing) . substr(str_replace('\\', '/', $target), \strlen(str_replace('\\', '/', $existing)));

        if ($resolved === $root || str_starts_with($resolved . '/', $root . '/')) {
            return 'COM_UDDEIM_ATTFOLDER_ERROR_INSIDE';
        }

        if ($resolved === $real(self::folder())) {
            return 'COM_UDDEIM_ATTFOLDER_ERROR_SAME';
        }

        if (is_dir($target)) {
            foreach (new \FilesystemIterator($target, \FilesystemIterator::SKIP_DOTS) as $entry) {
                if (!\in_array($entry->getFilename(), self::OWN_FILES, true)) {
                    return 'COM_UDDEIM_ATTFOLDER_ERROR_NOTEMPTY';
                }
            }
        }

        return '';
    }

    /**
     * Moves all files from the current folder to $target and stores $target as
     * the new folder ('' = back to the standard folder). The files are copied
     * first; only when every copy is complete is the setting changed and are
     * the old files removed, unless another site uses them. On a failure the
     * copies are removed again and nothing changes.
     *
     * @return int  Number of files moved
     *
     * @throws \RuntimeException  With a language key as message
     */
    public static function move(string $target, bool $protect): int
    {
        $target = rtrim(trim($target), '/\\');
        $reason = self::checkTarget($target);

        if ($reason !== '') {
            throw new \RuntimeException($reason);
        }

        $from = self::folder();
        $to = $target === '' ? JPATH_SITE . self::FOLDER : $target;

        if (!self::ensureFolder($protect || $target !== '', $to)) {
            throw new \RuntimeException('COM_UDDEIM_ATTFOLDER_ERROR_CREATE');
        }

        $names = self::filesIn($from);
        $foreign = self::isForeign();
        $copied = [];

        foreach ($names as $name) {
            if (!@copy($from . '/' . $name, $to . '/' . $name) || filesize($from . '/' . $name) !== filesize($to . '/' . $name)) {
                foreach ($copied as $done) {
                    @unlink($to . '/' . $done);
                }
                @unlink($to . '/' . $name);

                throw new \RuntimeException('COM_UDDEIM_ATTFOLDER_ERROR_COPY');
            }
            $copied[] = $name;
        }

        try {
            self::storeFolder($target);
        } catch (\RuntimeException $e) {
            foreach ($copied as $done) {
                @unlink($to . '/' . $done);
            }

            throw $e;
        }

        self::claim();

        // The other site still needs its files.
        if (!$foreign) {
            foreach ($names as $name) {
                @unlink($from . '/' . $name);
            }
            @unlink($from . '/' . self::OWNER_FILE);
        }

        return \count($names);
    }

    /** Stores the setting "attachmentfolder" in the configuration. */
    private static function storeFolder(string $folder): void
    {
        $db = self::db();
        $db->transactionStart();

        try {
            $query = $db->getQuery(true)
                ->select($db->quoteName('payload'))
                ->from($db->quoteName('#__uddeim_config'))
                ->where($db->quoteName('id') . ' = 1');
            $payload = json_decode((string) $db->setQuery($query . ' FOR UPDATE')->loadResult(), true, 512, JSON_THROW_ON_ERROR);
            $payload['attachmentfolder'] = $folder;
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            $update = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim_config'))
                ->set($db->quoteName('payload') . ' = :payload')
                ->where($db->quoteName('id') . ' = 1')
                ->bind(':payload', $json);
            $db->setQuery($update)->execute();
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw new \RuntimeException('COM_UDDEIM_ATTFOLDER_ERROR_SAVE', 0, $e);
        }

        self::$configured = $folder;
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
        self::claimUnused();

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

    /** Count the attachments of a list of messages at once. After that, count() needs no query for them. */
    public static function preloadCounts(array $messageIds): void
    {
        $messageIds = array_map('intval', $messageIds);

        if (!$messageIds) {
            return;
        }

        $db = self::db();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('mid'), 'COUNT(' . $db->quoteName('id') . ') AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim_attachments'))
            ->whereIn($db->quoteName('mid'), $messageIds)
            ->group($db->quoteName('mid'));
        $found = $db->setQuery($query)->loadAssocList('mid', 'number');
        self::$counts = array_map('intval', $found) + array_fill_keys($messageIds, 0);
    }

    /** Number of attachments of a message. */
    public static function count(int $messageId): int
    {
        if (isset(self::$counts[$messageId])) {
            return self::$counts[$messageId];
        }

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

    /** Deletes the files that no longer belong to any message, and their rows. Not when another site uses the folder. */
    public static function pruneUnused(int $now): void
    {
        if (self::isForeign()) {
            return;
        }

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

    /** Programs, scripts and web pages: no direct links, and an administrator cannot download these from a reported message. */
    public static function isDangerousType(string $filename): bool
    {
        // Windows ignores dots and spaces at the end of a name.
        $extension = strtolower(pathinfo(rtrim($filename, ". \t\n\r\0\x0B"), PATHINFO_EXTENSION));

        return \in_array($extension, self::DANGEROUS_TYPES, true);
    }

    /**
     * Check a stored file again before an administrator downloads it. It can be older than the checks for uploads.
     * This is not a virus scanner.
     *
     * @param  object  $row  Row of #__uddeim_attachments
     */
    public static function isSafeForAdministrator(object $row): bool
    {
        $name = (string) $row->filename;

        if (self::isDangerousType($name)) {
            return false;
        }

        if (!self::exists((string) $row->tempname)) {
            return true;    // send() tells that the file does not exist
        }

        $path = self::path((string) $row->tempname);

        // The content of a picture has to be a picture.
        if (\in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true) && !@getimagesize($path)) {
            return false;
        }

        return self::isSafeUpload(['name' => $name, 'type' => '', 'tmp_name' => $path, 'error' => 0, 'size' => (int) filesize($path)]);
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

    /** Deletes a stored file, if it exists and no other site uses the folder. */
    public static function deleteFile(string $tempname): void
    {
        if (self::exists($tempname) && !self::isForeign()) {
            unlink(self::path($tempname));
        }
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
