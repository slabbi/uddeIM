<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Validate and persist administrator configuration changes.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class StaleConfigFormException extends DomainException {}
final class UnknownConfigFormFieldException extends DomainException {}

/** Field identifiers only; never include submitted values. */
final class ConfigFieldValidationException extends DomainException
{
    public readonly array $fields;
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Invalid configuration fields.');
        $this->fields = array_keys($errors);
    }
}

final class ConfigFieldRuleException extends DomainException {}

final class DatabaseConfigWriter
{
    public const GROUP_TEXT_FIELDS = ['groupsadmin', 'groupsspecial'];
    /** Form fields with their own write route: provider lists, group checkboxes and the message key. */
    public const SPECIAL_FORM_FIELDS = ['showcblink', 'showcbpic', 'showmenulink', 'blockgroups', 'pubblockgroups', 'attachmentgroups', 'grouprules', 'cryptkey', 'oldcryptkeys'];
    /** @var string[] Names of the settings that the last save() changed. */
    public array $changed = [];
    public function __construct(private \Joomla\Database\DatabaseInterface $db, private DatabaseConfigReader $reader) {}

    public static function policy(): array
    {
        $rules = self::declaredPolicy();
        // Form routes remain explicit; release metadata alone grants no write route.
        if (($rules['templatedir']['source'] ?? null) !== 'installed_templates') throw new DomainException('Unreviewed template policy.');
        $rules['templatedir']['values'] = self::templateNames(JPATH_SITE . '/components/com_uddeim/templates');
        return $rules;
    }

    /** Validate the field-name contract once per request, independently of field count. */
    private static function declaredPolicy(): array
    {
        static $validated = null;
        if ($validated !== null) return $validated;
        require_once __DIR__.'/ConfigDefaults.php';
        require_once __DIR__.'/ConfigContextPolicy.php';
        $rules = json_decode(file_get_contents(__DIR__.'/ConfigFieldPolicy.json'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($rules) || array_is_list($rules)) throw new DomainException('Invalid field policy.');
        $defaults = UddeimConfigDefaults::persistedDefaults();
        $xml = simplexml_load_file(__DIR__.'/forms/settings.xml', \SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) throw new DomainException('Invalid settings form definition.');
        $nodes = $xml->xpath('//field');
        if (!$nodes) throw new DomainException('Missing settings form fields.');
        $fields = [];
        foreach ($nodes as $field) {
            $name = (string)$field['name'];
            $key = substr($name, 7);
            if (!str_starts_with($name, 'config_') || !array_key_exists($key, $defaults) || isset($fields[$key])) {
                throw new DomainException('Invalid or duplicate settings field: '.$name);
            }
            $fields[$key] = true;
        }
        // Provider, lifecycle and group fields retain their distinct write routes.
        $special = array_merge(ConfigContextPolicy::NATIVE_PROVIDER_BINARY_FIELDS, ['enablerss'],
            ConfigContextPolicy::LIFECYCLE_FIELDS, self::GROUP_TEXT_FIELDS, self::SPECIAL_FORM_FIELDS);
        $missingSpecial = array_diff($special, array_keys($fields));
        if ($missingSpecial) throw new DomainException('Missing settings field: '.implode(', ', $missingSpecial));
        $expected = array_diff_key($fields, array_fill_keys($special, true));
        $missing = array_keys(array_diff_key($expected, $rules));
        $unexpected = array_keys(array_diff_key($rules, $expected));
        if ($missing) throw new DomainException('Missing field policy: '.implode(', ', $missing));
        if ($unexpected) throw new DomainException('Unexpected field policy: '.implode(', ', $unexpected));
        foreach ($rules as $name => $rule) {
            $kind = is_array($rule) ? ($rule['kind'] ?? null) : null;
            $valid = match ($kind) {
                'choice', 'integer', 'cryptmode' => is_int($defaults[$name]),
                'decimal' => is_int($defaults[$name]) || is_float($defaults[$name]),
                'textchoice', 'idlist', 'legacytext', 'recaptcha', 'text', 'colour', 'image', 'mailtexts' => is_string($defaults[$name]),
                default => false,
            };
            if (!$valid) throw new DomainException('Invalid field policy type: '.$name);
        }
        return $validated = $rules;
    }

    /** Installed template choices for both display and storage validation. */
    public static function templateNames(string $root): array
    {
        $names = [];
        if (!is_dir($root) || !is_readable($root)) return $names;
        foreach (new \FilesystemIterator($root, \FilesystemIterator::SKIP_DOTS) as $entry) {
            $name = $entry->getFilename();
            if (!preg_match('/\A[a-zA-Z0-9_-]+\z/', $name) || preg_match('/images|admin|licenses/i', $name)) continue;
            if ($entry->isLink() || !$entry->isDir() || !is_file($entry->getPathname() . '/css/uddeim.css')) continue;
            $names[] = $name;
        }
        sort($names, SORT_STRING);
        return $names;
    }

    /** Reject submitted preference names without a reviewed write route. */
    public static function assertFormContract(array $input): void
    {
        require_once __DIR__.'/ConfigContextPolicy.php';
        $allowed = array_fill_keys(array_map(static fn($name) => 'config_'.$name, array_merge(
            array_keys(self::policy()), array_keys(ConfigContextPolicy::choices()),
            ConfigContextPolicy::LIFECYCLE_FIELDS, self::GROUP_TEXT_FIELDS,
            ['cryptkey', 'oldcryptkeys', 'blockgroups', 'pubblockgroups', 'attachmentgroups',
             'blockgroups_present', 'pubblockgroups_present', 'attachmentgroups_present', 'grouprules',
             // Historical hidden metadata: accepted but never written by this form.
             'version', 'quotedivider', 'forgetmenotstart']
        )), true);
        foreach ($input as $key => $_) {
            if (is_string($key) && str_starts_with($key, 'config_') && !isset($allowed[$key])) {
                throw new UnknownConfigFormFieldException('Unsupported configuration form field.');
            }
        }
    }

    /** Validate new opaque CAPTCHA tokens; unchanged historical values remain intact. */
    public static function validateRecaptchaReplacement(string $value): void
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{0,255}\z/', $value)) throw new DomainException('Invalid CAPTCHA key.');
    }

