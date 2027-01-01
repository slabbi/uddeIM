<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The page "My overview".
// Values and what they contain: components/com_uddeim/src/View/Overview/HtmlView.php.
// Names, texts and addresses of the parts are not escaped yet.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\Overview\Blocks;

/** @var \Uddeim\Component\Uddeim\Site\View\Overview\HtmlView $this */

$text   = static fn (string $key, ...$values): string => $values ? Text::sprintf('COM_UDDEIM_OVERVIEW_' . $key, ...$values) : Text::_('COM_UDDEIM_OVERVIEW_' . $key);
$plural = static fn (string $key, int $count, ...$values): string => Text::plural('COM_UDDEIM_OVERVIEW_' . $key, $count, ...$values);
// Joomla ends this text with a full stop.
$ago    = fn (int $time): string => '<small>' . $this->escapeText(rtrim(HTMLHelper::_('date.relative', Factory::getDate($time)->toSql(), null, null, Text::_('DATE_FORMAT_LC4')), '.')) . '</small>';
// A short date for a list with one line for each item: the time today, the day in the last half year, otherwise the month.
$day    = function (int $time): string {
    $date   = Factory::getDate($time)->toSql();
    $format = HTMLHelper::_('date', $date, 'Y-m-d') === HTMLHelper::_('date', 'now', 'Y-m-d') ? 'H:i' : ($time > time() - 182 * 86400 ? 'j M' : 'M Y');

    return '<small title="' . $this->escapeText(HTMLHelper::_('date', $date, Text::_('DATE_FORMAT_LC2'))) . '">' . $this->escapeText(HTMLHelper::_('date', $date, $format)) . '</small>';
};
$avatar = fn (object $person): string => '<span class="uddeim-home-avatar" aria-hidden="true">'
    . ($person->picture === '' ? $this->escapeText(mb_strtoupper(mb_substr($person->name, 0, 1))) : '<img src="' . $this->escapeText($person->picture) . '" alt="" loading="lazy">')
    . (empty($person->online) ? '' : '<span class="uddeim-home-online"></span>') . '</span>';
