<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the messages of one conversation, received messages on the left and sent messages on the right.
// Values and what they contain: prepareItem() in src/View/Conversation/HtmlView.php. They are ready for output, do not
// escape them again. Keep the name of the form and of the checkboxes, the delete action needs them. Also keep the id
// of each message, links go to it, and the ids "uddeimdivlayer", they open and close the message.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Conversation\HtmlView $this */

$icons = ['reply.gif' => 'reply', 'page_white_magnify.gif' => 'open', 'forward.gif' => 'forward', 'restore.gif' => 'restore',
    'archive.gif' => 'archive', 'trash.gif' => 'trash', 'menu_new.gif' => 'pen'];
$latest = current(array_filter($this->items, fn (object $item): bool => $item->incoming)) ?: $this->items[0];
$answer = $latest->incoming ? $latest->open : $latest->compose;
?>
<input type="checkbox" class="uim-select-toggle visually-hidden" id="uim-select-messages" autocomplete="off">
<div class="uim-choices">
    <a class="uim-btn uim-primary" href="<?php echo $answer['url']; ?>"><span class="uim-i uim-i-<?php echo $icons[$answer['icon']]; ?>"></span><?php echo $answer['label']; ?></a>
    <label class="uim-chip uim-select" for="uim-select-messages"><?php echo _UDDEIM_SELECT; ?></label>
</div>
<form method="post" name="messages" action="<?php echo $this->formAction; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-bulk">
        <label><input type="checkbox" name="arcmes[]" value="" autocomplete="off" onclick="wiglwogl(this);"> <?php echo _UDDEIM_CHECKALL; ?></label>
        <button type="submit" class="uim-iconbtn uim-danger" formaction="<?php echo $this->deleteUrl; ?>" title="<?php echo _UDDEIM_TRASHCHECKED; ?>" aria-label="<?php echo _UDDEIM_TRASHCHECKED; ?>"><span class="uim-i uim-i-trash"></span></button>
    </div>
    <ul class="uim-talk">
        <?php foreach ($this->items as $i => $item) : ?>
            <?php
            $number = $i + 1;
            // A click on the first words opens the message and marks a received message as read.
            $openLink = $item->passwordUrl ?: 'javascript:uddeIMtoggleread("' . $number . '",true' . ($item->incoming ? ',"' . $item->id . '"' : '') . ');';
            ?>
            <li id="m<?php echo $item->id; ?>" class="uim-bubble<?php echo $item->incoming ? '' : ' uim-mine'; ?>">
                <input type="checkbox" class="uim-check" name="arcmes[]" value="<?php echo $item->id; ?>" autocomplete="off" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->date; ?>">
                <div class="uim-balloon">
                    <?php // All guests share one conversation, and a system message has its own sender. ?>
                    <?php if ($item->incoming && (!$this->partnerId || $item->name !== $this->partnerName)) : ?>
                        <div class="uim-sender"><?php echo $item->userId ? $item->name : $item->user; ?></div>
                    <?php endif; ?>
                    <div id="uddeimdivlayerpreview_<?php echo $number; ?>" style="display:<?php echo $item->expanded ? 'none' : 'inline'; ?>;">
                        <a class="uim-preview" href='<?php echo $openLink; ?>'><?php echo $item->text; ?></a>
                    </div>
                    <div id="uddeimdivlayer_<?php echo $number; ?>" style="display:<?php echo $item->expanded ? 'inline' : 'none'; ?>;">
                        <div class="uddeim-messagebody2"><?php echo $item->body; ?></div>
                        <?php echo $item->files; ?>
                    </div>
                    <div class="uim-under">
                        <span class="uim-date"><?php echo $item->origin . $item->date; ?></span>
                        <?php if ($item->attachments) : ?><span class="uim-i uim-i-clip" role="img" aria-label="<?php echo _UDDEIM_ATTACHMENT; ?>" title="<?php echo _UDDEIM_ATTACHMENT; ?>"></span><?php endif; ?>
                        <?php if ($item->reported) : ?><span class="uim-reported"><?php echo _UDDEIM_SPAMCONTROL_MARKED; ?></span><?php endif; ?>
                        <span class="uim-star"><?php echo $item->flagStatus; ?></span>
                        <span class="uim-status"><?php echo $item->readStatus; ?></span>
                        <details class="uim-more">
                            <summary class="uim-iconbtn" title="<?php echo _UDDEIM_MORE; ?>" aria-label="<?php echo _UDDEIM_MORE . ': ' . Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?>"><span class="uim-i uim-i-more"></span></summary>
                            <div>
                                <?php foreach (array_merge([$item->open], array_values($item->actions)) as $action) : ?>
                                    <a href="<?php echo $action['url']; ?>"><span class="uim-i uim-i-<?php echo $icons[$action['icon']] ?? 'open'; ?>"></span><span class="uim-label"><?php echo $action['label']; ?></span></a>
                                <?php endforeach; ?>
                                <?php if ($item->reportUrl) : ?>
                                    <a href="<?php echo $item->reportUrl; ?>"><span class="uim-i uim-i-flag"></span><span class="uim-label"><?php echo $item->reported ? _UDDEIM_SPAMCONTROL_UNREPORT : _UDDEIM_SPAMCONTROL_REPORT; ?></span></a>
                                <?php endif; ?>
                            </div>
                        </details>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</form>
