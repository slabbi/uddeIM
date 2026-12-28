<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The layout of the e-mails.
//
// Mail programs know less than a browser. Keep in mind when you change this file:
// - Outlook for Windows needs tables, and padding only works in a <td>. It ignores border-radius.
// - Gmail needs the style in the elements. The <style> below is only for dark mode, in programs that support it.
// - Images need a complete address and are often blocked at first, so the e-mail must be clear without them.

defined('_JEXEC') or die;

/**
 * All texts are safe HTML.
 *
 * @var array       $displayData
 * @var string      $site        Name of the site
 * @var array|null  $logo        url, width and height
 * @var array       $colours     accent, onAccent, back, site, footer, darkAccent and darkOnAccent
 * @var string      $font        Names of the fonts
 * @var int[]       $corners     Radius of the card, the message and the button
 * @var string      $heading
 * @var array|null  $sender      name, initials, colour and line
 * @var string[]    $paragraphs
 * @var string      $quote       Text of the message
 * @var array       $rows        Lines with a label and a value
 * @var string[]    $after       Paragraphs below the message
 * @var array|null  $button      url and text
 * @var string      $footer
 * @var array|null  $settings    url and text
 * @var bool        $edit        Mark the texts that can be changed, for the example in the administrator
 */
extract($displayData);

