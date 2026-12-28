<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Dashboard\HtmlView $this */
?>
<div class="container-fluid px-0">
    <section class="card shadow-sm mb-4" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_TITLE')); ?>">
        <div class="card-body d-flex align-items-center gap-3">
            <img src="<?php echo $this->escape($this->logoUrl); ?>" alt="" width="48" height="48" class="flex-shrink-0">
            <div>
                <p class="h4 mb-1">uddeIM</p>
                <p class="mb-0 text-body-secondary"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_INTRO')); ?></p>
            </div>
        </div>
    </section>

    <?php if ($this->cleanupStopped) : ?>
        <div class="alert alert-warning">
            <?php echo $this->escape(Text::_('COM_UDDEIM_TASKS_WARNING')); ?>
            <a class="alert-link" href="index.php?option=com_uddeim&amp;view=maintenance"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_MAINTENANCE')); ?></a>
        </div>
    <?php endif; ?>

    <?php if ($this->folderProblem !== '') : ?>
        <div class="alert alert-warning">
            <?php echo $this->escape(Text::_($this->folderProblem)); ?>
            <a class="alert-link" href="index.php?option=com_uddeim&amp;view=maintenance"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_MAINTENANCE')); ?></a>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($this->groups as $index => $group) : ?>
            <?php if ($group['buttons'] === []) { continue; } ?>
            <?php $headingId = 'uddeim-dashboard-group-' . $index; ?>
            <div class="col-12 col-lg-6 col-xxl-4">
                <section class="card h-100" aria-labelledby="<?php echo $this->escape($headingId); ?>">
                    <div class="card-body">
                        <h2 class="h4 card-title" id="<?php echo $this->escape($headingId); ?>">
                            <?php echo $this->escape(Text::_($group['title'])); ?>
                        </h2>
                        <div class="list-group list-group-flush">
                            <?php foreach ($group['buttons'] as $button) : ?>
                                <a class="list-group-item list-group-item-action bg-transparent text-body d-flex align-items-center gap-3 px-2 py-3"
                                   href="<?php echo $this->escape($button['link']); ?>">
                                    <span class="<?php echo $this->escape($button['image']); ?> fs-4 fa-fw flex-shrink-0 text-primary" aria-hidden="true"></span>
                                    <span class="fw-semibold"><?php echo $this->escape(Text::_($button['name'])); ?></span>
                                    <?php if ($button['waiting'] !== '') : ?>
                                        <span class="badge bg-warning text-dark ms-auto"><?php echo $this->escape($button['waiting']); ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>
</div>
