<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user, the list of settings beside the chosen one. Every setting has its own file.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */

$state = fn (bool $isOn): string => Text::_($isOn ? 'JON' : 'JOFF');
$rows  = array_filter([
    'notification' => $this->notification
        ? [_UDDEIM_EMN, _UDDEIM_EMN_EXP, 'mail', $state((bool) $this->notification->mode), (bool) $this->notification->mode] : null,
    'responder'    => $this->responder
        ? [_UDDEIM_AUTORESPONDER, _UDDEIM_AUTORESPONDER_EXP, 'reply', $state($this->responder->active), $this->responder->active] : null,
    'forward'      => $this->forward
        ? [_UDDEIM_AUTOFORWARD, _UDDEIM_AUTOFORWARD_EXP, 'forward', $state($this->forward->active), $this->forward->active] : null,
    'blocked'      => $this->blocked
        ? [_UDDEIM_BLOCKSYSTEM, $this->blocked->users ? _UDDEIM_BLOCKS_EXP : _UDDEIM_NOBODYBLOCKED, 'block', (string) count($this->blocked->users), false] : null,
    'forumnotices' => $this->forumNotices
        ? [Text::_('COM_UDDEIM_FORUM_NOTICES'), Text::_('COM_UDDEIM_FORUM_NOTICES_EXP'), 'people', $state($this->forumNotices->active), $this->forumNotices->active] : null,
    'options'      => $this->options ? [_UDDEIM_OPTIONS, _UDDEIM_OPTIONS_EXP, 'settings', '', false] : null,
    'download'     => $this->download
        ? [Text::_('COM_UDDEIM_DOWNLOAD'), Text::_('COM_UDDEIM_DOWNLOAD_EXP'), 'download', '', false] : null,
    'feed'         => $this->feedUrl ? [_UDDEIM_RSS_FEED, _UDDEIM_RSS_INTRO1, 'rss', '', false] : null,
]);
$topics = [];

foreach ($rows as $name => [$title, , $icon, $text, $isOn]) {
    $topics[] = (object) [
        'name' => $name, 'title' => $title, 'url' => $this->link('settings', '&part=' . $name),
        'icon' => $icon, 'state' => $text, 'isOn' => $isOn,
    ];
}

// A phone shows the list first, and a setting after it is chosen.
$isChosen = isset($rows[$this->part]);
$part     = $isChosen ? $this->part : (string) array_key_first($rows);
?>
<?php echo $this->menu; ?>
<?php if (!$rows) : ?>
    <div id="uddeim-m" class="uim-single"><p><?php echo _UDDEIM_NOSETTINGS; ?></p></div>
<?php else : ?>
    <div id="uddeim-m" class="uim-panes<?php echo $isChosen ? ' uim-reading' : ''; ?>">
        <div class="uim-list"><?php echo uddeIMrenderLayout('navigation.topics', ['title' => _UDDEIM_SETTINGS, 'topics' => $topics, 'current' => $part], $this->config); ?></div>
        <div class="uim-main">
            <a class="uim-back" href="<?php echo $this->link('settings'); ?>"><span class="uim-i uim-i-back"></span><?php echo _UDDEIM_SETTINGS; ?></a>
            <h3><?php echo $rows[$part][0]; ?></h3>
            <p class="uim-lead"><?php echo $rows[$part][1]; ?></p>
            <div class="uim-form"><?php echo $this->loadTemplate($part); ?></div>
        </div>
    </div>
<?php endif; ?>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
