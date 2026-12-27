<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the help page, the list of topics beside the chosen one.
// Values and what they contain: src/View/Help/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Help\HtmlView $this */

$icons  = [
    'postbox' => 'mail', 'inbox' => 'inbox', 'outbox' => 'send', 'trashcan' => 'trash', 'archive' => 'archive',
    'lists' => 'people', 'settings' => 'settings', 'new' => 'pen',
];
$topics = [];

foreach ($this->sections as $section) {
    $topics[] = (object) [
        'name' => $section->name, 'title' => $section->title, 'url' => $this->link('help', '&topic=' . $section->name),
        'icon' => $icons[$section->name], 'state' => '', 'isOn' => false,
    ];
}

// A phone shows the list first, and a topic after it is chosen.
$sections = array_column($this->sections, null, 'name');
$isChosen = isset($sections[$this->topic]);
$topic    = $isChosen ? $sections[$this->topic] : $this->sections[0];

// The icons of this style, instead of the images in the explanations. A status that this style does not show is left out.
$signs = [
    'read' => 'uim-dot', 'unread' => 'uim-dot uim-new', 'online' => 'uim-dot uim-live',
    'flagged' => 'uim-i uim-i-staron', 'unflagged' => 'uim-i uim-i-star', 'attachment' => 'uim-i uim-i-clip',
    'delete' => 'uim-i uim-i-trash', 'forward' => 'uim-i uim-i-forward', 'archive' => 'uim-i uim-i-archive',
    'unarchive' => 'uim-i uim-i-restore', 'recall' => 'uim-i uim-i-restore', 'restore' => 'uim-i uim-i-restore',
];

if ($topic->name === 'outbox') {
    $signs = ['read' => 'uim-i uim-i-check', 'unread' => 'uim-dot'] + $signs;
} elseif ($topic->name === 'trashcan') {
    unset($signs['read'], $signs['unread']);
} elseif ($topic->name === 'archive') {
    unset($signs['read']);
}

$isSettings   = $topic->name === 'settings';
$explanations = array_filter($topic->explanations, fn (object $item): bool => $isSettings || isset($signs[$item->name]));
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes<?php echo $isChosen ? ' uim-reading' : ''; ?>">
    <div class="uim-list"><?php echo uddeIMrenderLayout('navigation.topics', ['title' => _UDDEIM_HELP, 'topics' => $topics, 'current' => $topic->name], $this->config); ?></div>
    <div class="uim-main">
        <a class="uim-back" href="<?php echo $this->link('help'); ?>"><span class="uim-i uim-i-back"></span><?php echo _UDDEIM_HELP; ?></a>
        <h3><?php echo $topic->title; ?></h3>
        <p class="uim-lead"><?php echo $topic->text; ?></p>
        <?php if ($explanations) : ?>
            <ul class="uim-box uim-form">
                <?php foreach ($explanations as $item) : ?>
                    <li class="uim-explain">
                        <?php if ($isSettings) : ?>
                            <div><a href="<?php echo $item->url; ?>"><?php echo $item->title; ?></a><br><?php echo $item->text; ?></div>
                        <?php else : ?>
                            <span class="uim-sign" aria-hidden="true"><span class="<?php echo $signs[$item->name]; ?>"></span></span>
                            <div><?php echo $item->text; ?></div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
