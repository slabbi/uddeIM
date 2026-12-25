<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The help page.
// Values and what they contain: components/com_uddeim/src/View/Help/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Help\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<div id="uddeim-bottomlines">
    <p><b><?php echo _UDDEIM_HELP_HEADLINE1; ?></b></p>
    <p><?php echo _UDDEIM_HELP_HEADLINE2; ?></p>
    <?php foreach ($this->sections as $section) : ?>
        <p><b><?php if ($section->icon) : ?><img src="<?php echo $this->icon($section->icon); ?>" alt="<?php echo $section->title; ?>"<?php echo $section->icon === 'menu_postbox.png' ? ' style="height:18px;"' : ''; ?> /><?php endif; ?> <?php echo $section->title; ?></b></p>
        <p><?php echo $section->text; ?></p>
        <?php if ($section->items) : ?>
            <ul>
                <?php foreach ($section->items as $item) : ?>
                    <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
