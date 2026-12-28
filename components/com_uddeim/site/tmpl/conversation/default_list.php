<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The messages of one conversation.
// Values and what they contain: components/com_uddeim/src/View/MessageListHtmlView.php
// and, for one message, prepareItem() in components/com_uddeim/src/View/Conversation/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the name of the form and of the checkboxes, the delete action needs them. Also keep the id of
// each message, links go to it, and the ids "uddeimdivlayer", they open and close the message.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Conversation\HtmlView $this */

// No white space between the links in one cell: some uddeIM styles hide the line breaks between them.
$image = fn (string $file, string $label): string
    => '<img src="' . $this->icon($file) . '" alt="' . $label . '" title="' . $label . '" />';

$actionLink = fn (array $action, bool $icon): string
    => '<a href="' . $action['url'] . '">' . ($icon ? $image($action['icon'], $action['label']) : $action['label']) . '</a>';

$icons = (bool) $this->config->actionicons;
$cell  = 'padding:4px; border-bottom:none; ';
?>
<form method="post" name="messages" action="<?php echo $this->formAction; ?>">
<?php echo HTMLHelper::_('form.token'); ?>
<div id="uddeim-overview">
<table cellpadding="7" width="100%">
    <tr>
        <th style="border:none; text-align:center;" class="sectiontableheader"><input type="checkbox" name="arcmes[]" value="" onclick="wiglwogl(this);" title="<?php echo _UDDEIM_CHECKALL; ?>" aria-label="<?php echo _UDDEIM_CHECKALL; ?>" /></th>
        <th style="border:none;" class="sectiontableheader">&nbsp;</th>
        <th style="border:none;" class="sectiontableheader"><?php echo _UDDEIM_FROM; ?>&ensp;<span class="badge"><?php echo $this->partnerName; ?></span></th>
        <th style="border:none;" class="sectiontableheader"><?php echo _UDDEIM_DATE; ?></th>
        <th style="border:none;" class="sectiontableheader"><span class="visually-hidden"><?php echo \Joomla\CMS\Language\Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?></span></th>
    </tr>
    <?php foreach ($this->items as $i => $item) : ?>
        <?php
        $number = $i + 1;
        // A click on the first words opens the message and marks a received message as read. A click on the open message closes it.
        $openLink  = $item->passwordUrl ?: 'javascript:uddeIMtoggleread("' . $number . '",true' . ($item->incoming ? ',"' . $item->id . '"' : '') . ');';
        $closeLink = 'javascript:uddeIMtoggleread("' . $number . '",true);';
        ?>
        <tr class="uddeim-messagebody2header" id="m<?php echo $item->id; ?>">
            <td style="<?php echo $cell; ?>border-right:none; width:32px; text-align:center; vertical-align:top"><input type="checkbox" name="arcmes[]" value="<?php echo $item->id; ?>" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->name . ', ' . $item->date; ?>" /></td>
            <td style="<?php echo $cell; ?>border-right:none; width:32px; text-align:center; vertical-align:top"><?php echo $item->readStatus . ($item->attachments ? '<br />' . $image('attachment.gif', _UDDEIM_ATTACHMENT) : '') . $item->flagStatus; ?></td>
            <td style="<?php echo $cell; ?>border-right:none; vertical-align:top"><?php echo $item->user; ?></td>
            <td style="<?php echo $cell; ?>border-right:none; vertical-align:top"><?php echo $item->origin . $item->date; ?><?php if ($item->reported) : ?><br /><div class="uddeim-messagefrom-spam badge bg-success"><?php echo _UDDEIM_SPAMCONTROL_MARKED; ?></div><?php endif; ?><?php if ($item->reportUrl) : ?><a class="uddeim-messageactionlink-spam<?php echo $item->reported ? ' unreport' : ''; ?>" href="<?php echo $item->reportUrl; ?>"><?php echo $item->reported ? _UDDEIM_SPAMCONTROL_UNREPORT : _UDDEIM_SPAMCONTROL_REPORT; ?></a>&nbsp;<?php endif; ?></td>
            <td <?php echo $icons ? 'style="' . $cell . 'width:32px; text-align:center; vertical-align:top"' : 'style="' . $cell . 'vertical-align:top" class="pathway"'; ?>><?php echo implode('<br />', array_map(fn (array $action): string => $actionLink($action, $icons), $item->actions)) . ($icons ? '' : '<br /><br />' . $actionLink($item->compose, false)); ?></td>
        </tr>
        <tr class="uddeim-messagebody2body">
            <td colspan="4" style="padding:8px; border-top:none; border-right:none;">
                <div id="uddeimdivlayerpreview_<?php echo $number; ?>" style="display:<?php echo $item->expanded ? 'none' : 'inline'; ?>;">
                    <div class="uddeim-messagebody2"><a href='<?php echo $openLink; ?>'><?php echo $item->text; ?></a></div>
                </div>
                <div id="uddeimdivlayer_<?php echo $number; ?>" style="display:<?php echo $item->expanded ? 'inline' : 'none'; ?>;">
                    <div class="uddeim-messagebody2"><a href='<?php echo $closeLink; ?>'><?php echo $item->body; ?></a></div>
                    <?php echo $item->files; ?>
                </div>
            </td>
            <td style="padding:4px; border-top:none; border-left:none; width:32px; text-align:center; vertical-align:top"><?php echo $actionLink($item->compose, $icons) . '<br />' . $actionLink($item->open, true); ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($this->config->bottomlineicons) : ?>
        <tr>
            <th style="border:none; text-align:center;" class="sectiontablefooter"><a href="#" onclick="inboxDelete('<?php echo $this->deleteUrl; ?>'); return false;"><?php echo $image('trash.gif', _UDDEIM_TRASHCHECKED); ?></a></th>
            <?php echo str_repeat('<th style="border:none;" class="sectiontablefooter">&nbsp;</th>', 4); ?>
        </tr>
    <?php endif; ?>
</table>
</div>
</form>
