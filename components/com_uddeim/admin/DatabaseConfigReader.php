<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Typed configuration reader and explicit additive definition compatibility.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class DatabaseConfigReader
{
    private array $types;
    private array $toggles;
    private array $definitions;
    private array $upgradeDefaults;
    private array $removedFields;
    public function __construct(private \Joomla\Database\DatabaseInterface $db, object $defaults)
    {
        // Use declared package defaults, never current values from a populated config object.
        $declared = $defaults::persistedDefaults();
        $this->types = array_map('gettype', $declared);
        $this->definitions = $defaults::preferenceDefinitions();
        $this->upgradeDefaults = $defaults::UPGRADE_DEFAULTS;
        $this->removedFields = $defaults::REMOVED_FIELDS;
        $this->toggles = array_keys(array_filter($this->definitions, static fn($field) => $field['type'] === 'boolean'));
        foreach (['TrashLifespan','waitdays','timezone'] as $name) {
            if (!in_array($this->types[$name] ?? null, ['integer','double'], true)) throw new DomainException('Invalid decimal definition: '.$name);
            $this->types[$name] = 'integer';
        }
        // Validate the actual declarations, not a release-specific field count.
        foreach ($this->types as $name => $type) {
            if (!in_array($type, ['integer','string'], true)) {
                throw new DomainException('Unsupported configuration definition: '.$name);
            }
        }
        if (array_diff_key($this->upgradeDefaults, $this->types)) {
            throw new DomainException('Unknown upgrade default definition.');
        }
        if (array_intersect_key(array_flip($this->removedFields), $this->types)) {
            throw new DomainException('Removed field is still defined.');
        }
        ksort($this->types);
    }
    public function validate(array $values): array
    {
        // Settings that were removed on purpose are ignored, never reported as unknown.
        foreach ($this->removedFields as $name) unset($values[$name]);
        $missing = array_keys(array_diff_key($this->types,$values));
        if ($missing) throw new DomainException('Missing configuration fields: '.implode(', ', $missing));
        $unknown = array_keys(array_diff_key($values,$this->types));
        if ($unknown) {
            // Report identifiers only, never arbitrary payload values or malformed keys.
            $names = array_map(static fn($key) => is_string($key) && preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,63}\z/D', $key) ? $key : '[invalid identifier]', $unknown);
            throw new DomainException('Unknown configuration fields: '.implode(', ', $names));
        }
        foreach ($this->types as $key=>$type) {
            if (in_array($key, ['TrashLifespan','waitdays','timezone'], true) && (is_int($values[$key]) || (is_float($values[$key]) && is_finite($values[$key])))) continue;
            if (gettype($values[$key]) !== $type) throw new DomainException('Configuration type mismatch: '.$key);
        }
        foreach ($this->toggles as $name) {
            if (!in_array($values[$name], [0, 1], true)) throw new DomainException('Invalid toggle preference: '.$name);
        }
        foreach ($this->definitions as $name => $definition) {
            if ($definition['type'] === 'integer' &&
                (($definition['min'] !== null && $values[$name] < $definition['min']) ||
                 ($definition['max'] !== null && $values[$name] > $definition['max']))) {
                throw new DomainException('Preference outside current range; explicit migration required: '.$name);
            }
        }
        ksort($values);
        return $values;
    }
    /** Historical import/update only; never repair missing values during normal reads. */
    public function completeHistorical(array $values, ?array $current = null): array
    {
        if ($current !== null) $this->validate($current);
        foreach ($this->upgradeDefaults as $name => $default) {
            if (!array_key_exists($name, $values)) {
                $values[$name] = $current === null ? $default : $current[$name];
            }
        }
        return $this->validate($values);
    }

    public function importLegacy(array $rows): array
    {
        $added = UddeimConfigDefaults::LEGACY_FORMATS[$rows['version'] ?? ''] ?? null;
        if ($added === null) throw new DomainException('Unsupported legacy format');
        unset($rows['version'], $rows['_backupdate']);
        foreach ($rows as $key=>$value) {
            if (in_array($key, ['TrashLifespan','waitdays','timezone'], true)) {
                if (!is_string($value) || !preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/D', $value) || !is_finite((float)$value)) throw new DomainException('Invalid legacy decimal');
                $number = (float)$value;
                $rows[$key] = floor($number) === $number && $number >= PHP_INT_MIN && $number < PHP_INT_MAX ? (int)$number : $number;
            } elseif (($this->types[$key] ?? null)==='integer') {
                if (!is_string($value) || !preg_match('/^(0|-?[1-9][0-9]*)$/D',$value) || (string)(int)$value !== $value) {
                    throw new DomainException('Invalid legacy integer');
                }
                $rows[$key]=(int)$value;
            }
        }
        return $this->completeHistorical($rows + $added);
    }
    /** Compare a form against the typed persisted values, not runtime defaults. */
    public function formStamp(object|array $values, string $secret): string
    {
        if (is_object($values)) $values = array_intersect_key(get_object_vars($values), $this->types);
        if ($secret === '') throw new DomainException('Configuration form secret unavailable.');
        return hash_hmac('sha256', json_encode($this->validate($values), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), $secret);
    }
    /** Runtime reads accept only the explicitly supported persisted format. */
    public function storedPayload(?array $row): string
    {
        if (($row['config_version'] ?? null) !== UddeimConfigDefaults::CONFIG_VERSION || !is_string($row['payload'] ?? null)) {
            throw new DomainException('Unsupported stored configuration version.');
        }
        return $row['payload'];
    }
    public function read(object $defaults): object
    {
        $query=$this->db->getQuery(true)->select($this->db->quoteName(['payload','config_version']))->from($this->db->quoteName('#__uddeim_config'))->where($this->db->quoteName('id').' = 1');
        $payload=$this->storedPayload($this->db->setQuery($query)->loadAssoc());
        $values=$this->validate(json_decode($payload,true,512,JSON_THROW_ON_ERROR));
        $config=clone $defaults;
        foreach ($values as $key=>$value) $config->$key=$value;
        return $config;
    }
}
