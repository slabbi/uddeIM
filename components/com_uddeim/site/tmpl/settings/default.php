<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user. Every part has its own template: default_blocked.php and so on.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */

$parts = array_keys(array_filter([
    'blocked'      => $this->blocked,
    'notification' => $this->notification,
    'responder'    => $this->responder,
    'forward'      => $this->forward,
    'forumnotices' => $this->forumNotices,
    'options'      => $this->options,
    'download'     => $this->download,
    'feed'         => $this->feedUrl,
]));
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php foreach ($parts as $part) : ?>
    <div class="uddeim-set-block">
        <?php echo $this->loadTemplate($part); ?>
    </div>
<?php endforeach; ?>
<?php if (!$parts) : ?>
    <div id="uddeim-toplines"><?php echo _UDDEIM_NOSETTINGS; ?></div>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
