<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Typed configuration reader and explicit additive definition compatibility.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
final class DatabaseConfigReader
{
    private array $types;
    private array $additions;
    public function __construct(private \Joomla\Database\DatabaseInterface $db, object $defaults)
    {
        // Use declared package defaults, never current values from a populated config object.
        $declared = array_diff_key(get_class_vars(get_class($defaults)), array_flip(['version','flags','userid','usergid','cbitemid']));
        $this->types = array_map('gettype', $declared);
        $names = $defaults::ADDITIVE_FIELDS;
        if (!array_is_list($names) || array_filter($names, static fn($name) => !is_string($name)) ||
            count(array_unique($names)) !== count($names) || array_diff($names, array_keys($declared))) {
            throw new DomainException('Invalid additive definition list');
        }
        $this->additions = array_intersect_key($declared, array_flip($names));
        foreach (['TrashLifespan','waitdays','timezone'] as $name) {
            if (!in_array($this->types[$name] ?? null, ['integer','double'], true)) throw new DomainException('Invalid decimal definition');
            $this->types[$name] = 'integer';
        }
        if (count($this->types) - count($this->additions) !== 159 || array_diff($this->types, ['integer','string'])) {
            throw new DomainException('Unreviewed source definition');
        }
        ksort($this->types);
    }
    public function validate(array $values): array
    {
        if (array_diff_key($values,$this->types) || array_diff_key($this->types,$values)) {
            throw new DomainException('Configuration shape mismatch');
        }
        foreach ($this->types as $key=>$type) {
            if (in_array($key, ['TrashLifespan','waitdays','timezone'], true) && (is_int($values[$key]) || (is_float($values[$key]) && is_finite($values[$key])))) continue;
            if (gettype($values[$key]) !== $type) throw new DomainException('Configuration type mismatch');
        }
        if (!in_array($values['allowemoji'], [0, 1], true)) throw new DomainException('Invalid emoji picker preference');
        ksort($values);
        return $values;
    }
    /** Fill only explicitly introduced fields; do not conceal missing original values. */
    public function completeHistorical(array $values, ?array $current = null): array
    {
        if ($current !== null) $current = $this->validate($current);
        foreach ($this->additions as $name => $default) {
            if (!array_key_exists($name, $values)) $values[$name] = $current === null ? $default : $current[$name];
        }
        return $this->validate($values);
    }
    public function importLegacy(array $rows): array
    {
        if (($rows['version'] ?? null) !== '2.9') throw new DomainException('Unsupported legacy format');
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
        return $this->completeHistorical($rows);
    }
    /** Compare a form against the typed persisted values, not runtime defaults. */
    public function formStamp(object|array $values, string $secret): string
    {
        if (is_object($values)) $values = array_intersect_key(get_object_vars($values), $this->types);
        if ($secret === '') throw new DomainException('Configuration form secret unavailable.');
        return hash_hmac('sha256', json_encode($this->validate($values), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), $secret);
    }
    public function read(object $defaults): object
    {
        $query=$this->db->getQuery(true)->select($this->db->quoteName('payload'))->from($this->db->quoteName('#__uddeim_config'))->where($this->db->quoteName('id').' = 1');
        $payload=$this->db->setQuery($query)->loadResult();
        if (!is_string($payload)) throw new DomainException('No active configuration');
        $values=$this->validate(json_decode($payload,true,512,JSON_THROW_ON_ERROR));
        $config=clone $defaults;
        foreach ($values as $key=>$value) $config->$key=$value;
        return $config;
    }
}
