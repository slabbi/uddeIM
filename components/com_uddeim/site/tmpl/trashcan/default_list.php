<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The trash can: the list of messages.
// Values and what they contain: components/com_uddeim/src/View/MessageListHtmlView.php
// and, for one message, prepareItem() in components/com_uddeim/src/View/Trashcan/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Trashcan\HtmlView $this */

$restoreLink = fn (array $action): string => '<a href="' . $action['url'] . '">' . ($this->config->actionicons
    ? '<img src="' . $this->icon($action['icon']) . '" alt="' . $action['label'] . '" title="' . $action['label'] . '" />'
    : $action['label']) . '</a>';
?>
<div id="uddeim-overview">
<table cellpadding="7" width="100%">
    <tr>
        <th class="sectiontableheader">&nbsp;</th>
        <th class="sectiontableheader"><?php echo _UDDEIM_FROM; ?> / <?php echo _UDDEIM_TO; ?></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_MESSAGE; ?></th>
        <th class="sectiontableheader"><?php echo _UDDEIM_DELETED; ?></th>
        <th class="sectiontableheader"><span class="visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?></span></th>
    </tr>
    <?php foreach ($this->items as $i => $item) : ?>
        <tr class="sectiontableentry<?php echo $i % 2 + 1; ?>">
            <td style="width:32px; text-align:center; vertical-align:middle"><?php echo $item->readStatus; ?><?php if ($item->attachments) : ?><br /><img src="<?php echo $this->icon('attachment.gif'); ?>" alt="<?php echo _UDDEIM_ATTACHMENT; ?>" title="<?php echo _UDDEIM_ATTACHMENT; ?>" border="0" /><?php endif; ?></td>
            <td <?php echo $item->userStyle; ?>><?php echo $item->user; ?></td>
            <td class="uddeim-teaser"><?php echo $item->text; ?></td>
            <td><?php echo $item->date; ?></td>
            <td <?php echo $this->config->actionicons ? 'style="width:32px; text-align:center; vertical-align:middle"' : 'class="pathway"'; ?>><?php echo $restoreLink($item->actions['restore']); ?></td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
