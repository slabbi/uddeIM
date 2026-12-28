<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** Settings form presentation; DatabaseConfigWriter stays authoritative for validation and storage. */
final class UddeimConfigForm
{
    /**
     * Set limits and options on the settings form (forms/settings.xml) and bind
     * the stored values. Labels and descriptions are language keys in the form;
     * only the parts that depend on the site are added here.
     *
     * @param array $optionLabels option texts per list setting
     * @param array $units        unit shown after the label of number settings
     * @param array $extra        text added after the description, per setting
     */
    public static function prepare(\Joomla\CMS\Form\Form $form, object $config, array $optionLabels = [], array $units = [], array $extra = []): \Joomla\CMS\Form\Form
    {
        $values = [];
        foreach ($form->getFieldsets() as $fieldset) {
            foreach ($form->getFieldset($fieldset->name) as $field) {
                if (str_starts_with($field->fieldname, 'config_')) $keys[] = substr($field->fieldname, 7);
            }
        }
        foreach ($keys ?? [] as $key) {
            $rule = DatabaseConfigWriter::policy()[$key] ?? [];
            $value = $config->$key;
            $name = 'config_' . $key;
            // No 'default' attribute: Joomla's Registry treats an empty stored
            // string as missing and would render the factory default instead.
            $attributes = [];
            if (isset($units[$key]) && $units[$key] !== '') {
                $attributes['label'] = Text::_((string) $form->getFieldAttribute($name, 'label')) . ' (' . $units[$key] . ')';
                $attributes['translateLabel'] = 'false';
            }
            if (isset($extra[$key])) {
                $attributes['description'] = Text::_((string) $form->getFieldAttribute($name, 'description')) . $extra[$key];
                $attributes['translateDescription'] = 'false';
            }
            if (in_array($key, ['showcblink', 'showcbpic', 'showmenulink'], true)) {
                self::populateIntegrationList($form, $key, $value);
            } elseif (in_array($key, ['blockgroups', 'pubblockgroups', 'attachmentgroups'], true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Uddeimgroups') {
                    throw new \DomainException('Expected group checkboxes');
                }
            } elseif ($key === 'oldcryptkeys') {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Uddeimoldkeys') {
                    throw new \DomainException('Expected old message keys field');
                }
                // The remembered keys are not shown. The field only adds one.
                $value = '';
            } elseif ($key === 'cryptkey') {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Uddeimcryptkey') {
                    throw new \DomainException('Expected message key field');
                }
            } elseif ($key === 'maxattachments') {
                // Keep a stored limit outside the offered choices until the administrator changes it.
                $xml = $form->getFieldXml($name);
                $choices = array_map(static fn ($option): string => (string) $option['value'], iterator_to_array($xml->option, false));
                if (!in_array((string) $value, $choices, true)) {
                    $option = $xml->addChild('option', 'COM_UDDEIM_CONFIG_STORED_CHOICE');
                    $option->addAttribute('value', (string) $value);
                }
            } elseif (in_array(($rule['kind'] ?? null), ['integer', 'decimal'], true)) {
                foreach (['min', 'max'] as $bound) {
                    if (isset($rule[$bound])) $attributes[$bound] = $rule[$bound];
                }
            } elseif (in_array($key, ConfigContextPolicy::NATIVE_PROVIDER_BINARY_FIELDS, true) || $key === 'enablerss') {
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
            } elseif (in_array(($rule['kind'] ?? null), ['text', 'idlist', 'legacytext'], true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== 'Text') {
                    throw new \DomainException('Expected text field');
                }
            } elseif (in_array(($rule['kind'] ?? null), ['colour', 'image'], true)) {
                $field = $form->getField($name);
                if (!$field || $field->type !== ($rule['kind'] === 'image' ? 'Media' : 'Color')) {
                    throw new \DomainException('Unexpected field for a colour or an image');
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
    /**
     * Profile link, avatar and menu link source: only the installed integrations
     * are offered, plus "disabled". A stored source that is not installed stays
     * visible as an extra option, so that Save keeps it.
     */
    private static function populateIntegrationList(\Joomla\CMS\Form\Form $form, string $key, int|string $value): void
    {
        $names = [13 => Text::_('COM_UDDEIM_ADM_CB2'), 16 => Text::_('COM_UDDEIM_ADM_KUNENA6'), 8 => Text::_('COM_UDDEIM_ADM_JOOCM'), 7 => Text::_('COM_UDDEIM_ADM_AUP'),
            6 => Text::_('COM_UDDEIM_ADM_JOMSOCIAL'), 4 => Text::_('COM_UDDEIM_ADM_CBE'), 3 => Text::_('COM_UDDEIM_ADM_AGORA'), 0 => Text::_('COM_UDDEIM_ADM_DISABLED')];
        $choices = ConfigContextPolicy::choices()[$key] ?? null;
        if (!is_array($choices) || !in_array(0, $choices, true) || array_diff($choices, array_keys($names))) {
            throw new \DomainException('Unexpected integration choices');
        }
        $xml = $form->getFieldXml('config_' . $key);
        if (!$xml || (string)$xml['type'] !== 'list' || count($xml->option)) throw new \DomainException('Expected empty integration list');
        $append = static function(string $value, string $label) use ($xml): void {
            $option = $xml->addChild('option');
            $option->addAttribute('value', $value);
            dom_import_simplexml($option)->appendChild(dom_import_simplexml($option)->ownerDocument->createTextNode($label));
        };
        // Same order as before: the integrations first, "disabled" last.
        foreach ($names as $id => $label) {
            if (in_array($id, $choices, true)) $append((string)$id, $label);
        }
        if (!in_array((string)$value, array_map('strval', $choices), true)) {
            $append((string)$value, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
        }
    }
    private static function populateProviderList(\Joomla\CMS\Form\Form $form, string $key, int|string $value): void
    {
        $values = ConfigContextPolicy::choices()[$key] ?? [];
        if ($key === 'enablerss' ? !in_array($values, [[0], [0, 1, 2]], true) : (!in_array($key, ConfigContextPolicy::NATIVE_PROVIDER_BINARY_FIELDS, true) || !in_array($values, [[0], [0, 1]], true))) {
            throw new \DomainException('Unexpected provider choices');
        }
        $labels = [0 => Text::_('COM_UDDEIM_ADM_NO'), 1 => Text::_('COM_UDDEIM_ADM_YES')];
        if ($key === 'enablerss') {
            $labels[2] = Text::_('COM_UDDEIM_ADM_ADMINSONLY');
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
            $append((string)$value, Text::_($values === [0] ? 'COM_UDDEIM_CONFIG_STORED_UNAVAILABLE' : 'COM_UDDEIM_CONFIG_STORED_CHOICE'));
        }
    }
    private static function populateList(\Joomla\CMS\Form\Form $form, string $key, int|string $value, array $labels): void
    {
        $rule = DatabaseConfigWriter::policy()[$key] ?? [];
        $cryptmode = $key === 'cryptmode' && ($rule['kind'] ?? null) === 'cryptmode';
        $values = $cryptmode ? ['5', '4', '3', '2', '1', '0'] : ($rule['values'] ?? []);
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
        if (!in_array((string)$value, $values, true)) $append((string)$value, Text::_('COM_UDDEIM_CONFIG_STORED_CHOICE'));
    }
}
