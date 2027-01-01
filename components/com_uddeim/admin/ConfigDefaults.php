<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, config file
// @author        Stephan Slabihoud, Benjamin Zweifel
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de, © 2006 Benjamin Zweifel
// @license       GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
//                This program is free software: you may redistribute it and/or modify under the
//                terms of the GNU General Public License as published by the Free Software Foundation,
//                either version 3 of the License, or (at your option) any later version.
//
//                uddeIM is distributed in the hope to be useful but comes with absolutely NO WARRENTY.
//                You should have received a copy of the GNU General Public License along with this program.
//                Use at your own risk. For details, see the license at http://www.gnu.org/licenses/gpl.txt
//                Other licenses may be found in LICENSES folder.
//                Redistributing this file is only allowed when keeping the header unchanged.
// ********************************************************************************************

/** Packaged configuration defaults and explicit additive field definitions for Joomla 5 and 6. */
defined('_JEXEC') or die('Direct Access');

// Preference metadata does not implicitly migrate storage or toggle runtime features.
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class UddeimPreference {
  public function __construct(public string $type, public ?string $introduced = null,
      public bool $editable = true, public ?string $revised = null,
      public ?int $min = null, public ?int $max = null, public string $status = 'active') {}
}

class UddeimConfigDefaults extends stdClass {
  public const CONFIG_VERSION = '3.0';

  /** Explicit additions for legacy payloads that predate release metadata.
   * Migration values are fixed independently of future factory defaults.
   * Only historical import/update paths use this list, never normal reads.
   */
  public const UPGRADE_DEFAULTS = ['allowemoji' => 0, 'oldcryptkeys' => '', 'apiread' => 1, 'enablesearch' => 1, 'attachmentfolder' => '', 'attachmentuploader' => 1, 'pubtimedelay' => 30, 'pubmaxperhour' => 10, 'reportreasons' => 'SPAM; INAPPROPRIATE; THREAT; OTHER', 'reportlifespan' => 30, 'noticelifespan' => 0, 'showoverview' => 0, 'listview' => 0, 'overviewchoice' => 1, 'overviewmessages' => 5, 'overviewnotices' => 5, 'overviewflagged' => 5, 'overviewforum' => 5, 'overviewconnections' => 10, 'showheldtext' => 1, 'badwordshold' => 0, 'badwordswhole' => 0, 'holdlinks' => 0, 'holdsame' => 0, 'holdreports' => 0, 'mailhtml' => 0, 'mailcolour' => '#112855', 'mailback' => '#eef1f5', 'mailcorners' => 2, 'mailfont' => 'arial', 'maillogo' => 'site', 'mailtexts' => '', 'grouprules' => '', 'groupreplies' => 1, 'downloadcheck' => 0];
  /** Importable legacy formats, each with the settings it does not have yet.
   * uddeIM 5.3 to 5.5 wrote format 2.8, uddeIM 5.6.x wrote format 2.9.
   */
  public const LEGACY_FORMATS = ['2.8' => ['allowurltext' => 0], '2.9' => []];
  /** Stored keys of settings that no longer exist. Readers ignore them, the
   * update removes them from the active row (with a snapshot) and historical
   * snapshots keep them unchanged.
   */
  public const REMOVED_FIELDS = ['csrfprotection', 'showabout', 'showigoogle', 'charset', 'mailcharset', 'languagecharset',
    'pubmodeshowallusers', 'pubhideallusers', 'pubhideusers', 'pubuseautocomplete', 'pubsearchinstring', 'pubrealnames'];
  /** The message keys that earlier versions of uddeIM used by default. */
  public const PACKAGED_KEYS = ['uddeIMcryptkey', 'uddeIMOpensslKey'];

  /** Keys that were used before, from the setting oldcryptkeys. */
  public static function oldKeys(string $stored): array {
    $keys = json_decode($stored, true);
    return is_array($keys) ? array_values(array_filter($keys, static fn($key) => is_string($key) && $key !== '')) : [];
  }

