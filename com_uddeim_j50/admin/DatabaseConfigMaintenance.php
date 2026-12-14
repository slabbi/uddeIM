<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Configuration snapshots, not message backups.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
final class DatabaseConfigMaintenance
{
    public function __construct(private \Joomla\Database\DatabaseInterface $db, private DatabaseConfigReader $reader) {}

    public function listing(): array
    {
        return $this->db->setQuery('SELECT id,description,created_at,config_version FROM ' . $this->db->quoteName('#__uddeim_config_backups') . ' ORDER BY id DESC')->loadAssocList();
    }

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

    private function snapshot(array $active, string $description): int
    {
        $payload = json_encode($active, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        $version = UddeimConfigDefaults::CONFIG_VERSION;
        $q = $this->db->getQuery(true)->insert($this->db->quoteName('#__uddeim_config_backups'))
            ->columns([$this->db->quoteName('description'), $this->db->quoteName('payload'), $this->db->quoteName('config_version')])
            ->values(':description, :payload, :version')->bind(':description', $description)->bind(':payload', $payload)->bind(':version', $version);
        $this->db->setQuery($q)->execute();
        return (int)$this->db->insertid();
    }

    public function backup(string $description): int
    {
        $description = trim($description);
        if ($description === '' || !mb_check_encoding($description, 'UTF-8') || mb_strlen($description, 'UTF-8') > 255) {
            throw new DomainException('Enter a description of 1 to 255 characters.');
        }
        return $this->transaction(fn($active) => $this->snapshot($active, $description));
    }

    private function target(int $id): string
    {
        if ($id < 1) throw new DomainException('Select a backup.');
        $q = $this->db->getQuery(true)->select($this->db->quoteName(['payload','config_version']))
            ->from($this->db->quoteName('#__uddeim_config_backups'))->where('id = :id')->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);
        return $this->reader->storedPayload($this->db->setQuery($q)->loadAssoc());
    }

    public function restore(int $id): int
    {
        return $this->transaction(function ($active) use ($id) {
            // An older snapshot does not express a preference for a newly introduced setting.
            $target = $this->reader->completeHistorical(json_decode($this->target($id), true, 512, JSON_THROW_ON_ERROR), $active);
            if ($active['cryptkey'] !== $target['cryptkey']) throw new DomainException('Separate key recovery policy required.');
            // CAPTCHA keys are not message encryption keys. Restore the reviewed pair
            // with the snapshot, validating changed values before creating the safety backup.
            require_once __DIR__.'/DatabaseConfigWriter.php';
            if ($active['cryptmode'] !== $target['cryptmode']) {
                DatabaseConfigWriter::validateCryptmodeReplacement($target['cryptmode'], $active['cryptkey']);
            }
            foreach (['recaptchaprv', 'recaptchapub'] as $name) {
                if ($active[$name] !== $target[$name]) DatabaseConfigWriter::validateRecaptchaReplacement($target[$name]);
            }
            $undo = $this->snapshot($active, 'Before restore');
            $payload = json_encode($target, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            $q = $this->db->getQuery(true)->update($this->db->quoteName('#__uddeim_config'))
                ->set($this->db->quoteName('payload').' = :payload')->where('id = 1')->bind(':payload', $payload);
            $this->db->setQuery($q)->execute();
            return $undo;
        });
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

    public function delete(int $id): void
    {
        $this->transaction(function ($active) use ($id) {
            $this->target($id);
            $q = $this->db->getQuery(true)->delete($this->db->quoteName('#__uddeim_config_backups'))
                ->where('id = :id')->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);
            $this->db->setQuery($q)->execute();
        });
    }
}
