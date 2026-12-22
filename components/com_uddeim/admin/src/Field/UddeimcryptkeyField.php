<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
 * The message encryption key. The field stays locked until the administrator
 * opens it with the edit button and confirms the warning: a changed key does
 * not re-encrypt existing messages. A locked field is disabled and not sent.
 */
class UddeimcryptkeyField extends FormField
{
    protected $type = 'Uddeimcryptkey';

    protected function getInput()
    {
        $e       = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id      = $e($this->id);
        $edit    = $e(Text::_('COM_UDDEIM_CONFIG_KEY_EDIT'));

        $html = '<div class="input-group"><input id="' . $id . '" type="password" name="' . $e($this->name) . '" class="form-control" size="30" autocomplete="off" disabled value="' . $e((string) $this->value) . '"' . $this->getDescriptionAttribute() . '>'
            . '<button id="' . $id . '-edit" type="button" class="btn btn-outline-secondary" aria-controls="' . $id . '-warning" aria-expanded="false" title="' . $edit . '" aria-label="' . $edit . '"><span class="icon-edit" aria-hidden="true"></span></button></div>'
            . '<div id="' . $id . '-warning" class="alert alert-warning mt-2" hidden><p>' . $e(Text::_('COM_UDDEIM_CONFIG_KEY_WARNING')) . '</p>'
            . '<label><input id="' . $id . '-confirm" type="checkbox" name="cryptkey_confirm" value="1" disabled> ' . $e(Text::_('COM_UDDEIM_CONFIG_KEY_CONFIRM')) . '</label></div>';

        $script = <<<'JS'
(() => {
    const field = document.getElementById(%s);
    const button = document.getElementById(%s);
    const warning = document.getElementById(%s);
    const confirm = document.getElementById(%s);
    if (!field || !button || !warning || !confirm) return;
    const lock = () => { field.value = field.defaultValue; field.disabled = true; field.type = 'password'; confirm.checked = false; };
    button.addEventListener('click', () => {
        warning.hidden = !warning.hidden;
        button.setAttribute('aria-expanded', String(!warning.hidden));
        confirm.disabled = warning.hidden;
        if (warning.hidden) lock();
        else confirm.focus();
    });
    confirm.addEventListener('change', () => {
        if (!confirm.checked) { lock(); return; }
        field.disabled = false; field.type = 'text'; field.focus();
    });
})();
JS;
        $json = static fn(string $value): string => json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return $html . '<script>' . sprintf($script, $json($this->id), $json($this->id . '-edit'), $json($this->id . '-warning'), $json($this->id . '-confirm')) . '</script>';
    }

    /** aria-describedby for the description, like Joomla's own fields. */
    private function getDescriptionAttribute(): string
    {
        return $this->description ? ' aria-describedby="' . htmlspecialchars($this->id . '-desc', ENT_QUOTES, 'UTF-8') . '"' : '';
    }
}