  /** Every key that can open a message in mode 1, indexed by the value in the crypthash column. */
  public static function readingKeys(string $current, string $stored): array {
    $result = [];
    foreach ([$current, ...self::oldKeys($stored), ...self::PACKAGED_KEYS] as $key) {
      if ($key !== '') $result[md5($key)] = $key;
    }
    return $result;
  }

  /** The setting oldcryptkeys with one more key. Packaged keys are known already. */
  public static function rememberKey(string $stored, string $key): string {
    $keys = self::oldKeys($stored);
    if ($key === '' || in_array($key, $keys, true) || in_array($key, self::PACKAGED_KEYS, true)) return $stored;
    $keys[] = $key;
    return json_encode($keys, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
  }

  // uddeIM always uses UTF-8. No longer settings, but modules and Community
  // Builder plugins of an older version still read these two values.
  public $charset = 'UTF-8';
  public $languagecharset = 1;

  /** Public instance defaults only; runtime fields are never persisted. */
  public static function persistedDefaults(): array {
    $reflection = new ReflectionClass(static::class);
    $defaults = $reflection->getDefaultProperties();
    $result = [];
    foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
      $name = $property->getName();
      if ($property->isStatic() || in_array($name, ['version','flags','userid','usergid','cbitemid','charset','languagecharset'], true)) continue;
      if (!array_key_exists($name, $defaults)) throw new DomainException('Missing packaged default: '.$name);
      $result[$name] = $defaults[$name];
    }
    return $result;
  }

