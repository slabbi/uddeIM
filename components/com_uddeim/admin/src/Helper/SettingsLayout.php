<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

/**
 * Where each setting is on the settings page: tab, group, setting.
 *
 * The fields themselves are in forms/settings.xml. A field that is not listed
 * here is shown in a last group of the tab "system", so that a new setting is
 * never lost. Titles are the language keys COM_UDDEIM_SETTING_TAB_<TAB> and
 * COM_UDDEIM_SETTINGS_GROUP_<GROUP>, with _DESC for the line below the title.
 */
final class SettingsLayout
{
    public const TABS = [
        'messages' => [
            'write'         => ['maxlength', 'showtextcounter', 'allowbb', 'allowsmile', 'animated', 'animatedex', 'allowemoji'],
            'reply'         => ['replytext', 'replytruncate', 'trashoriginal', 'trashoriginalsent', 'allowcopytome', 'allowforwards'],
            'recipients'    => ['allowmultiplerecipients', 'maxrecipients', 'allowmultipleuser', 'enablelists', 'maxonlists', 'addccline', 'separator'],
            'files'         => ['enableattachment', 'attachmentgroups', 'allowedextensions', 'maxsizeattachment', 'maxattachments'],
            'downloads'     => ['attachmentuploader', 'showlistattachment', 'unprotectdownloads', 'fileadminignitiononly'],
            'system'        => ['allowsysgm', 'showgroups', 'sysm_username'],
        ],
        'display' => [
            'look'          => ['templatedir', 'showtitle', 'showmenuicons', 'showmenucount', 'showsettingslink', 'showhelp', 'actionicons', 'bottomlineicons'],
            'lists'         => ['listview', 'perpage', 'firstwordsinbox', 'allowflagged', 'enablereply', 'enablesearch', 'enablefilter', 'enablesort'],
            'overview'      => ['showoverview', 'overviewchoice', 'overviewmessages', 'overviewnotices', 'overviewflagged', 'overviewforum', 'overviewconnections'],
            'conversations' => ['enablepostbox', 'postboxfull', 'postboxavatars'],
            'names'         => ['realnames', 'showonline', 'useautocomplete', 'searchinstring', 'autocompleter', 'autocompletestart'],
            'allusers'      => ['modeshowallusers', 'restrictallusers', 'hideallusers', 'hideusers'],
            'field'         => ['cols', 'rows', 'width'],
        ],
        'deletion' => [
            'lifespan'      => ['ReadMessagesLifespan', 'ReadMessagesLifespanNote', 'noticelifespan', 'UnreadMessagesLifespan', 'UnreadMessagesLifespanNote', 'SentMessagesLifespan', 'SentMessagesLifespanNote', 'reportlifespan'],
            'trash'         => ['TrashLifespan', 'TrashLifespanNote', 'trashrestriction'],
            'cleanup'       => ['adminignitiononly'],
        ],
        'integration' => [
            'profiles'      => ['showcblink', 'showmenulink', 'showcbpic', 'getpiclink', 'avatarw', 'avatarh', 'gravatar', 'gravatard', 'gravatarr'],
            'contacts'      => ['showconnex', 'connex_listbox', 'connexallowmultipleuser', 'restrictcon', 'restrictrem'],
            'cb'            => ['CBgallery', 'checkbanned', 'unblockCBconnections'],
            'others'        => ['apiread'],
        ],
        'email' => [
            'sending'       => ['emailtrafficenabled', 'emn_sendername', 'emn_sendermail', 'mailsystem', 'encodeheader', 'dontsefmsglink'],
            'notifications' => ['allowemailnotify', 'notifydefault', 'emailwithmessage', 'allowpopup', 'popupdefault'],
            'reminder'      => ['longwaitingemail', 'longwaitingdays'],
            'automatic'     => ['autoresponder', 'autoforward'],
        ],
        'blocking' => [
            'blocking'      => ['blocksystem', 'blockalert', 'blockgroups', 'pubblockgroups'],
            'rules'         => ['grouprules', 'groupreplies'],
            'reports'       => ['reportspam', 'reportreasons'],
            'held'          => ['modnewusers', 'holdlinks', 'holdsame', 'holdreports', 'showheldtext'],
            'words'         => ['badwords', 'badwordswhole', 'badwordshold'],
            'spam'          => ['usecaptcha', 'captchatype', 'captchalen', 'recaptchapub', 'recaptchaprv', 'timedelay', 'waitdays'],
        ],
        'archive' => [
            'archive'       => ['allowarchive', 'maxarchive', 'enabledownload', 'downloadcheck', 'inboxlimit', 'showinboxlimit'],
        ],
        'datetime' => [
            'dates'         => ['datumsformat', 'ldatumsformat', 'timezone', 'stime'],
        ],
        'public' => [
            'form'          => ['pubfrontend', 'pubemail', 'pubreplies', 'pubfrontenddefault'],
            'protect'       => ['modpubusers', 'pubtimedelay', 'pubmaxperhour'],
        ],
        'system' => [
            'encryption'    => ['cryptmode', 'cryptkey', 'oldcryptkeys'],
            'rights'        => ['groupsadmin', 'groupsspecial'],
            'rss'           => ['enablerss', 'rsslimit'],
            'technical'     => ['allowurltext', 'overwriteitemid', 'useitemid'],
        ],
    ];

