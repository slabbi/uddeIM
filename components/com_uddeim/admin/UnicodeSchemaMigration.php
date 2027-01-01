<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

/** Plan and apply the Unicode upgrade for the six active data tables. */
defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class UddeimUnicodeSchemaMigration
{
    // [type, nullable, empty-string default]; other defaults must be absent/NULL.
    private const TABLES = [
        'uddeim' => ['message'=>['text',false,false], 'systemmessage'=>['varchar(60)',true,false], 'crypthash'=>['varchar(32)',true,false], 'publicname'=>['text',true,false], 'publicemail'=>['text',true,false], 'origin'=>['varchar(30)',false,true]],
        'uddeim_blocks' => [],
        'uddeim_emn' => ['autorespondertext'=>['text',false,false], 'forumnoticesoff'=>['varchar(255)',false,true], 'overview'=>['varchar(100)',true,false]],
        'uddeim_userlists' => ['name'=>['varchar(40)',false,true], 'description'=>['text',false,false], 'userids'=>['text',false,false]],
        'uddeim_spam' => ['message'=>['text',false,false], 'reason'=>['varchar(100)',false,true]],
        'uddeim_attachments' => ['tempname'=>['text',false,false], 'filename'=>['text',false,false], 'fileid'=>['varchar(32)',false,false]],
    ];
    // Columns that an update adds: an older table does not have them yet.
    private const NEW_COLUMNS = ['uddeim' => ['origin'], 'uddeim_emn' => ['forumnoticesoff', 'overview'], 'uddeim_spam' => ['reason']];

    // ALTER TABLE ... CONVERT TO CHARACTER SET utf8mb4 also turns text into mediumtext. A larger column is fine.
    private static function fits(string $actual, string $type): bool
    {
        if ($type === 'text') return in_array($actual, ['text','mediumtext','longtext'], true);
        return preg_match('/\Avarchar\((\d+)\)\z/D', $actual, $size) && preg_match('/\d+/', $type, $needed) && (int)$size[1] >= (int)$needed[0];
    }

    private static function target(DatabaseInterface $db, string $collation): string
    {
        if (str_starts_with($collation, 'utf8mb4_')) return $collation;
        if (!preg_match('/\Autf8(?:mb3)?_(general_ci|unicode_ci|unicode_520_ci|bin|uca1400_ai_ci)\z/D', $collation, $m)) {
            throw new DomainException('Unsupported source collation.');
        }
        $target = 'utf8mb4_' . $m[1];
        $resolved = $db->setQuery("SELECT COLLATION(CONVERT('a' USING utf8mb4) COLLATE " . $target . ')')->loadResult();
        if (!in_array($resolved, [$target, $m[1]], true)) throw new DomainException('Unsupported target collation.');
        return $target;
    }

    public static function assertConnection(DatabaseInterface $db): void
    {
        $connection = $db->setQuery('SELECT @@character_set_client AS client, @@character_set_connection AS connection, @@character_set_results AS results')->loadAssoc();
        if (array_values($connection) !== ['utf8mb4','utf8mb4','utf8mb4']) throw new DomainException('Database connection must use utf8mb4.');
    }

    public static function inspect(DatabaseInterface $db): array
    {
        self::assertConnection($db);
        $plan = [];
        foreach (self::TABLES as $suffix => $expected) {
            $table = $db->getPrefix() . $suffix;
            if (!preg_match('/\A[A-Za-z0-9_]{1,64}\z/D', $table)) throw new DomainException('Unsupported table name.');
            $scope = 'TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . $db->quote($table);
            $meta = $db->setQuery('SELECT TABLE_TYPE, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE ' . $scope)->loadAssoc();
            if (!$meta || $meta['TABLE_TYPE'] !== 'BASE TABLE' || !in_array($meta['ENGINE'], ['MyISAM','InnoDB','Aria'], true)) throw new DomainException('Unsupported or missing data table: ' . $suffix);
            $cols = $db->setQuery('SELECT COLUMN_NAME, COLUMN_TYPE, CHARACTER_SET_NAME, COLLATION_NAME, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE ' . $scope . ' AND CHARACTER_SET_NAME IS NOT NULL ORDER BY ORDINAL_POSITION')->loadAssocList('COLUMN_NAME');
            foreach (self::NEW_COLUMNS[$suffix] ?? [] as $name) {
                if (!isset($cols[$name])) unset($expected[$name]);
            }
            if (array_diff_key($cols, $expected) || array_diff_key($expected, $cols)) throw new DomainException('Unexpected text columns: ' . $suffix);
            $clauses = [];
            $default = self::target($db, $meta['TABLE_COLLATION']);
            if ($default !== $meta['TABLE_COLLATION']) $clauses[] = 'DEFAULT CHARACTER SET utf8mb4 COLLATE ' . $default;
            foreach ($expected as $name => [$type,$nullable,$empty]) {
                $c = $cols[$name];
                $validDefault = $empty ? in_array($c['COLUMN_DEFAULT'], ['', "''"], true) : ($c['COLUMN_DEFAULT'] === null || ($nullable && $c['COLUMN_DEFAULT'] === 'NULL'));
                if (!self::fits(strtolower($c['COLUMN_TYPE']), $type) || $c['IS_NULLABLE'] !== ($nullable ? 'YES':'NO') || !$validDefault || $c['EXTRA'] !== '' || $c['COLUMN_COMMENT'] !== '' || !in_array($c['GENERATION_EXPRESSION'], [null,''], true) || !in_array($c['CHARACTER_SET_NAME'], ['utf8','utf8mb3','utf8mb4'], true)) throw new DomainException('Unexpected text column definition: ' . $suffix . '.' . $name);
                if ($c['CHARACTER_SET_NAME'] === 'utf8mb4') continue;
                $target = self::target($db, $c['COLLATION_NAME']);
                $indexes = $db->setQuery('SELECT INDEX_NAME, NON_UNIQUE, COLUMN_NAME, SUB_PART, INDEX_TYPE FROM information_schema.STATISTICS WHERE ' . $scope . ' AND COLUMN_NAME = ' . $db->quote($name))->loadAssocList();
                foreach ($indexes as $idx) {
                    if ($suffix !== 'uddeim_attachments' || $name !== 'fileid' || $idx['INDEX_NAME'] !== 'fileid' || (int)$idx['NON_UNIQUE'] !== 1 || $idx['SUB_PART'] !== null || $idx['INDEX_TYPE'] !== 'BTREE') throw new DomainException('Custom text index requires review.');
                }
                $clauses[] = 'MODIFY COLUMN ' . $db->quoteName($name) . ' ' . strtoupper($c['COLUMN_TYPE']) . ' CHARACTER SET utf8mb4 COLLATE ' . $target . ($nullable ? ' NULL DEFAULT NULL' : ' NOT NULL' . ($empty ? " DEFAULT ''" : ''));
            }
            if (!$clauses) continue;
            $triggers = $db->setQuery('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = ' . $db->quote($table))->loadResult();
            $foreign = $db->setQuery('SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE (TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . $db->quote($table) . ' AND REFERENCED_TABLE_NAME IS NOT NULL) OR (REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = ' . $db->quote($table) . ')')->loadResult();
            if ((int)$triggers || (int)$foreign) throw new DomainException('Custom triggers or foreign keys require review.');
            $plan[$suffix] = 'ALTER TABLE ' . $db->quoteName($table) . ' ' . implode(', ', $clauses);
        }
        return $plan;
    }
    /** Use the captured native connection: Joomla may reconnect and retry a query. */
    private static function scalar(\mysqli|\PDO $connection, string $sql): mixed
    {
        $result = $connection->query($sql);
        if ($result === false) throw new DomainException('Unicode migration database query failed.');
        if ($result instanceof \mysqli_result) {
            try { return $result->fetch_row()[0] ?? null; }
            finally { $result->free(); }
        }
        if ($result instanceof \PDOStatement) {
            try { return $result->fetchColumn(); }
            finally { $result->closeCursor(); }
        }
        throw new DomainException('Unexpected Unicode migration query result.');
    }

    private static function assertLock(DatabaseInterface $db, \mysqli|\PDO $connection, string $lock): void
    {
        if ($db->getConnection() !== $connection || (string)self::scalar($connection, 'SELECT IS_USED_LOCK(' . $lock . ') = CONNECTION_ID()') !== '1') {
            throw new DomainException('Unicode migration database session changed.');
        }
    }

    /** Serialize manual upgrades for this installation; ordinary message traffic is not locked here. */
    public static function migrateOnline(DatabaseInterface $db): bool
    {
        $db->connect();
        $connection = $db->getConnection();
        if (!($connection instanceof \mysqli) && !($connection instanceof \PDO && $connection->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql')) {
            throw new DomainException('Unsupported Unicode migration database connection.');
        }
        $database = self::scalar($connection, 'SELECT DATABASE()');
        if (!is_string($database) || $database === '') throw new DomainException('No Unicode migration database selected.');
        $lock = "'" . hash('sha256', 'uddeim-unicode:' . $database . ':' . $db->getPrefix()) . "'";
        $acquired = self::scalar($connection, 'SELECT GET_LOCK(' . $lock . ', 0)');
        if ((string)$acquired === '0') return false;
        if ((string)$acquired !== '1') throw new DomainException('Unicode migration lock unavailable.');
        $completed = false;
        try {
            $plan = self::inspect($db);
            while ($plan) {
                if (self::inspect($db) !== $plan) throw new DomainException('Unicode migration plan changed.');
                self::assertLock($db, $connection, $lock);
                $table = array_key_first($plan);
                // Do not let a driver retry DDL on a new session without the lock.
                $result = $connection instanceof \mysqli ? $connection->query($plan[$table]) : $connection->exec($plan[$table]);
                if ($result === false) throw new DomainException('Unicode migration table update failed.');
                unset($plan[$table]);
            }
            if (self::inspect($db) !== []) throw new DomainException('Unicode migration incomplete.');
            self::assertLock($db, $connection, $lock);
            $completed = true;
            return true;
        } finally {
            try {
                if ((string)self::scalar($connection, 'SELECT RELEASE_LOCK(' . $lock . ')') !== '1') throw new DomainException('Unicode migration lock was lost.');
            } catch (\Throwable $e) {
                // Preserve the original migration error if the connection has already failed.
                if ($completed) throw $e;
            }
        }
    }
}
