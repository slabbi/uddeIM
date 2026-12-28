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
$facts = [
    'COM_UDDEIM_ABOUT_VERSION'        => $this->version,
    'COM_UDDEIM_ABOUT_CONFIG_VERSION' => $this->configversion,
    'COM_UDDEIM_ABOUT_JOOMLA_VERSION' => $this->joomlaversion,
    'COM_UDDEIM_ABOUT_PHP_VERSION'    => $this->phpversion,
    'COM_UDDEIM_ABOUT_ADMIN_LANGUAGE' => $this->administratorLanguage,
];
$copy = implode("\n", array_map(static fn (string $key, string $value): string => Text::_($key) . ': ' . $value, array_keys($facts), $facts));
$text = fn (string $key): string => $this->escape(Text::_('COM_UDDEIM_ABOUT_' . $key));
?>
<div class="uim-page">
    <header class="uim-card uim-head">
        <img src="<?php echo $this->escape($this->logoUrl); ?>" alt="" width="72" height="72">
        <div><h2>uddeIM</h2><p><?php echo $text('TAGLINE'); ?></p></div>
        <span class="uim-chip"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_ABOUT_VERSION_N', $this->version)); ?></span>
    </header>

    <div class="uim-half">
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('MAKERS'); ?></h2>
            <dl class="uim-facts">
                <div><dt><?php echo $text('CREDITS_ORIGINAL'); ?></dt><dd>Benjamin Zweifel, &copy; 2005-2006</dd></div>
                <div><dt><?php echo $text('CREDITS_DEVELOPMENT'); ?></dt><dd>Stephan Slabihoud, &copy; 2007-2026</dd></div>
                <div><dt><?php echo $text('CREDITS_JOOMLA'); ?></dt><dd>joomod.de, &copy; 2024-2026<br>Jaap Koelman, &copy; 2026</dd></div>
                <div><dt><?php echo $text('CREDITS_OTHERS'); ?></dt><dd><?php echo Text::sprintf('COM_UDDEIM_ABOUT_CREDITS_OTHERS_TEXT', '<a href="https://github.com/slabbi/uddeIM/graphs/contributors" target="_blank" rel="noopener noreferrer">GitHub</a>'); ?></dd></div>
            </dl>
        </section>
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('INFO_TITLE'); ?></h2>
            <p class="uim-muted"><?php echo $text('INFO_DESC'); ?></p>
            <dl class="uim-facts">
                <?php foreach ($facts as $key => $value) : ?>
                    <div><dt><?php echo $this->escape(Text::_($key)); ?></dt><dd><?php echo $this->escape($value); ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <button type="button" class="btn btn-secondary" id="uddeim-copy" data-text="<?php echo $this->escape($copy); ?>" data-done="<?php echo $text('COPIED'); ?>" hidden><span class="icon-copy" aria-hidden="true"></span> <?php echo $text('COPY'); ?></button>
        </section>
    </div>

    <section class="uim-card uim-panel-card">
        <h2><?php echo $text('CREDITS_TRANSLATIONS'); ?></h2>
        <dl class="uim-facts">
            <?php foreach ($translators as [$tag, $language, $names]) : ?>
                <div><dt lang="<?php echo $tag; ?>"><?php echo $language; ?></dt><dd><?php echo $names; ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <div class="uim-half">
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('SUPPORT_TITLE'); ?></h2>
            <p><?php echo $text('SUPPORT'); ?></p>
        </section>
        <section class="uim-card uim-panel-card">
            <h2><?php echo $text('LICENSE_TITLE'); ?></h2>
            <p><?php echo Text::sprintf('COM_UDDEIM_ABOUT_LICENSE', '<a href="https://www.gnu.org/licenses/gpl-3.0.html" target="_blank" rel="noopener noreferrer">GNU GPL</a>'); ?></p>
            <details>
                <summary><?php echo $text('THIRDPARTY_TITLE'); ?></summary>
                <p><?php echo Text::sprintf('COM_UDDEIM_ABOUT_THIRDPARTY', '<a href="https://github.com/slabbi/uddeIM/tree/main/LICENSES" target="_blank" rel="noopener noreferrer">LICENSES</a>'); ?></p>
                <ul>
                    <li>KOLOBOK smileys (modified): Copyright (C) 2004 Kolobok Smiles, <a href="http://www.kolobok.us" target="_blank" rel="noopener noreferrer">www.kolobok.us</a></li>
                    <li>Silk icons (modified): Mark James, <a href="https://github.com/markjames/famfamfam-silk-icons" target="_blank" rel="noopener noreferrer">famfamfam-silk-icons</a>, <a href="https://creativecommons.org/licenses/by/2.5/" target="_blank" rel="noopener noreferrer">Creative Commons Attribution 2.5</a></li>
                    <li>Tango icons (modified): Tango Desktop Project, Creative Commons Attribution Share-Alike</li>
                    <li>CAPTCHA image: based on CaptchaSecurityImages, &copy; 2006 Simon Jarvis, GNU GPL</li>
                    <li>reCAPTCHA PHP library: &copy; 2007 reCAPTCHA, &copy; 2019 Google Inc., BSD 3-Clause License</li>
                    <li>Share Tech Mono (CAPTCHA font): &copy; 2012 Carrois Type Design, <a href="https://openfontlicense.org/" target="_blank" rel="noopener noreferrer">SIL Open Font License 1.1</a></li>
                </ul>
            </details>
        </section>
    </div>
</div>
