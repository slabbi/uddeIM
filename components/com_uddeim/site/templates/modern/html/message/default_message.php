<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": one message with its actions, sender or recipient, text and attachments.
// Values and what they contain: prepareItem() in src/View/Message/HtmlView.php. They are ready for output,
// do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Message\HtmlView $this */

$item    = $this->item;
$config  = $this->config;
$icons   = ['forward' => 'forward', 'archive' => 'archive', 'delete' => 'trash', 'recall' => 'restore', 'block' => 'block', 'spam' => 'flag'];
$more    = array_intersect_key($item->actions, ['block' => 1, 'spam' => 1]);
$actions = array_diff_key($item->actions, $more);
// A guest has no profile, "user" also has the e-mail address of a guest.
$name    = $item->userId ? ($config->showcblink ? uddeIMgetLinkOnly($item->userId, $item->name, $config) : $item->name) : '';
?>
<div class="uim-bar">
    <?php foreach ($actions as $key => $action) : ?>
        <a class="uim-btn uim-<?php echo $key; ?>" href="<?php echo $action['url']; ?>" title="<?php echo $action['label']; ?>"><span class="uim-i uim-i-<?php echo $icons[$key]; ?>"></span><span class="uim-label"><?php echo $action['label']; ?></span></a>
    <?php endforeach; ?>
    <?php if ($more) : ?>
        <details class="uim-more">
            <summary class="uim-iconbtn" title="<?php echo _UDDEIM_MORE; ?>" aria-label="<?php echo _UDDEIM_MORE . ': ' . Text::_('COM_UDDEIM_MODERN_ACTIONS'); ?>"><span class="uim-i uim-i-more"></span></summary>
            <div>
                <?php foreach ($more as $key => $action) : ?>
                    <a href="<?php echo $action['url']; ?>"><span class="uim-i uim-i-<?php echo $icons[$key]; ?>"></span><span class="uim-label"><?php echo $action['label']; ?></span></a>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>
</div>
<div class="uim-from">
    <?php echo uddeIMrenderLayout('mailbox.avatar', ['item' => $item, 'config' => $config], $config); ?>
    <div>
        <h3><?php echo $name ? ($item->sent ? '<span class="uim-to">' . _UDDEIM_TO . ':</span> ' : '') . $name : $item->user; ?></h3>
        <span class="uim-date"><?php echo $item->origin . $item->date; ?></span>
    </div>
    <?php if ($item->reported) : ?>
        <span class="uim-reported"><?php echo _UDDEIM_SPAMCONTROL_MARKED; ?></span>
    <?php endif; ?>
</div>
<?php if ($item->original || $item->replies) : ?>
    <p class="uim-related">
        <?php if ($item->original) : ?>
            <?php echo $item->original->url
                ? '<a href="' . $item->original->url . '">' . _UDDEIM_PMNAV_THISISARESPONSE . ' ' . _UDDEIM_PMNAV_EXISTS . '</a>'
                : _UDDEIM_PMNAV_THISISARESPONSE . ' ' . _UDDEIM_PMNAV_DELETED; ?>
        <?php endif; ?>
        <?php foreach ($item->replies as $reply) : ?>
            <a href="<?php echo $reply->url; ?>"><?php echo _UDDEIM_PMNAV_THEREARERESPONSES . ' ' . _UDDEIM_PMNAV_EXISTS . ($reply->copy ? ' ' . _UDDEIM_PMNAV_COPY2ME : ''); ?></a>
        <?php endforeach; ?>
    </p>
<?php endif; ?>
<div class="uddeim-messagebody"><?php echo $item->body; ?></div>
<?php echo $item->files; ?>
