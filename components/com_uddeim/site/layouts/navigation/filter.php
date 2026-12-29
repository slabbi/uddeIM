<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The filter above or below a list of messages. It can be on the page twice, so do not use ids for the fields.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/**
 * @var array    $displayData
 * @var string   $action      Address the form is sent to
 * @var int      $sort        Sort order of the list
 * @var int      $kind        Kind of messages: 0 = all, 1 = private messages, 2 = notices of the forum
 * @var string   $title       Explanation of the filter
 * @var string   $result      Number of messages the filter finds, empty when no filter is used
 * @var string[] $users       Names to choose from, user id => name (0 = all users, -1 = guests)
 * @var int      $user        Chosen user id
 * @var bool     $unread      Only unread messages
 * @var bool     $flagged     Only messages with a star
 * @var bool     $showFlagged Show the choice for messages with a star
 */
extract($displayData);
?>
<div id="uddeim-filter">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tr>
            <td align="left"><?php echo $result ?: '&nbsp;'; ?></td>
            <td align="right">
                <form name="filterform" method="post" action="<?php echo $action; ?>">
                    <?php echo HTMLHelper::_('form.token'); ?>
                    <input type="hidden" name="sort_mode" value="<?php echo $sort; ?>" />
                    <?php if ($kind || \uddeIMgetInboxKind()) : ?><input type="hidden" name="filter_kind" value="<?php echo $kind; ?>" /><?php endif; ?>
                    <span title="<?php echo $title; ?>"><?php echo _UDDEIM_FILTER; ?></span>
                    <select name="filter_user" aria-label="<?php echo $title; ?>">
                        <?php foreach ($users as $id => $name) : ?>
                            <option value="<?php echo $id; ?>"<?php echo $id === $user ? ' selected="selected"' : ''; ?>><?php echo $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label><input type="checkbox" name="filter_unread"<?php echo $unread ? ' checked="checked"' : ''; ?> /> <?php echo _UDDEIM_FILTER_UNREAD; ?></label>
                    <?php if ($showFlagged) : ?>
                        <label><input type="checkbox" name="filter_flagged"<?php echo $flagged ? ' checked="checked"' : ''; ?> /> <?php echo _UDDEIM_FILTER_FLAGGED; ?></label>
                    <?php endif; ?>
                    <input type="submit" class="button" value="<?php echo _UDDEIM_FILTER_SUBMIT; ?>" />
                </form>
            </td>
        </tr>
    </table>
</div>
