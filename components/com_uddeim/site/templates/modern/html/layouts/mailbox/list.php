<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the list of messages or conversations, on its own page and beside a message.
// The values of the list are described in src/View/MessageListHtmlView.php, those of a message at prepareItem() of its
// page. They are ready for output, do not escape them again.
// Keep the name of the form and of the checkboxes, the delete action needs them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var array                                                      $displayData
 * @var \Uddeim\Component\Uddeim\Site\View\MessageListHtmlView     $view
 * @var int                                                        $current Id of the message, or the user, that is open
 */
extract($displayData);

$config   = $view->config;
$page     = strtolower($view->getName());
$isTrash  = $page === 'trashcan';
// Dates of an earlier year have the year. There the time is only in the title, so that the name has more room.
$shortDate = fn (string $date): string => preg_replace('~(\b(?:19|20)\d{2}\b),?\s+\d{1,2}[:.]\d{2}(?:\s*[ap]m)?$~i', '$1', $date) ?? $date;
$sortIcon = fn (string $icon): string => $icon === 'icon_up.gif' ? 'uim-i-up' : ($icon === 'icon_down.gif' ? 'uim-i-down' : 'uim-i-sort');
?>
<?php echo $view->searchBar ?? ''; ?>
<?php if ($view->items && !$isTrash) : ?>
    <input type="checkbox" class="uim-select-toggle visually-hidden" id="uim-select" autocomplete="off">
<?php endif; ?>
<div class="uim-choices">
    <?php echo $view->kindFilter ?? ''; ?>
    <?php echo $view->filterTop ?? ''; ?>
    <?php foreach ($view->sortLinks ?? [] as $column => $sort) : ?>
        <a class="uim-chip" href="<?php echo $sort['url']; ?>" title="<?php echo $sort['label']; ?>"><?php echo $column === 'date' ? _UDDEIM_DATE : ($page === 'outbox' ? _UDDEIM_TO : _UDDEIM_FROM); ?><span class="uim-i <?php echo $sortIcon($sort['icon']); ?>"></span></a>
    <?php endforeach; ?>
    <?php if ($view->items && !$isTrash) : ?>
        <label class="uim-chip uim-select" for="uim-select"><?php echo _UDDEIM_SELECT; ?></label>
    <?php endif; ?>
</div>
<?php if (!$view->items) : ?>
    <div class="uim-empty"><span class="uim-i uim-i-inbox"></span><?php echo $view->emptyMessage; ?></div>