  public static function preferenceDefinitions(): array {
    $declared = static::persistedDefaults();
    $result = [];
    foreach ((new ReflectionClass(static::class))->getProperties() as $property) {
      $markers = $property->getAttributes(UddeimPreference::class);
      if (!$markers) continue;
      $name = $property->getName();
      if (count($markers) !== 1 || $property->isStatic() || !$property->isPublic() || !array_key_exists($name, $declared)) {
        throw new DomainException('Invalid preference definition: '.$name);
      }
      $args = $markers[0]->getArguments();
      if (array_diff(array_keys($args), ['type','introduced','editable','revised','min','max','status']) ||
          !isset($args['type']) || !is_string($args['type']) ||
          (array_key_exists('editable', $args) && !is_bool($args['editable']))) {
        throw new DomainException('Invalid preference arguments: '.$name);
      }
      $type = $args['type'];
      $introduced = $args['introduced'] ?? null;
      $revised = $args['revised'] ?? null;
      foreach ([$introduced, $revised] as $release) {
        if ($release !== null && (!is_string($release) || !preg_match('/\A[0-9]+\.[0-9]+\.[0-9]+(?:-(?:alpha|beta|rc)[0-9]+)?\z/D', $release))) {
          throw new DomainException('Invalid preference release: '.$name);
        }
      }
      if ($introduced !== null && $revised !== null && version_compare($revised, $introduced, '<')) {
        throw new DomainException('Invalid release order: '.$name);
      }
      $status = $args['status'] ?? 'active';
      if ((array_key_exists('status', $args) && !is_string($args['status'])) || !in_array($status, ['active','disabled','deprecated','obsolete'], true)) {
        throw new DomainException('Invalid preference status: '.$name);
      }
      $editable = $args['editable'] ?? true;
      $default = $declared[$name];
      $min = $args['min'] ?? null;
      $max = $args['max'] ?? null;
      if (($min !== null || $max !== null) && ($type !== 'integer' ||
          ($min !== null && !is_int($min)) || ($max !== null && !is_int($max)) ||
          ($min !== null && $max !== null && $min > $max))) {
        throw new DomainException('Invalid preference range: '.$name);
      }
      $valid = match ($type) {
        'boolean' => in_array($default, [0, 1], true),
        'integer' => is_int($default) && ($min === null || $default >= $min) && ($max === null || $default <= $max),
        'string' => !$editable && is_string($default),
        default => false,
      };
      if (!$valid) throw new DomainException('Unsupported preference type or default: '.$name);
      $result[$name] = compact('default','type','editable','introduced','revised','min','max','status');
    }
    return $result;
  }
  var $version = self::CONFIG_VERSION;
  var $cryptkey = 'uddeIMOpensslKey';
  // JSON list of earlier keys, only used to read existing messages.
  #[UddeimPreference(type: 'string', introduced: '6.0.0', editable: false)]
  var $oldcryptkeys = '';
  var $datumsformat = 'j M, H:i';
  var $ldatumsformat = 'j F Y, H:i';
  var $emn_sendermail = 'webmaster';
  var $emn_sendername = 'Messaging';
  var $sysm_username = 'System';
  var $emn_body_nomessage = '';
  var $emn_body_withmessage = '';
  var $emn_forgetmenot = '';
  var $export_format = '';
  var $showtitle = '';
  var $templatedir = 'default';
  var $quotedivider = '__________';
  var $blockgroups = '';
  var $pubblockgroups = '';
  // rules per user group as JSON, see GroupRules
  var $grouprules = '';
  var $groupreplies = 1;
  var $hideusers = '';
  var $attachmentgroups = '';
  var $recaptchaprv = '';
  var $recaptchapub = '';
  var $allowedextensions = '';
  // Folder of the attachments: '' = /images/uddeimfiles, otherwise an absolute path (Maintenance page)
  var $attachmentfolder = '';
  var $attachmentuploader = 1;
  var $badwords = '';
  var $gravatard = '';
  var $gravatarr = '';
  var $groupsadmin = '';
  var $groupsspecial = '';
  var $ReadMessagesLifespan = 36524;
  var $UnreadMessagesLifespan = 36524;
  var $SentMessagesLifespan = 36524;
  var $TrashLifespan = 2;
  var $ReadMessagesLifespanNote = 0;
  var $UnreadMessagesLifespanNote = 0;
  var $SentMessagesLifespanNote = 0;
  var $TrashLifespanNote = 1;
  var $adminignitiononly = 1;
  var $pmsimportdone = 0;
  var $blockalert = 0;
  var $blocksystem = 0;
  var $allowemailnotify = 0;
  var $notifydefault = 0;
  var $popupdefault = 0;
  var $allowsysgm = 0;
  var $allowurltext = 0;
  var $emailwithmessage = 0;
  var $firstwordsinbox = 40;
  var $longwaitingdays = 75;
  var $longwaitingemail = 0;
  var $maxlength = 2500;
  var $showcblink = 0;
  var $showmenulink = 0;
  var $showcbpic = 0;
  var $showonline = 1;
  var $allowarchive = 0;
  var $maxarchive = 100;
  var $allowcopytome = 1;
  var $trashoriginal = 1;
  var $perpage = 8;
  var $enabledownload = 0;
  var $downloadcheck = 0;
  var $inboxlimit = 0;
  var $showinboxlimit = 0;
  var $allowpopup = 0;
  var $allowbb = 1;
  var $allowsmile = 1;
  #[UddeimPreference(type: 'boolean', introduced: '6.0.0')]
  var $allowemoji = 0;
  var $animated = 0;
  var $animatedex = 0;
  var $showmenuicons = 1;
  var $bottomlineicons = 1;
  var $actionicons = 1;
  var $showconnex = 0;
  var $showsettingslink = 2;
  var $connex_listbox = 1;
  var $forgetmenotstart = 0;
  var $emailtrafficenabled = 0;
  // e-mails: 0 = plain text, 1 = layout in the style of the website, 2 = layout with the own colours, corners and font below
  var $mailhtml = 1;
  var $mailcolour = '#112855';
  var $mailback = '#eef1f5';
  var $mailcorners = 2;
  var $mailfont = 'arial';
  // 'site' = logo of the website, '' = no logo, otherwise the path of an image
  var $maillogo = 'site';
  // own texts as JSON, see MailTexts
  var $mailtexts = '';
  var $getpiclink = 0;
  var $realnames = 0;
  var $cryptmode = 0;
  var $modeshowallusers = 1;
  var $allowmultipleuser = 1;
  var $connexallowmultipleuser = 1;
  var $allowmultiplerecipients = 1;
  var $showtextcounter = 1;
  var $allowforwards = 1;
  var $showgroups = 0;
  var $mailsystem = 0;
  var $maxrecipients = 0;
  var $usecaptcha = 0;
  var $captchalen = 4;
  var $pubfrontend = 0;
  var $pubfrontenddefault = 0;
  var $hideallusers = 0;
  var $unblockCBconnections = 1;
  var $CBgallery = 0;
  var $enablelists = 0;
  var $maxonlists = 100;
  var $timedelay = 0;
  var $pubreplies = 0;
  var $pubemail = 0;
  // limits for guests, 0 = no limit: seconds between two messages, and messages per hour
  var $pubtimedelay = 30;
  var $pubmaxperhour = 10;
  var $trashrestriction = 0;
  var $replytruncate = 0;
  var $allowflagged = 0;
  var $overwriteitemid = 0;
  var $useitemid = 0;
  var $timezone = 0;
  var $useautocomplete = 0;
  var $searchinstring = 1;
  var $autocompleter = 1;
  var $autocompletestart = 1;
  var $autoresponder = 0;
  var $autoforward = 0;
  var $rows = 10;
  var $cols = 60;
  var $width = 0;
  var $enablefilter = 0;
  var $enablereply = 0;
  var $enablerss = 0;
  var $showhelp = 0;
  var $separator = 0;
  var $rsslimit = 20;
  var $restrictallusers = 0;
  var $trashoriginalsent = 0;
  var $reportspam = 0;
  // what a user can choose, see Reports::reasons()
  var $reportreasons = 'SPAM; INAPPROPRIATE; THREAT; OTHER';
  // days that a handled report is kept, 0 = no limit
  var $reportlifespan = 30;
  // days that a read forum notice is kept, 0 = like other read messages
  var $noticelifespan = 0;
  // a message with a word of the badwords list: 0 = refuse, 1 = hold for approval
  var $badwordshold = 0;
  // 1 = only find whole words of the badwords list
  var $badwordswhole = 0;
  // hold a message with more links, 0 = no limit
  var $holdlinks = 0;
  // hold the same text for more users in one hour, 0 = no limit
  var $holdsame = 0;
  // hold the messages of a sender who is reported by this number of users, 0 = never
  var $holdreports = 0;
  var $checkbanned = 0;
  var $enableattachment = 0;
  var $maxsizeattachment = 16384;
  var $maxattachments = 1;
  var $fileadminignitiononly = 1;
  var $showlistattachment = 1;
  var $showmenucount = 0;
  // 1 = the menu of uddeIM has the page "My overview"
  var $showoverview = 0;
  // template modern: 0 = the list beside the message, 1 = the list over the full width. Users can choose themselves
  var $listview = 0;
  // page "My overview": 1 = users can choose the blocks themselves, and the lines of each block (0 = off, 3, 5 or 10)
  var $overviewchoice = 1;
  var $overviewmessages = 5;
  var $overviewnotices = 5;
  var $overviewflagged = 5;
  var $overviewforum = 5;
  var $overviewconnections = 10;
  var $encodeheader = 0;
  var $enablesort = 0;
  var $enablesearch = 1;
  var $captchatype = 0;
  var $unprotectdownloads = 0;
  var $waitdays = 0;
  var $avatarw = 0;
  var $avatarh = 0;
  var $gravatar = 0;
  var $addccline = 0;
  var $modnewusers = 0;
  // 1 = administrators can read messages that wait for approval
  var $showheldtext = 1;
  var $modpubusers = 0;
  var $restrictcon = 0;
  var $restrictrem = 0;
  var $stime = 0;
  var $dontsefmsglink = 0;
  var $enablepostbox = 0;
  var $postboxfull = 0;
  var $postboxavatars = 0;
  var $replytext = 0;
  // may other extensions read messages with the API: 0 = no, 1 = of the logged in user, 2 = of all users
  var $apiread = 1;
  var $saveconfigdb = 0;
  // temporary variables
  var $flags = 0;
  var $userid = 0;
  var $usergid = Array();
  var $cbitemid = 0;
}
