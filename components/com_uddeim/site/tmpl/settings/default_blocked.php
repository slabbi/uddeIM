<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: blocked users.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo _UDDEIM_BLOCKSYSTEM; ?></h4>
<?php if (!$this->blocked->users) : ?>
    <p><?php echo _UDDEIM_NOBODYBLOCKED; ?></p>
<?php else : ?>
    <p><?php echo _UDDEIM_BLOCKS_EXP; ?></p>
    <p><?php echo _UDDEIM_YOUBLOCKED_PRE . count($this->blocked->users) . _UDDEIM_YOUBLOCKED_POST; ?></p>
    <div id="uddeim-overview">
        <?php foreach ($this->blocked->users as $user) : ?>
            <?php echo $user->name; ?>&nbsp;&nbsp;<a href="<?php echo $user->url; ?>"><?php echo _UDDEIM_UNBLOCKNOW; ?></a><br />
        <?php endforeach; ?>
    </div>
    <p><?php echo $this->blocked->alert ? _UDDEIM_BLOCKALERT_EXP_ON : _UDDEIM_BLOCKALERT_EXP_OFF; ?></p>
<?php endif; ?>
