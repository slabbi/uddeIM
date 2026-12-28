<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Read-only classification of configuration storage; never migrates or deletes tables.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class ConfigInstallState
{
    public static function classify(array $tables): string
    {
        $shape = static function (string $name, array $columns) use ($tables): bool {
            if (!isset($tables[$name]) || !is_array($tables[$name])) return false;
            $actual = array_keys($tables[$name]); sort($actual); sort($columns);
            return $actual === $columns;
        };
        foreach (['uddeim_config_stage', 'uddeim_config_backups_stage'] as $name) {
            if (array_key_exists($name, $tables)) return 'hold_staging';
        }
        $active = 'uddeim_config'; $backups = 'uddeim_config_backups'; $legacy = 'uddeim_config_legacy';
        $present = static fn(string $name): bool => array_key_exists($name, $tables);
        if (!$present($active) && !$present($backups) && !$present($legacy)) return 'empty_schema';
        if ($shape($active, ['varname','value']) && !$present($backups) && !$present($legacy)) return 'legacy_shape';
        if (($shape($active, ['id','payload']) || $shape($active, ['id','payload','config_version'])) && ($shape($backups, ['id','description','created_at','payload']) || $shape($backups, ['id','description','created_at','payload','config_version'])) && (!$present($legacy) || $shape($legacy, ['varname','value']))) return 'database_shape';
        return 'hold_ambiguous';
    }

    public static function inspect(\Joomla\Database\DatabaseInterface $db): array
    {
        $prefix = $db->getPrefix();
        $existing = array_flip($db->getTableList());
        $tables = [];
        foreach (['uddeim_config','uddeim_config_backups','uddeim_config_legacy','uddeim_config_stage','uddeim_config_backups_stage'] as $name) {
            if (isset($existing[$prefix.$name])) $tables[$name] = $db->getTableColumns($prefix.$name);
        }
        return ['state'=>self::classify($tables),'tables'=>$tables];
    }
}
