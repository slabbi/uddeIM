<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Dashboard\HtmlView $this */
?>
<nav class="quick-icons px-3 pb-3" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_TITLE')); ?>">
    <ul class="nav flex-wrap">
        <?php echo HTMLHelper::_('icons.buttons', $this->buttons); ?>
    </ul>
</nav>
