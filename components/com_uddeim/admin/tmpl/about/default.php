<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\About\HtmlView $this */
?>
<div class="row">
	<div class="col-lg-7">
		<div class="card mb-3">
			<div class="card-body">
				<h2 class="card-title">uddeIM</h2>
				<p class="lead"><?php echo Text::_('COM_UDDEIM_ABOUT_DESCRIPTION'); ?></p>
				<p>
					&copy; 2007-2014 Stephan Slabihoud, &copy; 2005-2006 by Benjamin Zweifel<br>
					<strong>version 5</strong> (Joomla 5): 2024 by joomod.de
				</p>
				<p><?php echo Text::_('COM_UDDEIM_ABOUT_BASED_ON'); ?></p>
				<p><?php echo Text::_('COM_UDDEIM_ABOUT_TRANSLATORS_CREDITS'); ?></p>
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
					<li>Silk icons: Mark James, <a href="http://www.famfamfam.com/lab/icons/silk/" target="_blank" rel="noopener noreferrer">famfamfam.com</a>, Creative Commons Attribution 2.5</li>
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
