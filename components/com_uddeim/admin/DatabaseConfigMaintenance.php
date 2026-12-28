<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Narrow maintenance writes on the active configuration row.
 * Manual configuration snapshots are intentionally not offered, matching Joomla core.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class DatabaseConfigMaintenance
{
    public function __construct(private \Joomla\Database\DatabaseInterface $db, private DatabaseConfigReader $reader) {}

    private function transaction(callable $work): mixed
    {
        $this->db->transactionStart();
        try {
            $raw = $this->reader->storedPayload($this->db->setQuery('SELECT payload,config_version FROM ' . $this->db->quoteName('#__uddeim_config') . ' WHERE id=1 FOR UPDATE')->loadAssoc());
            $active = $this->reader->validate(json_decode($raw, true, 512, JSON_THROW_ON_ERROR));
            $result = $work($active);
            $this->db->transactionCommit();
            return $result;
        } catch (Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }

    /** The historical importer may only change its own completion marker. */
    public function markImportCompleted(): void
    {
        $this->transaction(function ($active) {
            if ($active['pmsimportdone'] === 1) return;
            $active['pmsimportdone'] = 1;
            $payload = json_encode($this->reader->validate($active), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            $q = $this->db->getQuery(true)->update($this->db->quoteName('#__uddeim_config'))
                ->set($this->db->quoteName('payload').' = :payload')->where('id = 1')->bind(':payload', $payload);
            $this->db->setQuery($q)->execute();
        });
    }
}
