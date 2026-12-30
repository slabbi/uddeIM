<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the picture of a user from Kunena, Community Builder or another component that is chosen in the
// settings of uddeIM. The initials are shown when the user has no picture.

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;

/**
 * @var array  $displayData
 * @var object $item   Message or conversation: userId (0 for a guest or the system) and name (escaped)
 * @var object $config Settings of uddeIM
 */
extract($displayData);

$picture = '';

if ($item->userId && ($config->showcbpic || $config->gravatar)) {
    // Only the image: the row is a link already. A picture for "no picture" is less clear than the initials.
    if (
        preg_match('~<img\b[^>]*>~i', (string) uddeIMgetPicOnly($item->userId, $config, true), $match)
        && !preg_match('~\bsrc=["\'][^"\']*(nophoto|noavatar|no_photo)~i', $match[0])
    ) {
        $picture = preg_replace('~\s(?:alt|title|style|class|width|height)=("[^"]*"|\'[^\']*\')~i', '', $match[0]);
        $picture = preg_replace('~^<img~i', '<img alt=""', $picture);
    }
}

$words    = preg_split('~[\s._-]+~u', html_entity_decode($item->name, ENT_QUOTES, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
$initials = mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '');
$isOnline = $item->userId && $config->showonline && OnlineStatus::isOnline((int) $item->userId, $config);
?>
<span class="uim-avatar<?php echo $item->userId ? ' uim-colour' . $item->userId % 5 : ''; ?>"><?php
    echo $picture ?: '<span aria-hidden="true">' . htmlspecialchars(mb_strtoupper($initials), ENT_QUOTES, 'UTF-8') . '</span>';
?><?php if ($isOnline) : ?><span class="uim-online" title="<?php echo _UDDEIM_STATUS_ONLINE; ?>"><span class="visually-hidden"><?php echo _UDDEIM_STATUS_ONLINE; ?></span></span><?php endif; ?></span>
