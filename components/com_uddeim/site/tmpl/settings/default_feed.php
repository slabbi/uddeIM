<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: RSS feed.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo _UDDEIM_RSS_FEED; ?></h4>
<p><?php echo _UDDEIM_RSS_INTRO1 . ' ' . _UDDEIM_RSS_INTRO1B; ?></p>
<p><a href="<?php echo $this->feedUrl; ?>" target="_blank"><?php echo $this->feedUrl; ?></a></p>
<p><?php echo _UDDEIM_RSS_INTRO2; ?></p>
