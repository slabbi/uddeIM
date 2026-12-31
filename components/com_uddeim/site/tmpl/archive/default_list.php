<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The archive: the list of messages.
// Values and what they contain: components/com_uddeim/src/View/MessageListHtmlView.php
// and, for one message, prepareItem() in components/com_uddeim/src/View/Archive/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the name of the form and of the checkboxes, the delete and download actions need them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Archive\HtmlView $this */

// No white space between the links in one cell: some uddeIM styles hide the line breaks between them.
$image = fn (string $file, string $label): string
    => '<img src="' . $this->icon($file) . '" alt="' . $label . '" title="' . $label . '" border="0" />';

$actionLink = fn (array $action): string => '<a href="' . $action['url'] . '">' . ($this->config->actionicons
    ? '<img src="' . $this->icon($action['icon']) . '" alt="' . $action['label'] . '" title="' . $action['label'] . '" />'
    : $action['label']) . '</a>';

$sortLink = fn (string $column): string => !isset($this->sortLinks[$column]) ? '' : '&nbsp;<a href="'
    . $this->sortLinks[$column]['url'] . '">' . $image($this->sortLinks[$column]['icon'], $this->sortLinks[$column]['label']) . '</a>';
?>
<form method="post" name="messages" action="<?php echo $this->formAction; ?>">
<?php echo HTMLHelper::_('form.token'); ?>
<div id="uddeim-overview">
<table cellpadding="7" width="100%">
    <tr>
        <th style="text-align:center;" class="sectiontableheader"><input type="checkbox" name="arcmes[]" value="" onclick="wiglwogl(this);" title="<?php echo _UDDEIM_CHECKALL; ?>" aria-label="<?php echo _UDDEIM_CHECKALL; ?>" /></th>
        <th class="sectiontableheader">&nbsp;</th>
        <th class="sectiontableheader"><?php echo _UDDEIM_FROM . $sortLink('user'); ?></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_MESSAGE; ?></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_DATE . $sortLink('date'); ?></th>
        <th class="sectiontableheader"><span class="visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?></span></th>
    </tr>
    <?php foreach ($this->items as $i => $item) : ?>
        <tr class="sectiontableentry<?php echo $i % 2 + 1; ?>">
            <td style="width:32px; text-align:center; vertical-align:middle"><input type="checkbox" name="arcmes[]" value="<?php echo $item->id; ?>" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->name . ', ' . $item->date; ?>" /></td>
            <td style="width:32px; text-align:center; vertical-align:middle"><?php echo $item->readStatus . ($item->attachments ? '<br />' . $image('attachment.gif', _UDDEIM_ATTACHMENT) : '') . ($item->flagStatus ? '<br /><br />' . $item->flagStatus : ''); ?></td>
            <td <?php echo $item->userStyle; ?>><?php echo $item->user; ?></td>
            <td><a href="<?php echo $item->url; ?>"><?php echo $item->origin . $item->text; ?></a></td>
            <td><?php echo $item->date; ?></td>
            <td <?php echo $this->config->actionicons ? 'style="width:32px; text-align:center; vertical-align:middle"' : 'class="pathway"'; ?>><?php echo implode('<br />', array_map($actionLink, $item->actions)); ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($this->config->bottomlineicons) : ?>
        <tr>
            <th style="text-align:left;" class="sectiontablefooter" colspan="2"><?php if ($this->downloadUrl) : ?><a href="#" onclick="archiveDownload('<?php echo $this->downloadUrl; ?>'); return false;"><?php echo $image('disk.gif', \Joomla\CMS\Language\Text::_('COM_UDDEIM_DOWNLOAD_CHECKED')); ?></a>&nbsp;<?php endif; ?><?php if ($this->exportUrl) : ?><a href="#" onclick="archiveDownload('<?php echo $this->exportUrl; ?>'); return false;"><img src="<?php echo $this->icon('email.gif'); ?>" alt="<?php echo _UDDEIM_EXPORT_NOW; ?>" title="<?php echo _UDDEIM_EXPORT_NOW; ?>" /></a>&nbsp;<?php endif; ?><a href="#" onclick="archiveTrash('<?php echo $this->deleteUrl; ?>'); return false;"><img src="<?php echo $this->icon('trash.gif'); ?>" alt="<?php echo _UDDEIM_TRASHCHECKED; ?>" title="<?php echo _UDDEIM_TRASHCHECKED; ?>" /></a></th>
            <?php echo str_repeat('<th class="sectiontablefooter">&nbsp;</th>', 4); ?>
        </tr>
    <?php endif; ?>
</table>
</div>
</form>