    /** Icon of each group, a name of Font Awesome. */
    public const ICONS = [
        'write' => 'pen', 'reply' => 'reply', 'recipients' => 'users', 'system' => 'bullhorn', 'files' => 'paperclip',
        'downloads' => 'download', 'look' => 'palette', 'lists' => 'list', 'overview' => 'th-large', 'conversations' => 'comments', 'dates' => 'clock',
        'field' => 'keyboard', 'names' => 'id-card', 'allusers' => 'address-book', 'rules' => 'exchange-alt', 'rights' => 'key',
        'sending' => 'paper-plane', 'notifications' => 'bell', 'reminder' => 'hourglass-half', 'automatic' => 'robot', 'blocking' => 'ban',
        'reports' => 'flag', 'held' => 'hand-paper', 'words' => 'filter', 'spam' => 'shield-alt', 'lifespan' => 'calendar-alt',
        'trash' => 'trash-alt', 'archive' => 'archive', 'cleanup' => 'broom', 'form' => 'globe', 'protect' => 'lock',
        'profiles' => 'image', 'contacts' => 'user-friends', 'cb' => 'handshake', 'others' => 'puzzle-piece',
        'encryption' => 'lock', 'rss' => 'rss', 'technical' => 'link', 'other' => 'cog',
    ];

    /** Groups that only work with another extension => the setting that shows whether it is there. */
    public const NEEDS = ['contacts' => 'showconnex', 'cb' => 'CBgallery'];

    /** From this number of days uddeIM keeps messages for good, see ConfigDefaults. */
    public const ALWAYS = 36524;

    /** Settings with the choice "always keep". */
    public const LIFESPANS = ['ReadMessagesLifespan', 'UnreadMessagesLifespan', 'SentMessagesLifespan'];

    /** Values of a new site that differ from ConfigDefaults: see uddeIM_com_install() in script50.php. */
    private const NEW_SITE = [
        'allowedextensions' => 'jpg;jpeg;png;gif;webp;pdf;txt;csv;docx;xlsx;pptx;odt;ods;odp', 'blocksystem' => 1, 'mailsystem' => 1,
        'maxrecipients' => 10, 'pubemail' => 1, 'replytext' => 1, 'reportspam' => 1, 'templatedir' => 'modern', 'timedelay' => 10,
        'usecaptcha' => 1,
    ];

    /** Different on every site, so there is no default to compare with. */
    private const OWN_VALUE = ['emn_sendermail', 'cryptkey', 'oldcryptkeys', 'recaptchapub', 'recaptchaprv'];

    /**
     * The groups per tab with only the settings that the form has.
     *
     * @param   string[]  $available  Names of the settings in the form
     *
     * @return  array<string, array<string, string[]>>
     */
    public static function groups(array $available): array
    {
        $result = [];
        $left   = array_flip($available);

        foreach (self::TABS as $tab => $groups) {
            foreach ($groups as $group => $names) {
                $names = array_values(array_intersect($names, $available));
                $left  = array_diff_key($left, array_flip($names));

                if ($names) {
                    $result[$tab][$group] = $names;
                }
            }
        }

        if ($left) {
            $result['system']['other'] = array_keys($left);
        }

        return $result;
    }

    /**
     * The values of a new site, as text.
     *
     * @param   string[]  $names
     *
     * @return  array<string, string>
     */
    public static function defaults(array $names): array
    {
        $defaults = array_merge(get_object_vars(new \UddeimConfigDefaults()), self::NEW_SITE);
        $result   = [];

        foreach (array_diff($names, self::OWN_VALUE) as $name) {
            if (isset($defaults[$name])) {
                $result[$name] = (string) $defaults[$name];
            }
        }

        return $result;
    }
}
