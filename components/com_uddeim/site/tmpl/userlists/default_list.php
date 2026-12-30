<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The contact lists: the table.
// Values and what they contain: components/com_uddeim/src/View/UserLists/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the name of the form and of the checkboxes, the delete action needs them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\UserLists\HtmlView $this */

// No white space between the links in one cell: some uddeIM styles hide the line breaks between them.
$actionLink = fn (array $action): string => '<a href="' . $action['url'] . '">' . ($this->config->actionicons
    ? '<img src="' . $this->icon($action['icon']) . '" alt="' . $action['label'] . '" title="' . $action['label'] . '" />'
    : $action['label']) . '</a>';
?>
<form method="post" name="messages" action="<?php echo $this->formAction; ?>">
<?php echo HTMLHelper::_('form.token'); ?>
<div id="uddeim-overview">
<table class="uddeim-lists" cellpadding="7" width="100%">
    <tr>
        <th style="text-align:center;" class="sectiontableheader"><input type="checkbox" name="arcmes[]" value="" onclick="wiglwogl(this);" title="<?php echo _UDDEIM_CHECKALL; ?>" aria-label="<?php echo _UDDEIM_CHECKALL; ?>" /></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_LISTSNAME; ?></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_LISTSDESC; ?></th>
        <th style="text-align:center;" class="sectiontableheader"><?php echo _UDDEIM_LISTGLOBAL_ENTRIES; ?></th>
        <?php if ($this->isAdmin) : ?>
            <th style="text-align:center;" class="sectiontableheader"><?php echo _UDDEIM_LISTGLOBAL_TYPE; ?></th>
        <?php endif; ?>
        <th class="sectiontableheader"><span class="visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?></span></th>
    </tr>
    <?php foreach ($this->items as $i => $item) : ?>
        <tr class="sectiontableentry<?php echo $i % 2 + 1; ?>">
            <td style="width:32px; text-align:center; vertical-align:middle"><input type="checkbox" name="arcmes[]" value="<?php echo $item->id; ?>" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->name; ?>" /></td>
            <td style="vertical-align:middle"><a href="<?php echo $item->url; ?>"><?php echo $item->name; ?></a></td>
            <td style="vertical-align:middle"><?php echo $item->description; ?><?php if ($item->creator !== '') : ?><br /><br /><?php echo _UDDEIM_LISTGLOBAL_CREATOR . ' ' . $item->creator; ?><?php endif; ?></td>
            <td style="text-align:center; vertical-align:middle"><?php echo $item->members; ?></td>
            <?php if ($this->isAdmin) : ?>
                <td style="text-align:center; vertical-align:middle"><?php echo $item->type; ?></td>
            <?php endif; ?>
            <td <?php echo $this->config->actionicons ? 'style="width:32px; text-align:center; vertical-align:middle"' : 'class="pathway"'; ?>><?php echo implode('<br />', array_map($actionLink, $item->actions)); ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($this->config->bottomlineicons) : ?>
        <tr>
            <th style="text-align:center;" class="sectiontablefooter"><a href="#" onclick="listsDelete('<?php echo $this->deleteUrl; ?>'); return false;"><img src="<?php echo $this->icon('trash.gif'); ?>" alt="<?php echo _UDDEIM_TRASHCHECKED; ?>" title="<?php echo _UDDEIM_TRASHCHECKED; ?>" /></a></th>
            <th class="sectiontablefooter">&nbsp;</th>
            <th class="sectiontablefooter"><a href="<?php echo $this->newUrl; ?>"><?php echo _UDDEIM_LISTSNEW; ?></a></th>
            <?php echo str_repeat('<th class="sectiontablefooter">&nbsp;</th>', $this->isAdmin ? 3 : 2); ?>
        </tr>
    <?php endif; ?>
</table>
</div>
</form>
