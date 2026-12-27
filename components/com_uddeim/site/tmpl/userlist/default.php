<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The form to make or change a contact list.
// Values and what they contain: components/com_uddeim/src/View/UserList/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names and ids of the form, its fields and the two boxes: the script that moves the users needs them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\UserList\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<div id="uddeim-writeform" class="user-list">
    <script>
    // The server saves the users from the hidden field "listids": fill it with the users in the right box.
    function uddeIMpresaveList() {
        var rightBox = document.getElementById('userlist');
        var hiddenField = document.getElementById('listids');
        if (rightBox && hiddenField) {
            hiddenField.value = Array.from(rightBox.options, function (option) { return option.value; }).join(',');
        }
        return true;
    }
    </script>
    <?php if ($this->limitWarning) : ?>
        <div id="uddeim-toplines"><p><?php echo $this->limitWarning; ?></p></div>
    <?php endif; ?>
    <br />
    <form name="listsform" id="listsform" data-uddeim-list-limit-message="<?php echo $this->limitText; ?>" method="post" action="<?php echo $this->formAction; ?>" onsubmit="return uddeIMpresaveList();">
        <?php echo HTMLHelper::_('form.token'); ?>
        <?php echo _UDDEIM_LISTSNAMEWO; ?><br />
        <input type="text" name="listname" aria-label="<?php echo _UDDEIM_LISTSNAMEWO; ?>" size="20" maxlength="40" value="<?php echo $this->item->name; ?>" /><br />
        <?php echo _UDDEIM_LISTSDESC; ?><br />
        <textarea name="listdesc" aria-label="<?php echo _UDDEIM_LISTSDESC; ?>" rows="5" cols="40"><?php echo $this->item->description; ?></textarea><br />
        <?php if ($this->isAdmin) : ?>
            <?php foreach ([_UDDEIM_LISTGLOBAL_P0, _UDDEIM_LISTGLOBAL_P1, _UDDEIM_LISTGLOBAL_P2] as $type => $label) : ?>
                <label><input type="radio"<?php echo $this->item->type === $type ? ' checked="checked"' : ''; ?> name="listglobal" value="<?php echo $type; ?>" /><?php echo $label; ?></label><br />
            <?php endforeach; ?>
        <?php endif; ?>
        <input type="hidden" name="listids" id="listids" value="<?php echo $this->item->userIds; ?>" />
        <br />
        <table class="uddeim-listmembers" border="0" cellspacing="10" cellpadding="0">
            <tr>
                <td valign="top" nowrap="nowrap">
                    <select multiple="multiple" id="selectionlist" aria-label="<?php echo _UDDEIM_USERLIST; ?>" name="selectionlist[]" class="inputbox form-select" style="background-color:ghostwhite;min-width:12em" ondblclick="userlistdblclick(this, 'listsform', 'selectionlist', 'userlist', <?php echo $this->maxMembers; ?>)" size="10">
                        <?php foreach ($this->candidates as $id => $name) : ?>
                            <option value="<?php echo $id; ?>"><?php echo $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td valign="middle" style="padding:0 8px;">
                    <input type="button" name="buttonadd" class="btn btn-sm btn-outline-primary" value="&nbsp;&raquo;&nbsp;" onclick="uddeIMaddToSelection('listsform', 'selectionlist', 'userlist', <?php echo $this->maxMembers; ?>);" /><br />
                    <input type="button" name="buttonadd" class="btn btn-sm btn-outline-danger" value="&nbsp;&laquo;&nbsp;" onclick="uddeIMremoveFromSelection('listsform', 'userlist', 'selectionlist', <?php echo $this->maxMembers; ?>);" />
                </td>
                <td valign="top">
                    <select multiple="multiple" id="userlist" aria-label="<?php echo _UDDEIM_LISTS; ?>" name="userlist[]" class="inputbox form-select" style="background-color:ivory;min-width:12em" ondblclick="selectionlistdblclick(this, 'listsform', 'userlist', 'selectionlist', <?php echo $this->maxMembers; ?>)" size="10">
                        <?php foreach ($this->members as $id => $name) : ?>
                            <option value="<?php echo $id; ?>"><?php echo $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        </table>
        <br />
        <input type="submit" name="reply" class="button btn btn-sm btn-primary" value="<?php echo _UDDEIM_SAVE; ?>" />
        <br /><br />
    </form>
</div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
