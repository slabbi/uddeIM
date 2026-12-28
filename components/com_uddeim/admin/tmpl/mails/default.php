<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Look and texts of the e-mails. The example in the middle is the real e-mail, made by MailsController::preview().

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Mails\HtmlView $this */
$types  = ['message' => 'comment', 'notice' => 'envelope', 'reminder' => 'clock', 'guest' => 'reply', 'report' => 'flag'];
$site   = $this->siteStyle;
$follow = Text::sprintf($site['colour'] !== '' ? ($site['logo'] !== '' ? 'COM_UDDEIM_MAILS_STYLE_SITE_BOTH' : 'COM_UDDEIM_MAILS_STYLE_SITE_COLOUR') : 'COM_UDDEIM_MAILS_STYLE_SITE_UNKNOWN', ucfirst($site['name']));
$styles = [
    MailLayout::SITE  => ['site', Text::_('COM_UDDEIM_MAILS_STYLE_SITE'), $follow],
    MailLayout::OWN   => ['own', Text::_('COM_UDDEIM_MAILS_STYLE_OWN'), Text::_('COM_UDDEIM_MAILS_STYLE_OWN_DESC')],
    MailLayout::PLAIN => ['plain', Text::_('COM_UDDEIM_MAILS_STYLE_PLAIN'), Text::_('COM_UDDEIM_MAILS_STYLE_PLAIN_DESC')],
];
$colours = [
    'mailcolour' => ['#112855' => 'BLUE', '#2b6a3f' => 'GREEN', '#a3263c' => 'RED', '#7a3e9d' => 'PURPLE', '#b4540a' => 'ORANGE', '#23272e' => 'BLACK'],
    'mailback'   => ['#eef1f5' => 'GREY', '#ffffff' => 'WHITE', '#f8f4ec' => 'SAND', '#edf5ef' => 'LIGHTGREEN', '#f4eefa' => 'LILAC'],
];
$logo = \in_array($this->values['maillogo'], ['', 'site'], true) ? $this->values['maillogo'] : 'own';