<?php else : ?>
    <form method="post" name="messages" action="<?php echo $isTrash ? '' : $view->formAction; ?>">
        <?php if (!$isTrash) : ?>
            <?php echo HTMLHelper::_('form.token'); ?>
            <div class="uim-bulk">
                <label><input type="checkbox" name="arcmes[]" value="" autocomplete="off" onclick="wiglwogl(this);"> <?php echo _UDDEIM_CHECKALL; ?></label>
                <?php if (!empty($view->downloadUrl)) : ?>
                    <button type="submit" class="uim-iconbtn" formaction="<?php echo $view->downloadUrl; ?>" title="<?php echo Text::_('COM_UDDEIM_DOWNLOAD_CHECKED'); ?>" aria-label="<?php echo Text::_('COM_UDDEIM_DOWNLOAD_CHECKED'); ?>"><span class="uim-i uim-i-download"></span></button>
                <?php endif; ?>
                <?php if (!empty($view->exportUrl)) : ?>
                    <button type="submit" class="uim-iconbtn" formaction="<?php echo $view->exportUrl; ?>" title="<?php echo _UDDEIM_EXPORT_NOW; ?>" aria-label="<?php echo _UDDEIM_EXPORT_NOW; ?>"><span class="uim-i uim-i-mail"></span></button>
                <?php endif; ?>
                <button type="submit" class="uim-iconbtn uim-danger" formaction="<?php echo $view->deleteUrl; ?>" title="<?php echo _UDDEIM_TRASHCHECKED; ?>" aria-label="<?php echo _UDDEIM_TRASHCHECKED; ?>"><span class="uim-i uim-i-trash"></span></button>
            </div>
        <?php endif; ?>
        <ul class="uim-rows">
            <?php foreach ($view->items as $item) : ?>
                <?php
                $isOpen = $current && $item->id === $current;
                // The read status of a received message can change without a new page, so the style looks at its link.
                $class  = ($isOpen ? ' uim-open' : '') . ($item->unread && !$isOpen && $page !== 'outbox' ? ' uim-unread' : '');
                $isSent = $page === 'outbox' || !empty($item->sent);
                $status = $item->unread || in_array($page, ['inbox', 'outbox']) ? $item->readStatus : '';
                $text   = $item->text ?? $item->count . ' ' . ($item->count === 1 ? _UDDEIM_MESSAGE : _UDDEIM_MESSAGES);
                $tag    = $isTrash ? 'div' : 'a';
                ?>
                <li class="uim-row<?php echo $class; ?>">
                    <?php if (!$isTrash) : ?>
                        <input type="checkbox" class="uim-check" name="arcmes[]" value="<?php echo $item->id; ?>" autocomplete="off" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->name . ', ' . $item->date; ?>">
                    <?php endif; ?>
                    <<?php echo $tag; ?> class="uim-link"<?php echo $isTrash ? '' : ' href="' . $item->url . '"'; ?><?php echo $isOpen ? ' aria-current="true"' : ''; ?>>
                        <?php echo uddeIMrenderLayout('mailbox.avatar', ['item' => $item, 'config' => $config], $config); ?>
                        <span class="uim-words">
                            <span class="uim-top"><span class="uim-name"><?php if ($isSent) : ?><span class="uim-to"><?php echo _UDDEIM_TO; ?>:</span> <?php endif; ?><?php echo $item->name; ?></span> <span class="uim-date" title="<?php echo $item->date; ?>"><?php echo $shortDate($item->date); ?></span></span>
                            <span class="uim-text"><?php if (!empty($item->encrypted)) : ?><span class="uim-i uim-i-lock" title="<?php echo _UDDEIM_PASSWORDBOX; ?>"></span> <?php endif; ?><?php if (($item->wideText ?? $text) !== $text) : ?><?php echo $item->origin ?? ''; ?><span class="uim-short"><?php echo $text; ?></span><span class="uim-long"><?php echo $item->wideText; ?></span><?php else : ?><?php echo ($item->origin ?? '') . $text; ?><?php endif; ?></span>
                        </span>
                    </<?php echo $tag; ?>>
                    <span class="uim-side">
                        <?php if ($isTrash) : ?>
                            <a class="uim-iconbtn" href="<?php echo $item->actions['restore']['url']; ?>" title="<?php echo $item->actions['restore']['label']; ?>" aria-label="<?php echo $item->actions['restore']['label']; ?>"><span class="uim-i uim-i-restore"></span></a>
                        <?php else : ?>
                            <span class="uim-star"><?php echo $item->flagStatus ?? ''; ?></span>
                            <span class="uim-status"><?php echo $isOpen ? str_replace("data-read='0'", "data-read='1'", $status) : $status; ?></span>
                        <?php endif; ?>
                        <?php if (!empty($item->attachments)) : ?><span class="uim-i uim-i-clip" role="img" title="<?php echo _UDDEIM_ATTACHMENT; ?>" aria-label="<?php echo _UDDEIM_ATTACHMENT; ?>"></span><?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </form>
    <?php if ($view->pagination) : ?>
        <div id="uddeim-pagenav"><?php echo $view->pagination; ?><a class="uim-chip" href="<?php echo $view->showAllUrl; ?>"><?php echo _UDDEIM_SHOWALL; ?></a></div>
    <?php endif; ?>
    <?php echo $view->filterBottom ?? ''; ?>
<?php endif; ?>
<?php if (!empty($view->limitWarning)) : ?>
    <p class="uddeim-warning"><?php echo $view->limitWarning; ?></p>
<?php endif; ?>
<?php foreach ($view->notes ?? [] as $note) : ?>
    <p class="uim-note"><?php echo $note; ?></p>
<?php endforeach; ?>
