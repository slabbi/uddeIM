<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the form to make or change a contact list, beside all lists.
// Values and what they contain: src/View/UserList/HtmlView.php. They are ready for output, do not escape them again.
// The script templates/modern/js/uddeimmodern.js shows the members and fills the field "listids", that is saved.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\UserList\HtmlView $this */

$item  = $this->item;
$lists = $this->getLists();
// The names are escaped for HTML, the script puts them on the page as plain text.
$plain = fn (array $names): array => array_map(
    fn (int $id, string $name): array => [$id, html_entity_decode($name, ENT_QUOTES, 'UTF-8')], array_keys($names), $names
);
$data  = [
    'members' => $plain($this->members),
    'users'   => $plain($this->candidates),
    'max'     => $this->maxMembers,
    'count'   => Text::_('COM_UDDEIM_MODERN_MEMBER_COUNT'),
    'remove'  => Text::_('COM_UDDEIM_MODERN_REMOVE'),
];
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes uim-reading">
    <div class="uim-list"><?php echo $lists ? uddeIMrenderLayout('mailbox.contactlists', ['view' => $lists, 'current' => $item->id], $this->config) : ''; ?></div>
    <div class="uim-main">
        <a class="uim-back" href="<?php echo $this->link('showlists'); ?>"><span class="uim-i uim-i-back"></span><?php echo _UDDEIM_LISTS; ?></a>
        <h3><?php echo Text::_($item->id ? 'COM_UDDEIM_MODERN_EDIT_LIST' : 'COM_UDDEIM_MODERN_NEW_LIST_TITLE'); ?></h3>
        <?php if ($item->creator !== '') : ?>
            <p class="uim-lead"><?php echo _UDDEIM_LISTGLOBAL_CREATOR . ' ' . $item->creator; ?></p>
        <?php endif; ?>
        <?php if (count($this->members) > $this->maxMembers) : ?>
            <p class="uddeim-warning"><?php echo $this->limitWarning; ?></p>
        <?php endif; ?>
        <form name="listsform" id="listsform" class="uim-form" method="post" action="<?php echo $this->formAction; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <input type="hidden" name="listids" id="listids" value="<?php echo $item->userIds; ?>">

            <label class="uim-caption" for="uim-listname"><?php echo _UDDEIM_LISTSNAMEWO; ?></label>
            <input type="text" class="form-control" id="uim-listname" name="listname" maxlength="40" autocomplete="off" required value="<?php echo $item->name; ?>">
            <p class="uim-note" id="uim-listhint"<?php echo $item->name === '' ? ' hidden' : ''; ?>><?php echo Text::sprintf('COM_UDDEIM_MODERN_LIST_HINT', '<b>#' . $item->name . '</b>'); ?></p>

            <label class="uim-caption" for="uim-listdesc"><?php echo _UDDEIM_LISTSDESC; ?></label>
            <textarea class="inputbox" id="uim-listdesc" name="listdesc" rows="2"><?php echo $item->description; ?></textarea>

            <div class="uim-caption"><label for="uim-adduser"><?php echo Text::_('COM_UDDEIM_MODERN_MEMBERS'); ?></label><span class="uim-note" id="uim-membercount" aria-live="polite"></span></div>
            <div class="uim-members" id="uim-members">
                <ul></ul>
                <input type="text" id="uim-adduser" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="uim-users" placeholder="<?php echo Text::_('COM_UDDEIM_MODERN_ADD'); ?>">
                <button type="button" class="uim-iconbtn" id="uim-allusers" title="<?php echo _UDDEIM_SHOWUSERS; ?>" aria-label="<?php echo _UDDEIM_SHOWUSERS; ?>"><span class="uim-i uim-i-down"></span></button>
            </div>
            <ul class="uim-users" id="uim-users" role="listbox" aria-label="<?php echo _UDDEIM_USERLIST; ?>" hidden></ul>
            <p class="uim-note" id="uim-nousers" role="status" hidden><?php echo Text::_('COM_UDDEIM_MODERN_NO_USERS'); ?></p>
            <script type="application/json" id="uim-listdata"><?php echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>

            <?php if ($this->isAdmin) : ?>
                <div class="uim-caption"><?php echo _UDDEIM_LISTGLOBAL_TYPE; ?><span class="uim-note"><?php echo Text::_('COM_UDDEIM_MODERN_ADMINS_ONLY'); ?></span></div>
                <div class="uim-box" role="radiogroup" aria-label="<?php echo _UDDEIM_LISTGLOBAL_TYPE; ?>">
                    <?php foreach ([_UDDEIM_LISTGLOBAL_P0, _UDDEIM_LISTGLOBAL_P1, _UDDEIM_LISTGLOBAL_P2] as $type => $label) : ?>
                        <label class="uim-option"><input type="radio" name="listglobal" value="<?php echo $type; ?>"<?php echo $item->type === $type ? ' checked' : ''; ?>><span><?php echo $label; ?></span></label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="uim-save">
                <button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button>
                <?php if ($this->deleteUrl) : ?>
                    <details class="uim-delete">
                        <summary class="uim-btn uim-danger"><span class="uim-i uim-i-trash"></span><?php echo Text::_('JACTION_DELETE'); ?></summary>
                        <div class="uim-sure">
                            <p><?php echo Text::sprintf('COM_UDDEIM_MODERN_DELETE_LIST', $item->name); ?></p>
                            <button type="button" class="uim-btn" data-uim-close><?php echo Text::_('JCANCEL'); ?></button>
                            <a class="uim-btn uim-danger" href="<?php echo $this->deleteUrl; ?>"><?php echo Text::_('JACTION_DELETE'); ?></a>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
