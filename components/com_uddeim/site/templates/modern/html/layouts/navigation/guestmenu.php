<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the title above the pages for guests. The link to write a message is on the page after sending.
// The values are described in layouts/navigation/guestmenu.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var array $displayData */

uddeIMaddScript(uddeIMgetPath('live_site') . '/components/com_uddeim/templates/modern/js/uddeimmodern.js');
?>
<div class="uim-head uim-guest">
    <h2 class="uim-title"><?php echo $displayData['title'] ?: _UDDEIM_MESSAGES; ?></h2>
</div>
