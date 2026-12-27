<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Fields for a system message, part of the form in compose/form.php. The values are described there.

defined('_JEXEC') or die;

extract($displayData);
?>
<?php if ($error) : ?>
    <p><b><?php echo $error; ?></b></p>
<?php endif; ?>
<p><input type="checkbox"<?php echo $system['asSystem'] ? ' checked="checked"' : ''; ?> name="sysgm_sys" value="1" /><?php echo _UDDEIM_SEND_ASSYSM; ?></p>
<?php if ($groupList) : ?>
    <p><select name="sysgm_universe" size="1">
        <?php foreach ($groups as $value => $name) : ?>
            <option value="<?php echo $value; ?>"<?php echo (string) $value === $system['group'] ? ' selected="selected"' : ''; ?>><?php echo $name; ?></option>
        <?php endforeach; ?>
    </select></p>
<?php else : ?>
    <p>
        <?php foreach ($groups as $value => $name) : ?>
            <input type="radio" name="sysgm_universe"<?php echo $value === $system['group'] ? ' checked="checked"' : ''; ?> value="<?php echo $value; ?>" /><?php echo $name; ?><br />
        <?php endforeach; ?>
    </p>
<?php endif; ?>
<p><?php echo _UDDEIM_VALIDFOR_1; ?><input name="sysgm_validfor" type="text" size="4" value="<?php echo $system['hours']; ?>" /><?php echo _UDDEIM_VALIDFOR_2; ?></p>
<p><?php echo $codeHelp ? _UDDEIM_SYSGM_SHORTHELP : '&nbsp;'; ?></p>
