<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the bar below every page. The links to the settings and the help page are above the page.
// The values are described in layouts/navigation/footer.php.

defined('_JEXEC') or die;

if ($displayData['status']) : ?>
<span class="uddeim-limit-bb"><?php echo $displayData['status']; ?></span>
<?php endif; ?>
