<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\About\HtmlView $this */

// Names as given in the credits of the language files (admin/language).
$translators = [
	['en', 'English', 'Stephan Slabihoud'],
	['nl', 'Nederlands', 'Michaël Jonkers, fastcat, Ghostdivision, Jerry Janson, Jaap Koelman (2026)'],
	['de', 'Deutsch', 'Stephan Slabihoud'],
	['fr', 'Français', 'Florent Nouvellon, Jyhelle, Baboon, Sarki (Joomlatutos.com), xillibit (Kunena), lavsteph (Aide-Joomla.com)'],
];
?>
<div class="row">
	<div class="col-lg-7">
		<div class="card mb-3">
			<div class="card-body d-flex align-items-start gap-3">
				<img src="<?php echo $this->escape($this->logoUrl); ?>" alt="" width="64" height="64" class="flex-shrink-0">
				<div>
					<h2 class="card-title">uddeIM</h2>
					<p class="lead mb-0"><?php echo Text::_('COM_UDDEIM_ABOUT_DESCRIPTION'); ?></p>
				</div>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h3 class="card-title"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_TITLE'); ?></h3>
				<dl class="row mb-0">
					<dt class="col-sm-4"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_ORIGINAL'); ?></dt>
					<dd class="col-sm-8">Benjamin Zweifel, &copy; 2005-2006</dd>
					<dt class="col-sm-4"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_DEVELOPMENT'); ?></dt>
					<dd class="col-sm-8">Stephan Slabihoud, &copy; 2007-2026</dd>
					<dt class="col-sm-4"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_JOOMLA'); ?></dt>
					<dd class="col-sm-8">joomod.de, &copy; 2024-2026<br>Jaap Koelman, &copy; 2026</dd>
					<dt class="col-sm-4"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_OTHERS'); ?></dt>
					<dd class="col-sm-8"><?php echo Text::sprintf('COM_UDDEIM_ABOUT_CREDITS_OTHERS_TEXT', '<a href="https://github.com/slabbi/uddeIM/graphs/contributors" target="_blank" rel="noopener noreferrer">GitHub</a>'); ?></dd>
				</dl>
				<h4 class="h5 mt-3"><?php echo Text::_('COM_UDDEIM_ABOUT_CREDITS_TRANSLATIONS'); ?></h4>
				<dl class="row mb-0">
				<?php foreach ($translators as [$tag, $language, $names]) : ?>
					<dt class="col-sm-4" lang="<?php echo $tag; ?>"><?php echo $language; ?></dt>
					<dd class="col-sm-8"><?php echo $names; ?></dd>
				<?php endforeach; ?>
				</dl>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h3 class="card-title"><?php echo Text::_('COM_UDDEIM_ABOUT_SUPPORT_TITLE'); ?></h3>
				<p class="mb-0"><?php echo Text::_('COM_UDDEIM_ABOUT_SUPPORT'); ?></p>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h3 class="card-title"><?php echo Text::_('COM_UDDEIM_ABOUT_LICENSE_TITLE'); ?></h3>
				<p class="mb-0"><?php echo Text::sprintf('COM_UDDEIM_ABOUT_LICENSE', '<a href="https://www.gnu.org/licenses/gpl-3.0.html" target="_blank" rel="noopener noreferrer">GNU GPL</a>'); ?></p>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
				<h3 class="card-title"><?php echo Text::_('COM_UDDEIM_ABOUT_THIRDPARTY_TITLE'); ?></h3>
				<p><?php echo Text::sprintf('COM_UDDEIM_ABOUT_THIRDPARTY', '<a href="https://github.com/slabbi/uddeIM/tree/main/LICENSES" target="_blank" rel="noopener noreferrer">LICENSES</a>'); ?></p>
				<ul class="mb-0">
					<li>KOLOBOK smileys (modified): Copyright (C) 2004 Kolobok Smiles, <a href="http://www.kolobok.us" target="_blank" rel="noopener noreferrer">www.kolobok.us</a></li>
					<li>Silk icons (modified): Mark James, <a href="https://github.com/markjames/famfamfam-silk-icons" target="_blank" rel="noopener noreferrer">famfamfam-silk-icons</a>, <a href="https://creativecommons.org/licenses/by/2.5/" target="_blank" rel="noopener noreferrer">Creative Commons Attribution 2.5</a></li>
					<li>Tango icons (modified): Tango Desktop Project, Creative Commons Attribution Share-Alike</li>
					<li>CAPTCHA image: based on CaptchaSecurityImages, &copy; 2006 Simon Jarvis, GNU GPL</li>
					<li>reCAPTCHA PHP library: &copy; 2007 reCAPTCHA, &copy; 2019 Google Inc., BSD 3-Clause License</li>
					<li>Share Tech Mono (CAPTCHA font): &copy; 2012 Carrois Type Design, <a href="https://openfontlicense.org/" target="_blank" rel="noopener noreferrer">SIL Open Font License 1.1</a></li>
				</ul>
			</div>
		</div>
	</div>
	<div class="col-lg-5">
		<div class="card mb-3">
			<div class="card-body">
				<h3 class="card-title"><?php echo Text::_('COM_UDDEIM_ABOUT_INFO_TITLE'); ?></h3>
				<dl class="row mb-0">
					<dt class="col-sm-5"><?php echo Text::_('COM_UDDEIM_ABOUT_VERSION'); ?></dt>
					<dd class="col-sm-7"><?php echo $this->escape($this->version); ?></dd>
					<dt class="col-sm-5"><?php echo Text::_('COM_UDDEIM_ABOUT_CONFIG_VERSION'); ?></dt>
					<dd class="col-sm-7"><?php echo $this->escape($this->configversion); ?></dd>
					<dt class="col-sm-5"><?php echo Text::_('COM_UDDEIM_ABOUT_ADMIN_LANGUAGE'); ?></dt>
					<dd class="col-sm-7"><?php echo $this->escape($this->administratorLanguage); ?></dd>
					<dt class="col-sm-5"><?php echo Text::_('COM_UDDEIM_ABOUT_JOOMLA_VERSION'); ?></dt>
					<dd class="col-sm-7"><?php echo $this->escape($this->joomlaversion); ?></dd>
					<dt class="col-sm-5"><?php echo Text::_('COM_UDDEIM_ABOUT_PHP_VERSION'); ?></dt>
					<dd class="col-sm-7 mb-0"><?php echo $this->escape($this->phpversion); ?></dd>
				</dl>
			</div>
		</div>
	</div>
</div>
