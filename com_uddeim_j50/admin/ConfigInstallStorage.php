<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Staged configuration initialization and migration.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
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
        $historical=null;
        if ($mode==='migration') {
            $rows=$this->db->setQuery('SELECT varname,value FROM '.$this->name(''). ' ORDER BY varname')->loadAssocList('varname','value');
            if ($rows!==[]) $historical=$this->payload($this->reader->importLegacy($rows));
        }
        // Prevalidate before DDL. Unexpected interruption leaves staging for explicit review.
        $this->sql('CREATE TABLE '.$this->name('_stage').' (id TINYINT PRIMARY KEY,payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->sql('CREATE TABLE '.$this->name('_backups_stage').' (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,description VARCHAR(255) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->sql('INSERT INTO '.$this->name('_stage').' (id,payload) VALUES (1,'.$active.')');
        if ($mode==='migration') $this->sql('INSERT INTO '.$this->name('_backups_stage').' (description,payload) VALUES ('.$this->db->quote('Before migration').','.$active.')');
        if ($historical!==null) $this->sql('INSERT INTO '.$this->name('_backups_stage').' (description,payload) VALUES ('.$this->db->quote('Imported legacy backup').','.$historical.')');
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
        $active=$this->db->setQuery('SELECT id,payload FROM '.$this->name('_stage').' ORDER BY id')->loadAssocList();
        $backups=$this->db->setQuery('SELECT id,description,created_at,payload FROM '.$this->name('_backups_stage').' ORDER BY id')->loadAssocList();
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

    private function validateRows(string $active, string $backups, bool $allowAdditions = false): void
    {
        $rows=$this->db->setQuery('SELECT id,payload FROM '.$this->name($active))->loadAssocList();
        if (count($rows)!==1||(string)$rows[0]['id']!=='1') throw new DomainException('Expected one active row');
        $values = json_decode($rows[0]['payload'],true,512,JSON_THROW_ON_ERROR);
        if ($allowAdditions) $this->reader->completeHistorical($values);
        else $this->reader->validate($values);
        foreach ($this->db->setQuery('SELECT payload FROM '.$this->name($backups))->loadColumn() as $raw) {
            $this->reader->completeHistorical(json_decode($raw,true,512,JSON_THROW_ON_ERROR));
        }
    }
    public function validatePublished(bool $allowAdditions = false): void
    {
        if (ConfigInstallState::inspect($this->db)['state']!=='database_shape') throw new DomainException('Unexpected published shape');
        $this->validateMetadata('','_backups');
        $this->validateRows('','_backups',$allowAdditions);
    }

    /** Extend the active row only; keep historical snapshots byte-for-byte unchanged. */
    public function upgradePublished(): void
    {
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
    private function validateMetadata(string $active, string $backups): void
    {
        foreach ([$active=>['id'=>'tinyint','payload'=>'longtext'],$backups=>['id'=>'bigint unsigned','description'=>'varchar(255)','created_at'=>'timestamp','payload'=>'longtext']] as $suffix=>$expected) {
            $table=$this->db->getPrefix().'uddeim_config'.$suffix;
            $engine=$this->db->setQuery('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='.$this->db->quote($table))->loadResult();
            if ($engine!=='InnoDB') throw new DomainException('Unexpected configuration storage engine');
            $columns=$this->db->setQuery('SHOW FULL COLUMNS FROM '.$this->name($suffix))->loadAssocList();
            $actual=[];
            foreach ($columns as $column) {
                $type=preg_replace('/^(tinyint|bigint)\([0-9]+\)/','$1',$column['Type']);
                $actual[$column['Field']]=$type;
                if ($column['Null']!=='NO' || (in_array($column['Field'],['payload','description'],true) && !str_starts_with($column['Collation']??'','utf8mb4_'))) throw new DomainException('Unexpected configuration column definition');
                if ($column['Field']==='id' && $column['Extra']!==($suffix===$active?'':'auto_increment')) throw new DomainException('Unexpected identity column');
                if ($column['Field']==='created_at' && !in_array(strtolower($column['Default']??''),['current_timestamp()','current_timestamp'],true)) throw new DomainException('Unexpected timestamp default');
            }
            if ($actual!==$expected) throw new DomainException('Unexpected configuration column type');
            $keys=$this->db->setQuery('SHOW INDEX FROM '.$this->name($suffix).' WHERE Key_name = '.$this->db->quote('PRIMARY'))->loadAssocList();
            if (count($keys)!==1||$keys[0]['Column_name']!=='id') throw new DomainException('Unexpected primary key');
        }
    }
}