$swatches = function (string $name) use ($colours): void {
    $value = strtolower($this->values[$name]);
    $known = isset($colours[$name][$value]);
    ?>
    <div class="uim-swatches">
        <?php foreach ($colours[$name] as $colour => $label) : ?>
            <label title="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COLOUR_' . $label)); ?>">
                <input type="radio" class="visually-hidden" name="config_<?php echo $name; ?>" value="<?php echo $colour; ?>"<?php echo $value === $colour ? ' checked' : ''; ?>>
                <span style="background: <?php echo $colour; ?>"></span><span class="visually-hidden"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COLOUR_' . $label)); ?></span>
            </label>
        <?php endforeach; ?>
        <label class="uim-other" title="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COLOUR_OTHER')); ?>">
            <input type="radio" class="visually-hidden" name="config_<?php echo $name; ?>" value="<?php echo $this->escape($value); ?>" tabindex="-1" aria-hidden="true"<?php echo $known ? '' : ' checked'; ?>>
            <span<?php echo $known ? '' : ' style="background: ' . $this->escape($value) . '"'; ?>></span>
            <input type="color" value="<?php echo $this->escape($value); ?>" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COLOUR_OTHER')); ?>">
        </label>
    </div>
    <?php
};
?>
<form action="<?php echo $this->escape(Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=mails'), false)); ?>" method="post" name="adminForm" id="adminForm">
<div class="uim-mails" id="uddeim-mails">
    <div class="uim-grid">
        <nav class="uim-types" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_MAILS')); ?>">
            <?php foreach ($types as $type => $icon) : ?>
                <button type="button" data-type="<?php echo $type; ?>">
                    <span class="icon-<?php echo $icon; ?> icon-fw" aria-hidden="true"></span>
                    <span><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_TYPE_' . strtoupper($type))); ?></span>
                    <span class="uim-dot" hidden title="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_CHANGED')); ?>"></span>
                </button>
            <?php endforeach; ?>
        </nav>

        <section class="uim-stage" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_EXAMPLE')); ?>">
            <div class="uim-bar">
                <p id="uim-hint"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_HINT')); ?></p>
                <div class="uim-switch" role="group" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_WIDTH')); ?>">
                    <button type="button" data-width="computer" aria-pressed="true"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COMPUTER')); ?></button>
                    <button type="button" data-width="phone" aria-pressed="false"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_PHONE')); ?></button>
                </div>
            </div>
            <div class="uim-window">
                <div class="uim-head"><strong id="uim-subject" data-uddeim-field="subject"></strong></div>
                <iframe id="uim-example" title="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_EXAMPLE')); ?>" sandbox="allow-same-origin"></iframe>
                <pre id="uim-plain" data-uddeim-field="text" hidden></pre>
            </div>
            <p id="uim-status" class="alert alert-warning mt-3" role="status" hidden></p>
        </section>

        <div class="uim-panel">
            <div class="uim-switch uim-tabs" role="tablist">
                <button type="button" role="tab" id="uim-tab-look" aria-controls="uim-look" aria-selected="true"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_LOOK')); ?></button>
                <button type="button" role="tab" id="uim-tab-texts" aria-controls="uim-texts" aria-selected="false" tabindex="-1"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_TEXTS')); ?></button>
            </div>

            <div id="uim-look" role="tabpanel" aria-labelledby="uim-tab-look">
                <fieldset>
                    <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_STYLE')); ?></legend>
                    <div class="uim-styles">
                        <?php foreach ($styles as $value => [$class, $title, $description]) : ?>
                            <label>
                                <input type="radio" class="visually-hidden" name="config_mailhtml" value="<?php echo $value; ?>"<?php echo (string) $value === $this->values['mailhtml'] ? ' checked' : ''; ?>>
                                <span class="uim-choice">
                                    <span class="uim-thumb uim-thumb-<?php echo $class; ?>"<?php echo $class === 'site' && $site['colour'] !== '' ? ' style="--uim-colour: ' . $this->escape($site['colour']) . '"' : ''; ?> aria-hidden="true"><i></i><i></i><i></i></span>
                                    <span><strong><?php echo $this->escape($title); ?></strong><small><?php echo $this->escape($description); ?></small></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div id="uim-own">
                    <fieldset>
                        <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_COLOUR')); ?></legend>
                        <?php $swatches('mailcolour'); ?>
                    </fieldset>
                    <fieldset>
                        <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_BACK')); ?></legend>
                        <?php $swatches('mailback'); ?>
                    </fieldset>
                    <fieldset>
                        <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_CORNERS')); ?></legend>
                        <div class="uim-tiles">
                            <?php foreach ([2 => ['ROUND', 14], 1 => ['SLIGHT', 6], 0 => ['SQUARE', 0]] as $value => [$label, $radius]) : ?>
                                <label>
                                    <input type="radio" class="visually-hidden" name="config_mailcorners" value="<?php echo $value; ?>"<?php echo (string) $value === $this->values['mailcorners'] ? ' checked' : ''; ?>>
                                    <span class="uim-choice"><i class="uim-corner" style="border-start-start-radius: <?php echo $radius; ?>px" aria-hidden="true"></i><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_CORNERS_' . $label)); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_FONT')); ?></legend>
                        <div class="uim-tiles">
                            <?php foreach (['arial' => 'Arial', 'georgia' => 'Georgia', 'verdana' => 'Verdana'] as $value => $label) : ?>
                                <label>
                                    <input type="radio" class="visually-hidden" name="config_mailfont" value="<?php echo $value; ?>"<?php echo $value === $this->values['mailfont'] ? ' checked' : ''; ?>>
                                    <span class="uim-choice"><b style="font-family: <?php echo $label; ?>" aria-hidden="true">Aa</b><?php echo $label; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>

                <fieldset id="uim-logo">
                    <legend><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_LOGO')); ?></legend>
                    <div class="uim-tiles">
                        <?php foreach (['site' => 'SITE', 'own' => 'OWN', '' => 'NONE'] as $value => $label) : ?>
                            <label>
                                <input type="radio" class="visually-hidden" name="uim_logo" value="<?php echo $value; ?>"<?php echo $value === $logo ? ' checked' : ''; ?>>
                                <span class="uim-choice"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_LOGO_' . $label)); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($site['logo'] === '') : ?>
                        <p class="uim-note" data-logo="site"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_LOGO_SITE_UNKNOWN')); ?></p>
                    <?php endif; ?>
                    <div data-logo="own"><?php echo $this->logoForm->renderField('maillogo_image'); ?></div>
                </fieldset>
            </div>

            <div id="uim-texts" role="tabpanel" aria-labelledby="uim-tab-texts" hidden>
                <div class="uim-field<?php echo \count($this->languages) < 2 ? ' d-none' : ''; ?>">
                    <label for="uim-language"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_LANGUAGE')); ?></label>
                    <select id="uim-language" name="lang" class="form-select">
                        <?php foreach ($this->languages as $tag => $name) : ?>
                            <option value="<?php echo $this->escape($tag); ?>"<?php echo $tag === $this->language ? ' selected' : ''; ?>><?php echo $this->escape($name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="uim-fields"></div>
                <div class="uim-insert">
                    <p id="uim-insert-label"><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_INSERT')); ?></p>
                    <div id="uim-tags" role="group" aria-labelledby="uim-insert-label"></div>
                </div>
                <button type="button" class="btn btn-link px-0" id="uim-reset" hidden><?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_RESET')); ?></button>
            </div>
        </div>
    </div>
</div>
    <input type="hidden" name="config_maillogo" value="<?php echo $this->escape($this->values['maillogo']); ?>">
    <input type="hidden" name="config_mailtexts" value="<?php echo $this->escape($this->values['mailtexts']); ?>">
    <input type="hidden" name="type" value="<?php echo $this->escape($this->type); ?>">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="settings_stamp" value="<?php echo $this->escape($this->stamp); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