    /** Existing modes only; never change the key or rewrite stored messages. */
    public static function validateCryptmodeReplacement(int $mode, string $key): void
    {
        if (!in_array($mode, [0, 1, 2, 3, 4, 5], true)) throw new DomainException('Invalid message encoding mode.');
        if (in_array($mode, [1, 2, 4], true) && $key === '') throw new DomainException('Existing message key required.');
    }

    public static function changes(array $active, array $input): array
    {
        $next = $active;
        // Explicitly confirmed key edits do not rewrite existing messages.
        if (array_key_exists('config_cryptkey', $input)) {
            $key = $input['config_cryptkey'];
            if (!is_string($key)) throw new DomainException('Scalar message key required.');
            if ($key !== $active['cryptkey']) {
                if (($input['cryptkey_confirm'] ?? null) !== '1' || $key === '' || strlen($key) > 1024 || !mb_check_encoding($key, 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/', $key) || uddeIMmosGetParam($input, 'config_cryptkey', '') !== $key) {
                    throw new DomainException('Invalid or unconfirmed message key change.');
                }
                $next['cryptkey'] = $key;
                // Existing messages keep the key they were stored with.
                $next['oldcryptkeys'] = UddeimConfigDefaults::rememberKey($active['oldcryptkeys'], $active['cryptkey']);
            }
        }
        $errors = [];
        foreach (self::policy() as $name => $rule) {
            $key = 'config_'.$name;
            if (!array_key_exists($key, $input)) continue; // omitted/disabled fields retain stored values
            try {
            $value = $input[$key];
            if (!is_string($value)) throw new ConfigFieldRuleException('scalar');
            $old = (string)$active[$name];
            if ($name === 'sysm_username') $old = html_entity_decode($old, ENT_QUOTES, 'UTF-8');
            if ($value === $old) continue; // preserve historical choice and exact type
            if (isset($rule['requires']) && !uddeIMcheckVersionPlugin($rule['requires'])) throw new ConfigFieldRuleException('plugin');
            switch ($rule['kind']) {
                case 'choice':
                case 'textchoice':
                    if (!in_array($value, $rule['values'], true)) throw new ConfigFieldRuleException('choice');
                    $next[$name] = $rule['kind'] === 'choice' ? (int)$value : $value;
                    break;
                case 'integer':
                    if (!preg_match('/^(0|-?[1-9][0-9]*)$/D', $value) || (string)(int)$value !== $value) throw new ConfigFieldRuleException('integer');
                    $num = (int)$value;
                    if (isset($rule['min'])) $num = max($rule['min'], $num);
                    if (isset($rule['max'])) $num = min($rule['max'], $num);
                    $next[$name] = $num;
                    break;
                case 'decimal':
                    if (!preg_match('/^-?(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/D', $value)) throw new ConfigFieldRuleException('decimal');
                    $num = (float)$value;
                    if (isset($rule['min'])) $num = max($rule['min'], $num);
                    if (isset($rule['max'])) $num = min($rule['max'], $num);
                    $next[$name] = floor($num) === $num ? (int)$num : $num;
                    break;
                case 'idlist':
                    if (strlen($value)>10000) throw new ConfigFieldRuleException('idlist');
                    $value=trim($value);
                    if ($value==='') { $next[$name]=''; break; }
                    $ids=array_map('trim',explode(',',$value));
                    foreach ($ids as $id) {
                        if (!preg_match('/^[1-9][0-9]*$/D',$id) || (string)(int)$id!==$id) throw new ConfigFieldRuleException('idlist');
                    }
                    $next[$name]=implode(',',$ids);
                    break;
                case 'cryptmode':
                    if (!in_array($value, ['0', '1', '2', '3', '4', '5'], true)) throw new ConfigFieldRuleException('cryptmode');
                    try { self::validateCryptmodeReplacement((int)$value, $next['cryptkey']); } catch (DomainException $e) { throw new ConfigFieldRuleException('cryptmode'); }
                    $next[$name] = (int)$value;
                    break;
                case 'legacytext':
                    // Same scalar trim and input filter as the original settings handler.
                    $next[$name] = uddeIMmosGetParam($input, $key, '');
                    break;
                case 'recaptcha':
                    try { self::validateRecaptchaReplacement($value); } catch (DomainException $e) { throw new ConfigFieldRuleException('recaptcha'); }
                    $next[$name] = $value;
                    break;
                case 'text':
                    if (strlen($value)>1000 || !mb_check_encoding($value,'UTF-8') || preg_match('/[<>\x00-\x1f\x7f]/', $value)) throw new ConfigFieldRuleException('text');
                    if ($name === 'emn_sendermail' && $value !== 'webmaster' && !filter_var($value,FILTER_VALIDATE_EMAIL)) throw new ConfigFieldRuleException('email');
                    if (in_array($name,['emn_sendername','sysm_username'],true)) $value = str_replace(['"',"'",'\\'], '', $value);
                    if ($name === 'sysm_username') {
                        if (trim($value)==='') throw new ConfigFieldRuleException('required');
                        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                    }
                    $next[$name] = $value;
                    break;
                case 'colour':
                    if ($value === '') { $next[$name] = UddeimConfigDefaults::persistedDefaults()[$name]; break; }
                    if (!preg_match('/^#[0-9a-f]{6}$/iD', $value)) throw new ConfigFieldRuleException('colour');
                    $next[$name] = strtolower($value);
                    break;
                case 'image':
                    // Joomla adds the size and the folder of the image after the path.
                    $value = explode('#', $value, 2)[0];
                    if ($value !== '' && $value !== 'site' && !\Uddeim\Component\Uddeim\Site\Service\MailLayout::imageSize($value)) throw new ConfigFieldRuleException('image');
                    $next[$name] = $value;
                    break;
                case 'mailtexts':
                    try { $next[$name] = \Uddeim\Component\Uddeim\Site\Service\MailTexts::normalise($value); } catch (DomainException $e) { throw new ConfigFieldRuleException('mailtexts'); }
                    break;
                default: throw new LogicException('Unknown field rule.');
            }
            } catch (ConfigFieldRuleException $e) {
                $errors[$name] = $e->getMessage();
            }
        }
        if ($errors !== []) throw new ConfigFieldValidationException($errors);
        return $next;
    }

    /** Group checkboxes have a separate presence marker: absent is not an empty selection. */
    public static function groupChanges(array $active, array $next, array $input, array $known): array
    {
        $known = array_map('strval', $known);
        foreach (['blockgroups'=>null, 'pubblockgroups'=>'pfrontend', 'attachmentgroups'=>'attachment'] as $name=>$plugin) {
            $key='config_'.$name;
            if (!array_key_exists($key.'_present', $input)) continue;
            if ($input[$key.'_present']!=='1') throw new DomainException('Invalid group selection marker.');
            if ($plugin!==null && !uddeIMcheckVersionPlugin($plugin)) continue;
            $submitted=$input[$key]??[];
            if (!is_array($submitted) || count($submitted)>count($known)) throw new DomainException('Invalid group selection.');
            $selected=[];
            foreach ($submitted as $id) {
                if (!is_string($id) || !in_array($id,$known,true) || in_array($id,$selected,true)) throw new DomainException('Unknown or duplicate group.');
                $selected[]=$id;
            }
            $old=$active[$name]===''?[]:explode(',',$active[$name]);
            $visible=array_values(array_intersect($old,$known));
            if (array_diff($visible,$selected)===[] && array_diff($selected,$visible)===[]) continue;
            // Groups that were deleted in Joomla are not offered by the form: their IDs stay stored.
            $next[$name]=implode(',',array_merge(array_intersect($known,$selected),array_diff($old,$known)));
        }
        // Original administrative/special group text fields: preserve omitted and
        // unchanged historical values; validate only an explicit replacement.
        $errors = [];
        foreach (self::GROUP_TEXT_FIELDS as $name) {
            $key = 'config_'.$name;
            if (!array_key_exists($key, $input)) continue;
            $value = $input[$key];
            if (!is_string($value)) throw new DomainException('Scalar group list required.');
            if ($value === $active[$name]) continue;
            if (strlen($value) > 10000) throw new DomainException('Group list too long.');
            $value = trim($value);
            if ($value === '') { $next[$name] = ''; continue; }
            $selected = array_map('trim', explode(',', $value));
            if (count($selected) !== count(array_unique($selected)) || array_diff($selected, $known)) {
                $errors[$name] = 'groups';
                continue;
            }
            $next[$name] = implode(',', $selected);
        }
        if ($errors !== []) throw new ConfigFieldValidationException($errors);
        return $next;
    }

    /** Rules per user group: a table with an entry for each group. */
    private static function groupRuleChanges(array $next, array $input, array $known): array
    {
        if (!array_key_exists('config_grouprules', $input)) return $next;
        if (!is_array($input['config_grouprules'])) throw new DomainException('Invalid group rules.');
        try {
            $next['grouprules'] = \Uddeim\Component\Uddeim\Administrator\Helper\GroupRules::encode($input['config_grouprules'], $next['grouprules'], array_map('intval', $known));
        } catch (UnexpectedValueException $e) {
            throw new ConfigFieldValidationException(['grouprules' => $e->getMessage()]);
        }
        return $next;
    }

    /**
     * The key file for message mode 5. A new key is only made while no message
     * needs an earlier one: a lost file has to be put back, not replaced.
     */
    private function prepareSiteKey(): void
    {
        if (uddeIMsiteKey() !== null) return;
        $used = (int)$this->db->setQuery('SELECT COUNT(*) FROM ' . $this->db->quoteName('#__uddeim') . ' WHERE ' . $this->db->quoteName('cryptmode') . ' = 5')->loadResult();
        if ($used > 0) throw new ConfigFieldValidationException(['cryptmode' => 'keyfile_lost']);
        if (!uddeIMcreateSiteKey()) throw new ConfigFieldValidationException(['cryptmode' => 'keyfile_write']);
    }

    /** Remember an old key that was entered. Only a key that belongs to stored messages is accepted. */
    private function addOldKey(array $next, mixed $key): array
    {
        if ($key === null || $key === '') return $next;
        if (!is_string($key)) throw new DomainException('Scalar message key required.');
        if (isset(UddeimConfigDefaults::readingKeys($next['cryptkey'], $next['oldcryptkeys'])[md5($key)])) return $next;
        $used = $this->db->setQuery('SELECT COUNT(*) FROM ' . $this->db->quoteName('#__uddeim') . ' WHERE ' . $this->db->quoteName('cryptmode') . ' = 1 AND '
            . $this->db->quoteName('crypthash') . ' = ' . $this->db->quote(md5($key)))->loadResult();
        if ((int)$used === 0) throw new ConfigFieldValidationException(['oldcryptkeys' => 'oldkey_unused']);
        $next['oldcryptkeys'] = UddeimConfigDefaults::rememberKey($next['oldcryptkeys'], $key);
        return $next;
    }

    public function save(array $input, string $secret): bool
    {
        $this->db->transactionStart();
        try {
            $raw = $this->reader->storedPayload($this->db->setQuery('SELECT payload,config_version FROM ' . $this->db->quoteName('#__uddeim_config') . ' WHERE id=1 FOR UPDATE')->loadAssoc());
            $active = $this->reader->validate(json_decode($raw, true, 512, JSON_THROW_ON_ERROR));
            $stamp = $input['settings_stamp'] ?? null;
            if (!is_string($stamp) || !hash_equals($this->reader->formStamp($active, $secret), $stamp)) {
                throw new StaleConfigFormException('Settings form is no longer current.');
            }
            self::assertFormContract($input);
            $next = ConfigContextPolicy::apply($active, self::changes($active, $input), $input);
            $next = $this->addOldKey($next, $input['config_oldcryptkeys'] ?? null);
            $known=$this->db->setQuery('SELECT id FROM #__usergroups ORDER BY id')->loadColumn();
            $next = self::groupRuleChanges(self::groupChanges($active,$next,$input,$known),$input,$known);
            $next = $this->reader->validate($next);
            if ($next['cryptmode'] === 5) {
                try { $this->prepareSiteKey(); } catch (ConfigFieldValidationException $e) {
                    // The settings page warns about a missing key file; other settings can still be saved.
                    if ($active['cryptmode'] !== 5) throw $e;
                }
            }
            if ($next !== $active) {
                $payload = json_encode($next, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
                $q = $this->db->getQuery(true)->update($this->db->quoteName('#__uddeim_config'))
                    ->set($this->db->quoteName('payload') . ' = :payload')->where($this->db->quoteName('id') . ' = 1')
                    ->bind(':payload', $payload);
                $this->db->setQuery($q)->execute();
            }
            $this->db->transactionCommit();
            $this->changed = array_keys(array_filter($next, static fn($value, $name): bool => $value !== ($active[$name] ?? null), ARRAY_FILTER_USE_BOTH));
            return $active['allowarchive']===1 && $next['allowarchive']===0;
        } catch (Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }
}

/** Review prototype: map trusted rule codes to Joomla translation keys. */
final class UddeimValidationMessages
{
    private const CODES = ['required','integer','decimal','choice','text','email','scalar','plugin','idlist','colour','image','mailtexts','cryptmode','recaptcha','keyfile_lost','keyfile_write','oldkey_unused','daymaximum','mailboxlimit','groups'];
    public static function key(string $code): string
    {
        return 'COM_UDDEIM_CONFIG_ERROR_' . strtoupper(in_array($code, self::CODES, true) ? $code : 'unknown');
    }
    public static function translate(array $errors, \Joomla\CMS\Language\Language $language): array
    {
        $result = [];
        $policy = DatabaseConfigWriter::policy() + ['oldcryptkeys' => true, 'grouprules' => true] + array_fill_keys(DatabaseConfigWriter::GROUP_TEXT_FIELDS, true);
        foreach ($errors as $field => $code) {
            if (!is_string($field) || !isset($policy[$field]) || !is_string($code)) {
                throw new LogicException('Invalid validation error contract.');
            }
            $result[$field] = $language->_(self::key($code));
        }
        return $result;
    }
}
