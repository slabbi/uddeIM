<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;

/**
 * Rules per user group: a table with one row for each group of registered users. The value is the
 * stored setting, see GroupRules. The entry is sent as "<name>[group id][mode, to, max or stored]".
 */
class UddeimgrouprulesField extends FormField
{
    protected $type = 'Uddeimgrouprules';

    protected function getInput()
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()->useScript('showon');

        $groups = GroupRules::getGroups(new \uddeimconfigclass());
        $rules  = GroupRules::decode((string) $this->value);
        $rows   = '';

        foreach ($groups as $id => $group) {
            $rows .= $this->renderRow($id, $group, $rules[$id] ?? [], $group['parent'] ? $groups[$group['parent']]['title'] : '');
        }

        return '<div class="table-responsive"><table class="table" id="' . $this->id . '"><thead><tr>'
            . '<th scope="col">' . Text::_('COM_UDDEIM_GROUPRULES_GROUP') . '</th>'
            . '<th scope="col">' . Text::_('COM_UDDEIM_GROUPRULES_TO') . '</th>'
            . '<th scope="col">' . Text::_('COM_UDDEIM_GROUPRULES_MAX') . '</th>'
            . '<th scope="col">' . Text::_('COM_UDDEIM_MAILBOXLIMIT') . '</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
    }

    private function renderRow(int $id, array $group, array $rule, string $parent): string
    {
        $name    = $this->escape($this->name . '[' . $id . ']');
        $rowId   = $this->id . '_' . $id;
        $title   = $this->escape($group['title']);
        $to      = $rule['to'] ?? ($parent === '' ? 'all' : 'parent');
        $mode    = \is_array($to) ? 'groups' : $to;
        $same    = $parent === '' ? '' : $this->escape(Text::sprintf('COM_UDDEIM_GROUPRULES_PARENT', $parent));
        $modes   = ($same ? ['parent' => $same] : []) + ['all' => Text::_('COM_UDDEIM_GROUPRULES_ALL'), 'groups' => Text::_('COM_UDDEIM_GROUPRULES_GROUPS')];
        $options = '';
        $boxes   = '';

        foreach ($modes as $value => $text) {
            $options .= '<option value="' . $value . '"' . ($value === $mode ? ' selected' : '') . '>' . $text . '</option>';
        }

        foreach (UserGroupsHelper::getInstance()->getAll() as $other) {
            $boxId  = $rowId . '_to_' . (int) $other->id;
            $boxes .= '<div class="form-check"><input type="checkbox" class="form-check-input" id="' . $boxId . '" name="' . $name . '[to][]" value="' . (int) $other->id . '"'
                . (\is_array($to) && \in_array((int) $other->id, $to, true) ? ' checked' : '') . '>'
                . '<label class="form-check-label" for="' . $boxId . '">' . $this->escape($other->title) . '</label></div>';
        }

        $showon = $this->escape(json_encode([['field' => $this->name . '[' . $id . '][mode]', 'values' => ['groups'], 'sign' => '=', 'op' => '']]));

        return '<tr><th scope="row">' . str_repeat('<span class="text-muted" aria-hidden="true">&ndash; </span>', $group['level']) . $title . '</th>'
            . '<td><label class="visually-hidden" for="' . $rowId . '_mode">' . $title . ': ' . Text::_('COM_UDDEIM_GROUPRULES_TO') . '</label>'
            . '<select class="form-select" id="' . $rowId . '_mode" name="' . $name . '[mode]">' . $options . '</select>'
            . '<fieldset class="mt-2" data-showon=\'' . $showon . '\'><legend class="visually-hidden">' . $title . ': ' . Text::_('COM_UDDEIM_GROUPRULES_TO') . '</legend>' . $boxes . '</fieldset></td>'
            . $this->renderNumber($rowId, $name, 'max', $title . ': ' . Text::_('COM_UDDEIM_GROUPRULES_MAX'), 0, 10000, $rule, $same ?: Text::_('COM_UDDEIM_GROUPRULES_NOMAX'))
            . $this->renderNumber($rowId, $name, 'stored', $title . ': ' . Text::_('COM_UDDEIM_MAILBOXLIMIT'), MailboxLimit::LOWEST, MailboxLimit::HIGHEST, $rule, $same ?: Text::_('COM_UDDEIM_GROUPRULES_GENERAL'))
            . '</tr>';
    }

    private function renderNumber(string $rowId, string $name, string $key, string $label, int $min, int $max, array $rule, string $hint): string
    {
        return '<td><label class="visually-hidden" for="' . $rowId . '_' . $key . '">' . $label . '</label>'
            . '<input type="number" min="' . $min . '" max="' . $max . '" step="1" class="form-control validate-uddeim-number" style="min-width: 13rem" id="' . $rowId . '_' . $key . '" name="' . $name . '[' . $key . ']"'
            . ' value="' . ($rule[$key] ?? '') . '" placeholder="' . $hint . '"></td>';
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
