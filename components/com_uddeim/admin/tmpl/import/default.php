<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\ImportModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Import\HtmlView $this */

// An import adds messages: POST with a token and a confirmation, never a plain link.
$import = function (int $source, int $batch, string $label, string $class, string $hidden = ''): string {
    return '<form action="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim')) . '" method="post"'
        . ' onsubmit="return confirm(' . $this->escape(json_encode(Text::_('COM_UDDEIM_IMPORT_CONFIRM'))) . ');">'
        . '<input type="hidden" name="task" value="import.import">'
        . '<input type="hidden" name="source" value="' . $source . '">'
        . '<input type="hidden" name="batch" value="' . $batch . '">'
        . HTMLHelper::_('form.token')
        . '<button type="submit" class="btn ' . $class . '">' . ($hidden === '' ? '' : '<span class="visually-hidden">' . $this->escape($hidden) . ' </span>') . $this->escape($label) . '</button></form>';
};
?>
<div class="uim-page">
    <section class="uim-group">
        <div class="uim-heading">
            <span class="fas fa-upload" aria-hidden="true"></span>
            <div><h2><?php echo $this->escape(Text::_('COM_UDDEIM_IMPORT_TITLE')); ?></h2><p><?php echo $this->escape(Text::_('COM_UDDEIM_IMPORT_ONCE')); ?></p></div>
        </div>
        <?php if (!$this->sources) : ?>
            <p><?php echo $this->escape(Text::_('COM_UDDEIM_IMPORT_NONE')); ?></p>
        <?php elseif ((int) $this->config->pmsimportdone === 1) : ?>
            <div class="uim-notice" role="status"><span class="icon-warning" aria-hidden="true"></span><span><?php echo $this->escape(Text::_('COM_UDDEIM_IMPORT_ALREADY')); ?></span></div>
        <?php endif; ?>
        <?php foreach ($this->sources as $source => $number) : ?>
            <div class="uim-row uim-auto">
                <div class="uim-text">
                    <h3><?php echo $this->escape($this->names[$source]); ?></h3>
                    <div class="uim-help"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_MAINTENANCE_N_MESSAGES', $this->number($number))); ?></div>
                    <?php if ($number > ImportModel::BATCH) : ?>
                        <details class="uim-help">
                            <summary><?php echo $this->escape(Text::_('COM_UDDEIM_IMPORT_PARTS')); ?></summary>
                            <p><?php echo $this->escape(Text::sprintf('COM_UDDEIM_IMPORT_PARTS_EXP', $this->number(ImportModel::BATCH))); ?></p>
                            <div class="uim-actions">
                                <?php for ($batch = 1; ($batch - 1) * ImportModel::BATCH < $number; $batch++) : ?>
                                    <?php echo $import($source, $batch, (string) $batch, 'btn-secondary', Text::_('COM_UDDEIM_IMPORT_PART')); ?>
                                <?php endfor; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
                <div class="uim-buttons"><?php echo $import($source, 0, Text::_('COM_UDDEIM_DASHBOARD_IMPORT'), 'btn-primary'); ?></div>
            </div>
        <?php endforeach; ?>
    </section>
</div>
