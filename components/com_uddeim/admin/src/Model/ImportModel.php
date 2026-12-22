<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Import of messages from other private message components.
 *
 * The importers for the 15 components of the Joomla 1.0/1.5 era were removed: none of
 * those components installs on a current Joomla version, so they could not be tested.
 * Add a source to SOURCES only after its importer has been tested against a real
 * installation on a supported Joomla version. Format:
 *
 *     type => ['name' => 'Component x.y - Author', 'table' => '#__table', 'count' => 'SELECT ...', 'method' => 'importComponent']
 *
 * The method receives ($start, $count, $config) and imports all messages ($count = 0)
 * or one batch of self::BATCH messages starting at $start.
 */
class ImportModel extends BaseDatabaseModel
{
    /** Messages per partial import, as offered on the Import page. */
    public const BATCH = 5000;

    /** @var array<int, array{name: string, table: string, count: string, method: string}> */
    private const SOURCES = [];

    /**
     * Supported components found in the database, with their number of messages.
     *
     * @return array<int, int> type => message count
     */
    public function getSources(): array
    {
        $db      = $this->getDatabase();
        $tables  = $db->getTableList();
        $prefix  = $db->getPrefix();
        $sources = [];

        foreach (self::SOURCES as $type => $source) {
            if (\in_array(str_replace('#__', $prefix, $source['table']), $tables, true)) {
                $sources[$type] = (int) $db->setQuery($source['count'])->loadResult();
            }
        }

        return $sources;
    }

    /** Display name of a source. */
    public function getSourceName(int $type): string
    {
        return self::SOURCES[$type]['name'] ?? '';
    }

    /**
     * Import all messages of one source ($count = 0) or one batch of
     * self::BATCH messages starting at $start, then record that an import was done.
     */
    public function import(int $type, int $start, int $count, object $config): void
    {
        if (!isset(self::SOURCES[$type])) {
            throw new \InvalidArgumentException('Unknown import source.');
        }

        $this->{self::SOURCES[$type]['method']}($start, $count, $config);

        // Persist only the import completion flag, not the normalized runtime configuration.
        $database = $this->getDatabase();
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigMaintenance.php';
        (new \DatabaseConfigMaintenance($database, new \DatabaseConfigReader($database, $config)))->markImportCompleted();
        $config->pmsimportdone = 1;
    }
}
