<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Staged configuration initialization and migration.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class ConfigInstallStorage
{
    public function __construct(private \Joomla\Database\DatabaseInterface $db, private DatabaseConfigReader $reader, private ?\Closure $progress = null) {}
    private function name(string $suffix): string {return $this->db->quoteName('#__uddeim_config'.$suffix);}
    private function sql(string $sql): void {$this->db->setQuery($sql)->execute();}
    private function payload(array $values): string {return $this->db->quote(json_encode($this->reader->validate($values),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION));}
    public function prepare(string $mode, array $values): void
    {
        $this->stage($mode, $values);
        $this->publish($mode);
    }

    public function stage(string $mode, array $values): void
    {
        $shape=ConfigInstallState::inspect($this->db)['state'];
        if (($mode==='fresh' && $shape!=='empty_schema')||($mode==='migration' && $shape!=='legacy_shape')||!in_array($mode,['fresh','migration'],true)) throw new DomainException('Unexpected install state');
        $active=$this->payload($values);
        $version=$this->db->quote(UddeimConfigDefaults::CONFIG_VERSION);
        $historical=null;
        if ($mode==='migration') {
            $rows=$this->db->setQuery('SELECT varname,value FROM '.$this->name(''). ' ORDER BY varname')->loadAssocList('varname','value');
            if ($rows!==[]) $historical=$this->payload($this->reader->importLegacy($rows));
        }
        // Prevalidate before DDL. Unexpected interruption leaves staging for explicit review.
        $this->sql('CREATE TABLE '.$this->name('_stage').' (id TINYINT PRIMARY KEY,payload LONGTEXT NOT NULL,config_version VARCHAR(16) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->sql('CREATE TABLE '.$this->name('_backups_stage').' (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,description VARCHAR(255) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,payload LONGTEXT NOT NULL,config_version VARCHAR(16) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->sql('INSERT INTO '.$this->name('_stage').' (id,payload,config_version) VALUES (1,'.$active.','.$version.')');
        if ($mode==='migration') $this->sql('INSERT INTO '.$this->name('_backups_stage').' (description,payload,config_version) VALUES ('.$this->db->quote('Before migration').','.$active.','.$version.')');
        if ($historical!==null) $this->sql('INSERT INTO '.$this->name('_backups_stage').' (description,payload,config_version) VALUES ('.$this->db->quote('Imported legacy backup').','.$historical.','.$version.')');
        $this->validateMetadata('_stage','_backups_stage');
        $this->validateRows('_stage','_backups_stage');
        if ($this->progress !== null) ($this->progress)('staging_validated');
    }

    /** Publish only an already validated staging layout. */
    private function publish(string $mode): void
    {
        $this->validateMetadata('_stage','_backups_stage');
        $this->validateRows('_stage','_backups_stage');
        // Publication is separate from application file replacement; not full installer atomicity.
        $rename=($mode==='migration'?$this->name(''). ' TO '.$this->name('_legacy').', ':'').$this->name('_stage').' TO '.$this->name('').', '.$this->name('_backups_stage').' TO '.$this->name('_backups');
        $this->sql('RENAME TABLE '.$rename);
        $this->validatePublished();
        if ($this->progress !== null) ($this->progress)('published_validated');
    }
    /** Read-only review of the one supported recovery boundary: complete migration staging. */
    public function reviewStagedMigration(array $values): string
    {
        $tables=ConfigInstallState::inspect($this->db)['tables'];
        if (!isset($tables['uddeim_config_stage'],$tables['uddeim_config_backups_stage']) || count($tables)!==3 ||
            ConfigInstallState::classify(array_intersect_key($tables,['uddeim_config'=>true]))!=='legacy_shape')
            throw new DomainException('Unexpected recovery table layout');
        $this->validateMetadata('_stage','_backups_stage');
        $this->validateRows('_stage','_backups_stage');
        $values=$this->reader->validate($values);
        $legacy=$this->db->setQuery('SELECT varname,value FROM '.$this->name(''). ' ORDER BY varname')->loadAssocList();
        $old=array_column($legacy,'value','varname');
        if (count($old)!==count($legacy)) throw new DomainException('Duplicate legacy row');
        $active=$this->db->setQuery('SELECT id,payload,config_version FROM '.$this->name('_stage').' ORDER BY id')->loadAssocList();
        $backups=$this->db->setQuery('SELECT id,description,created_at,payload,config_version FROM '.$this->name('_backups_stage').' ORDER BY id')->loadAssocList();
        $expected=[$values]; $labels=['Before migration'];
        if ($old!==[]) { $expected[]=$this->reader->importLegacy($old); $labels[]='Imported legacy backup'; }
        if ($this->reader->validate(json_decode($active[0]['payload'],true,512,JSON_THROW_ON_ERROR))!==$values || count($backups)!==count($expected)) throw new DomainException('Staged values differ from original');
        foreach ($backups as $i=>$row) {
            if ((string)$row['id']!==(string)($i+1) || $row['description']!==$labels[$i] ||
                $this->reader->validate(json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR))!==$expected[$i]) throw new DomainException('Staged snapshot differs from original');
        }
        return hash('sha256',json_encode([$legacy,$active,$backups],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION));
    }

    public function resumeStagedMigration(array $values,string $approvedDigest): void
    {
        if ($this->reviewStagedMigration($values)!==$approvedDigest) throw new DomainException('Approved staging has changed');
        if ($this->progress !== null) ($this->progress)('staging_validated');
        $this->publish('migration');
    }

    private function validateRows(string $active, string $backups, bool $allowAdditions = false, bool $allowUnversioned = false): void
    {
        $rows=$this->db->setQuery('SELECT * FROM '.$this->name($active))->loadAssocList();
        if (count($rows)!==1||(string)$rows[0]['id']!=='1') throw new DomainException('Expected one active row');
        $check = function (array $row) use ($allowUnversioned): array {
            // Only installer validation accepts pre-versioned or interrupted migration rows.
            if (!$allowUnversioned || ($row['config_version'] ?? null) !== null) $this->reader->storedPayload($row);
            return json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        };
        $values=$check($rows[0]);
        if ($allowAdditions) $this->reader->completeHistorical($values);
        else $this->reader->validate($values);
        foreach ($this->db->setQuery('SELECT * FROM '.$this->name($backups))->loadAssocList() as $row) {
            $this->reader->completeHistorical($check($row));
        }
    }
    public function validatePublished(bool $allowAdditions = false, bool $allowUnversioned = false): void
    {
        if (ConfigInstallState::inspect($this->db)['state']!=='database_shape') throw new DomainException('Unexpected published shape');
        $this->validateMetadata('','_backups',$allowUnversioned);
        $this->validateRows('','_backups',$allowAdditions,$allowUnversioned);
    }

    /** DDL commits implicitly. Validate both tables before each step; retry partial migration safely. */
    private function upgradeVersionColumns(): void
    {
        $this->validatePublished(true,true);
        foreach (['','_backups'] as $suffix) {
            $columns=$this->db->setQuery('SHOW FULL COLUMNS FROM '.$this->name($suffix))->loadAssocList('Field');
            if (!isset($columns['config_version'])) {
                $this->sql('ALTER TABLE '.$this->name($suffix).' ADD config_version VARCHAR(16) NULL');
                $columns=$this->db->setQuery('SHOW FULL COLUMNS FROM '.$this->name($suffix))->loadAssocList('Field');
            }
            $this->validatePublished(true,true);
            if ($columns['config_version']['Null']==='YES') {
                $this->sql('UPDATE '.$this->name($suffix).' SET config_version='.$this->db->quote(UddeimConfigDefaults::CONFIG_VERSION).' WHERE config_version IS NULL');
                $this->sql('ALTER TABLE '.$this->name($suffix).' MODIFY config_version VARCHAR(16) NOT NULL');
            }
        }
        $this->validatePublished(true);
    }

    /**
     * Remember the message key from an older settings file, when stored messages need it.
     * uddeIM 5.6.3 replaces the settings of 4.0 to 5.2 and keeps the file as config.class_bak.php.
     */
    public function rememberFileKey(string $source): void
    {
        if (!preg_match("/^\s*var \\\$cryptkey\s*=\s*'((?:[^'\\\\]|\\\\.)*)';/m", $source, $match)) return;
        $key = preg_replace("/\\\\(['\\\\])/", '$1', $match[1]);
        if ($key === '' || !mb_check_encoding($key, 'UTF-8')) return;
        $used = $this->db->setQuery('SELECT COUNT(*) FROM '.$this->db->quoteName('#__uddeim').' WHERE cryptmode=1 AND crypthash='.$this->db->quote(md5($key)))->loadResult();
        if ((int)$used === 0) return;
        $this->db->transactionStart();
        try {
            $values = $this->reader->validate(json_decode((string)$this->db->setQuery('SELECT payload FROM '.$this->name('').' WHERE id=1 FOR UPDATE')->loadResult(),true,512,JSON_THROW_ON_ERROR));
            $old = $values['oldcryptkeys'];
            if ($key !== $values['cryptkey']) $values['oldcryptkeys'] = UddeimConfigDefaults::rememberKey($old,$key);
            if ($values['oldcryptkeys'] !== $old) $this->sql('UPDATE '.$this->name('').' SET payload='.$this->payload($values).' WHERE id=1');
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }

    /** Extend the active row only; keep historical snapshots byte-for-byte unchanged. */
    public function upgradePublished(): void
    {
        $this->upgradeVersionColumns();
        $this->db->transactionStart();
        try {
            $raw = $this->db->setQuery('SELECT payload FROM '.$this->name(''). ' WHERE id=1 FOR UPDATE')->loadResult();
            if (!is_string($raw)) throw new DomainException('Active configuration missing');
            $this->validatePublished(true);
            $old = json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            $next = $this->reader->completeHistorical($old);
            if (array_diff_key($next,$old)) {
                $this->sql('UPDATE '.$this->name(''). ' SET payload='.$this->payload($next).' WHERE id=1');
            }
            $this->validatePublished();
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }
    /**
     * Convert historical values that the native settings form cannot show.
     * The previous active row is kept as a snapshot. Returns name => [old, new].
     */
    public function convertLegacyValues(array $policy): array
    {
        $this->validatePublished();
        $this->db->transactionStart();
        try {
            $raw = $this->db->setQuery('SELECT payload FROM '.$this->name(''). ' WHERE id=1 FOR UPDATE')->loadResult();
            if (!is_string($raw)) throw new DomainException('Active configuration missing');
            $stored = json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            $old = $this->reader->validate($stored);
            [$next, $changes] = UddeimConfigValueNormalizer::normalize($old, $policy, UddeimConfigDefaults::persistedDefaults());
            // Settings that no longer exist are dropped from the active row.
            foreach (array_intersect_key($stored, array_flip(UddeimConfigDefaults::REMOVED_FIELDS)) as $name => $value) {
                $changes[$name] = [$value, 'removed'];
            }
            if ($changes !== []) {
                $version = $this->db->quote(UddeimConfigDefaults::CONFIG_VERSION);
                // The snapshot keeps the active row exactly as it was.
                $this->sql('INSERT INTO '.$this->name('_backups').' (description,payload,config_version) VALUES ('.$this->db->quote('Before value conversion').','.$this->db->quote($raw).','.$version.')');
                $this->sql('UPDATE '.$this->name(''). ' SET payload='.$this->payload($next).' WHERE id=1');
            }
            $this->validatePublished();
            $this->db->transactionCommit();
            return $changes;
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }

    private function validateMetadata(string $active, string $backups, bool $allowUnversioned = false): void
    {
        foreach ([$active=>['id'=>'tinyint','payload'=>'longtext'],$backups=>['id'=>'bigint unsigned','description'=>'varchar(255)','created_at'=>'timestamp','payload'=>'longtext']] as $suffix=>$expected) {
            $table=$this->db->getPrefix().'uddeim_config'.$suffix;
            $engine=$this->db->setQuery('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='.$this->db->quote($table))->loadResult();
            if ($engine!=='InnoDB') throw new DomainException('Unexpected configuration storage engine');
            $columns=$this->db->setQuery('SHOW FULL COLUMNS FROM '.$this->name($suffix))->loadAssocList();
            $actual=[];
            if (!$allowUnversioned || in_array('config_version',array_column($columns,'Field'),true)) $expected['config_version']='varchar(16)';
            foreach ($columns as $column) {
                $type=preg_replace('/^(tinyint|bigint)\([0-9]+\)/','$1',$column['Type']);
                $actual[$column['Field']]=$type;
                if (($column['Null']!=='NO' && !($allowUnversioned && $column['Field']==='config_version' && $column['Null']==='YES')) || (in_array($column['Field'],['payload','description','config_version'],true) && !str_starts_with($column['Collation']??'','utf8mb4_'))) throw new DomainException('Unexpected configuration column definition');
                if ($column['Field']==='id' && $column['Extra']!==($suffix===$active?'':'auto_increment')) throw new DomainException('Unexpected identity column');
                if ($column['Field']==='created_at' && !in_array(strtolower($column['Default']??''),['current_timestamp()','current_timestamp'],true)) throw new DomainException('Unexpected timestamp default');
            }
            if ($actual!==$expected) throw new DomainException('Unexpected configuration column type');
            $keys=$this->db->setQuery('SHOW INDEX FROM '.$this->name($suffix).' WHERE Key_name = '.$this->db->quote('PRIMARY'))->loadAssocList();
            if (count($keys)!==1||$keys[0]['Column_name']!=='id') throw new DomainException('Unexpected primary key');
        }
    }
}
