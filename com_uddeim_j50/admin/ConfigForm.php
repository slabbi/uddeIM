<?php
defined('_JEXEC') or die;

/** Settings form presentation; the existing writer remains authoritative. */
final class UddeimConfigForm
{
    private const PROVIDER_BINARY_FIELDS = ['CBgallery', 'connexallowmultipleuser', 'getpiclink', 'gravatar', 'showconnex', 'enableattachment', 'enablepostbox', 'reportspam', 'modnewusers', 'modpubusers', 'pubfrontend'];

    public static function create(object $config, array $labels, array $optionLabels = []): \Joomla\CMS\Form\Form
    {
        $form = new \Joomla\CMS\Form\Form('uddeim.settings');
        if (!$form->loadFile(__DIR__ . '/forms/settings.xml')) {
            throw new \RuntimeException('Cannot load settings form');
        }
        $values = [];
        foreach ($labels as $key => [$label, $description]) {
            $rule = DatabaseConfigWriter::policy()[$key] ?? [];
            $value = $config->$key;
            $name = 'config_' . $key;
            $attributes = ['default' => (new UddeimConfigDefaults())->$key,
                'label' => $label, 'description' => $description,
                'translateLabel' => 'false', 'translateDescription' => 'false'];
            if (in_array(($rule['kind'] ?? null), ['integer', 'decimal'], true)) {
                foreach (['min', 'max'] as $bound) {
                    if (isset($rule[$bound])) $attributes[$bound] = $rule[$bound];
                }
            } elseif (in_array($key, self::PROVIDER_BINARY_FIELDS, true) || $key === 'enablerss') {
                self::populateProviderList($form, $key, $value);
            } elseif (in_array($key, ConfigContextPolicy::LIFECYCLE_FIELDS, true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Radio' || !in_array((string) $value, ['0', '1'], true)) {
                    throw new \DomainException('Expected binary lifecycle field');
                }
            } elseif (in_array($key, DatabaseConfigWriter::GROUP_TEXT_FIELDS, true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Text') {
                    throw new \DomainException('Expected group text field');
                }
            } elseif (($rule['kind'] ?? null) === 'recaptcha') {
                $field = $form->getField($name);
                $expected = $key === 'recaptchaprv' ? 'Password' : 'Text';
                if (!$field || $field->type !== $expected) {
                    throw new \DomainException('Unexpected CAPTCHA key field');
                }
            } elseif (in_array(($rule['kind'] ?? null), ['text', 'charset', 'idlist', 'legacytext'], true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Text') {
                    throw new \DomainException('Expected text field');
                }
            } elseif (($rule['kind'] ?? null) === 'cryptmode' && $key === 'cryptmode' && isset($optionLabels[$key])) {
                self::populateList($form, $key, $value, $optionLabels[$key]);
            } elseif (in_array(($rule['kind'] ?? null), ['choice', 'textchoice'], true) && isset($optionLabels[$key])) {
                self::populateList($form, $key, $value, $optionLabels[$key]);
            } elseif (($rule['kind'] ?? null) === 'choice' && $rule['values'] === ['0', '1']) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Radio') {
                    throw new \DomainException('Expected binary radio field');
                }
            } else {
                throw new \DomainException('Unsupported settings policy');
            }
            foreach ($attributes as $attribute => $setting) {
                if (!$form->setFieldAttribute($name, $attribute, (string) $setting)) {
                    throw new \RuntimeException('Cannot set settings attribute');
                }
            }
        $values[$name] = $value;
        }
        if (!$form->bind($values)) {
            throw new \RuntimeException('Cannot bind settings');
        }
        return $form;
    }
    /** Render the existing three-column admin row for a native form field. */
    public static function renderRow(\Joomla\CMS\Form\Form $form, string $key, string $unit = '', bool $muted = false, bool $sectionStart = false): string
    {
        $field = $form->getField('config_' . $key);
        if (!$field) {
            throw new \RuntimeException('Missing settings field');
        }
        $condition = $field->showon;
        $rel = $condition ? ' data-showon="' . htmlspecialchars(json_encode(\Joomla\CMS\Form\FormHelper::parseShowOnConditions($condition), JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8') . '"' : '';
        $suffix = $unit === '' ? '' : '<span class="uddpostfix">' . htmlspecialchars($unit, ENT_QUOTES, 'UTF-8') . '</span>';
        $tone = $muted ? ' class="text-body-secondary"' : '';
        $style = $sectionStart ? ' style="border-top:1px solid lightgray; padding-top:1em"' : '';
        return '<tr align="center" valign="middle"' . $rel . '>'
            . '<td align="left" valign="top"' . $tone . $style . '>' . $field->label . '</td>'
            . '<td align="left" valign="top"' . $style . '>' . $field->input . $suffix . '</td>'
            . '<td align="left" valign="top" width="40%"' . $tone . $style . '>' . $field->description . '</td></tr>';
    }
    private static function populateProviderList(\Joomla\CMS\Form\Form $form, string $key, int|string $value): void
    {
        $values = ConfigContextPolicy::choices()[$key] ?? [];
        if ($key === 'enablerss' ? !in_array($values, [[0], [0, 1, 2]], true) : (!in_array($key, self::PROVIDER_BINARY_FIELDS, true) || !in_array($values, [[0], [0, 1]], true))) {
            throw new \DomainException('Unexpected provider choices');
        }
        $labels = [0 => _UDDEADM_NO, 1 => _UDDEADM_YES];
        if ($key === 'enablerss') {
            $labels[2] = _UDDEADM_ADMINSONLY;
            $values = array_reverse($values);
        }
        $xml = $form->getFieldXml('config_' . $key);
        if (!$xml || (string)$xml['type'] !== 'list' || count($xml->option)) throw new \DomainException('Expected empty provider list');
        $append = static function(string $value, string $label) use ($xml): void {
            $option = $xml->addChild('option');
            $option->addAttribute('value', $value);
            dom_import_simplexml($option)->appendChild(dom_import_simplexml($option)->ownerDocument->createTextNode($label));
        };
        foreach ($values as $allowed) $append((string)$allowed, $labels[$allowed]);
        if (!in_array((string)$value, array_map('strval', $values), true)) {
            $append((string)$value, \Joomla\CMS\Language\Text::_($values === [0] ? 'COM_UDDEIM_CONFIG_STORED_UNAVAILABLE' : 'COM_UDDEIM_CONFIG_STORED_CHOICE'));
        }
    }
    private static function populateList(\Joomla\CMS\Form\Form $form, string $key, int|string $value, array $labels): void
    {
        $rule = DatabaseConfigWriter::policy()[$key] ?? [];
        $cryptmode = $key === 'cryptmode' && ($rule['kind'] ?? null) === 'cryptmode';
        $values = $cryptmode ? ['4', '3', '2', '1', '0'] : ($rule['values'] ?? []);
        if ((!$cryptmode && !in_array(($rule['kind'] ?? ''), ['choice', 'textchoice'], true)) || (!$values && $key !== 'templatedir') || array_diff($values, array_map('strval', array_keys($labels))) || array_diff(array_map('strval', array_keys($labels)), $values)) {
            throw new \DomainException('Option labels must match central policy');
        }
        $name = 'config_' . $key;
        $xml = $form->getFieldXml($name);
        if (!$xml || (string)$xml['type'] !== 'list' || count($xml->option)) throw new \DomainException('Expected empty list definition');
        $append = static function(string $value, string $label) use ($xml): void {
            $option = $xml->addChild('option');
            $option->addAttribute('value', $value);
            dom_import_simplexml($option)->appendChild(dom_import_simplexml($option)->ownerDocument->createTextNode($label));
        };
        foreach ($values as $allowed) $append($allowed, $labels[$allowed]);
        if (!in_array((string)$value, $values, true)) $append((string)$value, \Joomla\CMS\Language\Text::_('COM_UDDEIM_CONFIG_STORED_CHOICE'));
        $form->setFieldAttribute($name, 'default', (string)(new UddeimConfigDefaults())->$key);
    }
}