$online = static fn (object $person): string => $person->online ? ' <span class="visually-hidden">(' . $text('ONLINE') . ')</span>' : '';
$write  = function (object $person) use ($text): string {
    if ($person->compose === '') {
        return '';
    }

    $label = $text('WRITE', $this->escapeText($person->name));

    // With uddeIM Chat, this link opens the chat window. Otherwise the short form opens below it.
    return '<a class="uddeim-home-write" rel="nofollow" href="' . $this->escapeText($person->compose) . '"' . $person->quick
        . ($person->quick === '' ? '' : ' data-uddeim-quick-place=".uddeim-home-person"') . ' title="' . $label . '">'
        . '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/></svg>'
        . '<span class="visually-hidden">' . $label . '</span></a>';
};
// One icon for each block, also in the form to adjust the page.
$icon   = static fn (string $block): string => '<svg class="uddeim-home-icon uddeim-home-icon-' . $block . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . [
    'messages'    => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
    'notices'     => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15zM10 20.5h4"/>',
    'flagged'     => '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8z"/>',
    'forum'       => '<path d="M3.5 4.5h11a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H8l-3.5 3v-3h-1a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1zM18.5 9h2a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-1v3l-3.5-3h-4.5a1 1 0 0 1-1-1v-.5"/>',
    'connections' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 19.5a6.5 6.5 0 0 1 13 0M15.5 5.3a3.5 3.5 0 0 1 0 6.4M18 14a6.5 6.5 0 0 1 3.5 5.5"/>',
][$block] . '</svg>';
$title  = static fn (string $block): string => '<span>' . $icon($block) . $text(strtoupper($block)) . '</span>';
// The link to all items. Phones show fewer of them, see overview.css, so there the number in the link can be another one.
$more = function (object $part, string $key) use ($plural): string {
    $onPhone = min(2, count($part->items));
    $links   = [];

    foreach ($onPhone < count($part->items) ? [' uddeim-home-wide' => count($part->items), ' uddeim-home-small' => $onPhone] : ['' => $onPhone] as $class => $shown) {
        if ($part->total > $shown) {
            $links[] = '<p class="uddeim-home-links' . $class . '"><a href="' . $this->escapeText($part->url) . '">' . $plural($key, $part->total - $shown) . '</a></p>';
        }
    }

    return implode('', $links);
};
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uddeim-home">
    <div class="uddeim-home-top">
        <p class="uddeim-home-me">
            <?php echo $avatar($this->me); ?>
            <?php if ($this->me->url !== '') : ?>
                <a href="<?php echo $this->escapeText($this->me->url); ?>"><strong><?php echo $this->escapeText($this->me->name); ?></strong> <span><?php echo $text('PROFILE'); ?></span></a>
            <?php else : ?>
                <strong><?php echo $this->escapeText($this->me->name); ?></strong>
            <?php endif; ?>
        </p>

        <?php if ($this->choices) : ?>
            <details class="uddeim-home-adjust">
                <summary class="uddeim-home-second"><svg class="uddeim-home-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3.5 7h9M17.5 7h3M3.5 17h3M11.5 17h9"/><circle cx="15" cy="7" r="2.5"/><circle cx="9" cy="17" r="2.5"/></svg><?php echo $text('ADJUST'); ?></summary>
                <form action="<?php echo $this->saveUrl; ?>" method="post" autocomplete="off" data-preview="<?php echo $this->pageUrl; ?>">
                    <h3><?php echo $text('ADJUST_TITLE'); ?></h3>
                    <p class="uddeim-home-quiet uddeim-home-hint"><?php echo $text('ADJUST_PHONE'); ?></p>
                    <?php foreach ($this->choices as $name => $lines) : ?>
                        <?php $key = strtoupper($name); ?>
                        <div class="uddeim-home-option">
                            <label<?php echo $name === Blocks::ALWAYS ? '' : ' for="uddeim-home-' . $name . '"'; ?>><?php echo $title($name); ?> <small><?php echo $text($key . '_HINT'); ?></small></label>
                            <select name="lines[<?php echo $name; ?>]" aria-label="<?php echo $text('LINES_OF', $text($key)); ?>">
                                <?php foreach (Blocks::LINES as $number) : ?>
                                    <option value="<?php echo $number; ?>"<?php echo $number === ($lines ?: 5) ? ' selected' : ''; ?>><?php echo $text('N_LINES', $number); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($name === Blocks::ALWAYS) : ?>
                                <small><?php echo $text('ALWAYS'); ?></small>
                            <?php else : ?>
                                <input class="uddeim-home-switch" type="checkbox" role="switch" id="uddeim-home-<?php echo $name; ?>" name="shown[<?php echo $name; ?>]" value="1"<?php echo $lines ? ' checked' : ''; ?>>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <p class="uddeim-home-actions">
                        <button class="uddeim-home-button" type="submit"><?php echo $text('SAVE'); ?></button>
                        <button class="uddeim-home-second" type="reset"><?php echo $text('CANCEL'); ?></button>
                        <?php if ($this->hasChoice) : ?>
                            <button class="uddeim-home-second" type="submit" name="standard" value="1"><?php echo $text('STANDARD'); ?></button>
                        <?php endif; ?>
                    </p>
                    <?php echo HTMLHelper::_('form.token'); ?>
                </form>
            </details>
        <?php endif; ?>
    </div>

    <?php if ($this->warning !== '') : ?>
        <p class="uddeim-home-warning"><?php echo $this->warning; ?></p>
    <?php endif; ?>

    <div class="uddeim-home-columns">
        <div class="uddeim-home-column">
            <section class="uddeim-home-part uddeim-home-messages">
                <h3><?php echo $title('messages'); ?><?php if ($this->messages->unread) : ?> <span class="uddeim-home-new"><?php echo $text('N_NEW', $this->messages->unread); ?></span><?php endif; ?></h3>
                <?php if ($this->messages->items) : ?>
                    <ul>
                        <?php foreach ($this->messages->items as $item) : ?>
                            <li class="uddeim-home-person">
                                <a class="uddeim-home-row<?php echo $item->unread ? ' uddeim-home-unread' : ''; ?>" href="<?php echo $this->escapeText($item->url); ?>">
                                    <?php echo $avatar($item); ?>
                                    <span class="uddeim-home-text">
                                        <strong><?php echo $this->escapeName($item->name); ?></strong><?php echo $online($item); ?>
                                        <?php if ($item->unread) : ?><span class="visually-hidden">(<?php echo $text('N_NEW', $item->unread); ?>)</span><?php endif; ?>
                                        <span class="uddeim-home-line"><?php echo $item->mine ? $text('YOU') . ' ' : '', $this->escapeText($item->text); ?></span>
                                        <?php echo $ago($item->date); ?>
                                    </span>
                                </a>
                                <?php echo $write($item); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="uddeim-home-quiet"><?php echo $text('NO_MESSAGES'); ?></p>
                <?php endif; ?>
                <p class="uddeim-home-links">
                    <?php if ($this->config->showmenuicons == 3) : // without the menu, which has this link ?>
                        <a class="uddeim-home-button" href="<?php echo $this->escapeText($this->messages->compose); ?>"><?php echo $text('COMPOSE'); ?></a>
                    <?php endif; ?>
                    <a href="<?php echo $this->escapeText($this->messages->inbox); ?>"><?php echo $text('ALL_MESSAGES'); ?></a>
                </p>
            </section>
        </div>

        <?php if ($this->notices || $this->flagged || $this->forum) : ?>
            <div class="uddeim-home-column">
                <?php if ($this->notices) : ?>
                    <section class="uddeim-home-part uddeim-home-notices">
                        <h3><?php echo $title('notices'); ?> <span class="uddeim-home-new"><?php echo $text('N_NEW', $this->notices->total); ?></span></h3>
                        <ul>
                            <?php foreach ($this->notices->items as $item) : ?>
                                <li>
                                    <a class="uddeim-home-row" href="<?php echo $this->escapeText($item->url); ?>">
                                        <span class="uddeim-home-text">
                                            <strong><?php echo $this->escapeText($item->name); ?></strong>
                                            <span class="uddeim-home-line"><?php echo $this->escapeText($item->text); ?></span>
                                            <?php echo $ago($item->date); ?>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php echo $more($this->notices, 'N_MORE'); ?>
                    </section>
                <?php endif; ?>

                <?php if ($this->flagged) : // one line for each message, also when a user wrote more than one ?>
                    <section class="uddeim-home-part uddeim-home-flagged">
                        <h3><?php echo $title('flagged'); ?></h3>
                        <?php if ($this->flagged->url !== '') : // a phone shows this link instead of the messages ?>
                            <h3 class="uddeim-home-phone"><a href="<?php echo $this->escapeText($this->flagged->url); ?>"><?php echo $title('flagged'); ?> <span class="uddeim-home-total"><?php echo $this->flagged->total; ?></span></a></h3>
                        <?php endif; ?>
                        <ul>
                            <?php foreach ($this->flagged->items as $item) : ?>
                                <li>
                                    <a class="uddeim-home-row<?php echo $item->unread ? ' uddeim-home-unread' : ''; ?>" href="<?php echo $this->escapeText($item->url); ?>">
                                        <span class="uddeim-home-line"><strong><?php echo $this->escapeName($item->name); ?></strong><?php if ($item->unread) : ?> <span class="visually-hidden">(<?php echo $text('N_NEW', 1); ?>)</span><?php endif; ?> <?php echo $this->escapeText($item->text); ?></span>
                                        <?php echo $day($item->date); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($this->flagged->url !== '' && $this->flagged->total > count($this->flagged->items)) : ?>
                            <p class="uddeim-home-links"><a href="<?php echo $this->escapeText($this->flagged->url); ?>"><?php echo $text('ALL_FLAGGED', $this->flagged->total); ?></a></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ($this->forum) : ?>
                    <section class="uddeim-home-part uddeim-home-forum">
                        <h3><?php echo $title('forum'); ?></h3>
                        <?php if ($this->forum->items) : ?>
                            <ul>
                                <?php foreach ($this->forum->items as $item) : ?>
                                    <li>
                                        <a class="uddeim-home-row" href="<?php echo $this->escapeText($item->url); ?>">
                                            <span class="uddeim-home-text">
                                                <strong><?php echo $this->escapeText($item->title); ?></strong>
                                                <span class="uddeim-home-line"><?php echo $plural('N_REPLIES', $item->count, $this->escapeText($item->name)); ?></span>
                                                <?php echo $ago($item->date); ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php echo $more($this->forum, 'N_TOPICS'); ?>
                        <?php else : ?>
                            <p class="uddeim-home-quiet"><?php echo $text('NO_REPLIES'); ?></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($this->connections) : ?>
            <div class="uddeim-home-column<?php echo $this->connections->requests ? ' uddeim-home-waiting' : ''; ?>">
                <section class="uddeim-home-part uddeim-home-connections">
                    <h3><?php echo $title('connections'); ?><?php if ($this->connections->online) : ?> <span class="uddeim-home-total"><?php echo $text('N_ONLINE', $this->connections->online); ?></span><?php endif; ?></h3>
                    <?php foreach ($this->connections->requests as $item) : ?>
                        <form class="uddeim-home-request" action="<?php echo $this->answerUrl; ?>" method="post">
                            <a class="uddeim-home-row" href="<?php echo $this->escapeText($item->url); ?>">
                                <?php echo $avatar($item); ?>
                                <span class="uddeim-home-text"><strong><?php echo $this->escapeText($item->name); ?></strong> <span class="uddeim-home-line"><?php echo $text('REQUEST'); ?></span></span>
                            </a>
                            <button class="uddeim-home-button" type="submit" name="answer" value="accept" aria-label="<?php echo $text('ACCEPT_WHO', $this->escapeText($item->name)); ?>"><?php echo $text('ACCEPT'); ?></button>
                            <button class="uddeim-home-second" type="submit" name="answer" value="decline" aria-label="<?php echo $text('DECLINE_WHO', $this->escapeText($item->name)); ?>"><?php echo $text('DECLINE'); ?></button>
                            <input type="hidden" name="user" value="<?php echo $item->id; ?>">
                            <?php echo HTMLHelper::_('form.token'); ?>
                        </form>
                    <?php endforeach; ?>
                    <?php if ($this->connections->requested > count($this->connections->requests)) : ?>
                        <p class="uddeim-home-links"><a href="<?php echo $this->escapeText($this->connections->url); ?>"><?php echo $plural('N_MORE', $this->connections->requested - count($this->connections->requests)); ?></a></p>
                    <?php endif; ?>
                    <?php if ($this->connections->items) : ?>
                        <ul>
                            <?php foreach ($this->connections->items as $item) : ?>
                                <li class="uddeim-home-person">
                                    <a class="uddeim-home-row" href="<?php echo $this->escapeText($item->url); ?>">
                                        <?php echo $avatar($item); ?>
                                        <span class="uddeim-home-text"><strong><?php echo $this->escapeText($item->name); ?></strong><?php echo $online($item); ?></span>
                                    </a>
                                    <?php echo $write($item); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <p class="uddeim-home-links"><a href="<?php echo $this->escapeText($this->connections->url); ?>"><?php echo $this->connections->total ? $text('ALL_CONNECTIONS', $this->connections->total) : $text('MANAGE'); ?></a></p>
                </section>
            </div>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