$table = 'role="presentation" cellpadding="0" cellspacing="0" border="0"';
$font  = 'font-family: ' . $font . '; mso-line-height-rule: exactly;';
$space = static fn(int $height): string => '<div style="height: ' . $height . 'px; font-size: 1px; line-height: ' . $height . 'px">&nbsp;</div>';
$body  = $font . ' font-size: 17px; line-height: 27px; color: #1c2127';
$first = $heading === '' && !$sender;
$field = static fn(string $name): string => $edit ? ' data-uddeim-field="' . $name . '"' : '';
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title><?php echo $site; ?></title>
<?php if (!$edit) : ?>
<style>
@media (prefers-color-scheme: dark) {
.uim-back { background: #14171b !important; }
.uim-card { background: #1f242a !important; border-color: #363d45 !important; }
.uim-quote { background: #2a3037 !important; }
.uim-ink { color: #eceef1 !important; }
.uim-muted { color: #aab3bd !important; }
.uim-line { border-color: #363d45 !important; }
.uim-site { color: <?php echo $colours['darkAccent']; ?> !important; }
.uim-button { background: <?php echo $colours['darkAccent']; ?> !important; }
.uim-button a { color: <?php echo $colours['darkOnAccent']; ?> !important; }
}
</style>
<?php endif; ?>
</head>
<body class="uim-back" style="margin: 0; padding: 0; background: <?php echo $colours['back']; ?>">
<table <?php echo $table; ?> width="100%" bgcolor="<?php echo $colours['back']; ?>" class="uim-back" style="background: <?php echo $colours['back']; ?>"><tr><td align="center" style="padding: 28px 12px 40px">
<!--[if mso]><table <?php echo $table; ?> width="600"><tr><td><![endif]-->
<table <?php echo $table; ?> width="100%" style="max-width: 600px; margin: 0 auto; text-align: left">
<tr><td style="padding: 0 4px 16px">
    <table <?php echo $table; ?>><tr>
        <?php if ($logo) : ?>
        <td valign="middle" style="padding-right: 12px"><img src="<?php echo $logo['url']; ?>" width="<?php echo $logo['width']; ?>" height="<?php echo $logo['height']; ?>" alt="" style="display: block; border: 0"></td>
        <?php endif; ?>
        <td valign="middle" class="uim-site" style="<?php echo $font; ?> font-size: 18px; line-height: 26px; font-weight: bold; color: <?php echo $colours['site']; ?>"><?php echo $site; ?></td>
    </tr></table>
</td></tr>
<tr><td bgcolor="#ffffff" class="uim-card" style="padding: 28px; border: 1px solid #dfe3e8; border-radius: <?php echo $corners[0]; ?>px; background: #ffffff">
<?php if ($sender) : ?>
    <table <?php echo $table; ?>><tr>
        <td width="48" height="48" align="center" valign="middle" bgcolor="<?php echo $sender['colour']; ?>" style="width: 48px; height: 48px; border-radius: 24px; background: <?php echo $sender['colour']; ?>; <?php echo $font; ?> font-size: 17px; line-height: 20px; font-weight: bold; color: #ffffff"><?php echo $sender['initials']; ?></td>
        <td style="padding-left: 14px">
            <h1 class="uim-ink" style="margin: 0; <?php echo $font; ?> font-size: 20px; line-height: 26px; color: #1c2127; word-break: break-word"><?php echo $sender['name']; ?></h1>
            <p class="uim-muted" style="margin: 0; <?php echo $font; ?> font-size: 15px; line-height: 21px; color: #56606b"><?php echo $sender['line']; ?></p>
        </td>
    </tr></table>
<?php elseif ($heading !== '') : ?>
    <h1<?php echo $field('heading'); ?> class="uim-ink" style="margin: 0; <?php echo $font; ?> font-size: 24px; line-height: 31px; color: #1c2127"><?php echo $heading; ?></h1>
<?php endif; ?>
<?php foreach ($paragraphs as $i => $paragraph) : ?>
    <p<?php echo $field('intro'); ?> class="uim-ink" style="margin: <?php echo $i || !$first ? 16 : 0; ?>px 0 0; <?php echo $body; ?>"><?php echo $paragraph; ?></p>
<?php endforeach; ?>
<?php if ($rows) : ?>
    <?php echo $space(18); ?>
    <table <?php echo $table; ?> width="100%" class="uim-line" style="border-bottom: 1px solid #dfe3e8">
    <?php foreach ($rows as [$label, $value]) : ?>
        <tr>
            <td width="116" valign="top" class="uim-muted uim-line" style="padding: 12px 12px 12px 0; border-top: 1px solid #dfe3e8; <?php echo $font; ?> font-size: 16px; line-height: 23px; color: #56606b"><?php echo $label; ?></td>
            <td valign="top" class="uim-ink uim-line" style="padding: 12px 0; border-top: 1px solid #dfe3e8; <?php echo $font; ?> font-size: 16px; line-height: 23px; color: #1c2127; word-break: break-word"><?php echo $value; ?></td>
        </tr>
    <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php if ($quote !== '') : ?>
    <?php echo $space(22); ?>
    <table <?php echo $table; ?> width="100%"><tr><td bgcolor="#f3f5f8" class="uim-quote uim-ink" style="padding: 20px 22px; border-radius: <?php echo $corners[1]; ?>px; background: #f3f5f8; <?php echo $body; ?>; word-break: break-word"><?php echo $quote; ?></td></tr></table>
<?php endif; ?>
<?php foreach ($after as $paragraph) : ?>
    <p<?php echo $field('outro'); ?> class="uim-ink" style="margin: 16px 0 0; <?php echo $body; ?>"><?php echo $paragraph; ?></p>
<?php endforeach; ?>
<?php if ($button) : ?>
    <?php echo $space(24); ?>
    <table <?php echo $table; ?>><tr><td<?php echo $field('button'); ?> bgcolor="<?php echo $colours['accent']; ?>" class="uim-button" style="padding: 14px 26px; border-radius: <?php echo $corners[2]; ?>px; background: <?php echo $colours['accent']; ?>"><a href="<?php echo $button['url']; ?>" style="<?php echo $font; ?> font-size: 16px; line-height: 20px; font-weight: bold; color: <?php echo $colours['onAccent']; ?>; text-decoration: none"><?php echo $button['text']; ?></a></td></tr></table>
<?php endif; ?>
</td></tr>
<tr><td class="uim-muted" style="padding: 18px 4px 0; <?php echo $font; ?> font-size: 13px; line-height: 20px; color: <?php echo $colours['footer']; ?>"><?php echo $footer; ?><?php if ($settings) : ?> <a href="<?php echo $settings['url']; ?>" class="uim-muted" style="color: <?php echo $colours['footer']; ?>"><?php echo $settings['text']; ?></a><?php endif; ?></td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body>
</html>
