<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Configuration choices based on available integration providers.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
defined('_JEXEC') or die;

final class ConfigContextPolicy
{
    public const NATIVE_PROVIDER_BINARY_FIELDS = ['CBgallery', 'connexallowmultipleuser', 'getpiclink', 'gravatar', 'showconnex', 'enableattachment', 'enablepostbox', 'reportspam', 'modnewusers', 'modpubusers', 'pubfrontend'];
    public const LIFECYCLE_FIELDS = ['allowarchive','enabledownload','longwaitingemail'];
    public static function choices(): array
    {
        $cb=uddeIMcheckCB(); $cbe=uddeIMcheckCBE(); $cbe2=uddeIMcheckCBE2();
        $ku=uddeIMcheckKU(); $cm=uddeIMcheckCM(); $aup=uddeIMcheckAUP();
        $js=uddeIMcheckJS(); $ag=uddeIMcheckAG(); $fb=uddeIMcheckFB(); $nb=uddeIMcheckNB();
        $providers=[0];
        foreach ([13=>$cb,16=>$ku,8=>$cm,7=>$aup,6=>$js,4=>$cbe2,3=>$ag] as $value=>$available) {
            if ($available) $providers[]=$value;
        }
        $result=['showcblink'=>$providers,'showcbpic'=>$providers,'showmenulink'=>$ku?[0,16]:[0]];
        foreach ([
            'getpiclink'=>$cb||$cbe2||$fb||$ag||$ku||$cm||$nb||$js||$aup,
            'showconnex'=>$js||$cb||$cbe2,
            'CBgallery'=>$cb||$cbe2,
            'connexallowmultipleuser'=>$cb||$cbe2,
            'gravatar'=>$cb||$cbe||$cbe2||$fb||$ag||$ku||$nb||$cm,
            'enablepostbox'=>uddeIMcheckVersionPlugin('postbox'),
            'reportspam'=>uddeIMcheckVersionPlugin('spamcontrol'),
            'modnewusers'=>uddeIMcheckVersionPlugin('mcp'),
            'enableattachment'=>uddeIMcheckVersionPlugin('attachment'),
        ] as $name=>$available) $result[$name]=$available?[0,1]:[0];
        // Preserve the original plugin-dependent choices for these settings.
        $public = uddeIMcheckVersionPlugin('pfrontend');
        $result['pubfrontend'] = $public ? [0,1] : [0];
        $result['modpubusers'] = $public && uddeIMcheckVersionPlugin('mcp') ? [0,1] : [0];
        $result['enablerss'] = uddeIMcheckVersionPlugin('rss') ? [0,1,2] : [0];
        return $result;
    }

    public static function apply(array $active, array $next, array $input): array
    {
        foreach (self::choices() as $name=>$options) {
            $key='config_'.$name;
            if (!array_key_exists($key,$input)) continue;
            $value=$input[$key];
            if (!is_string($value)) throw new DomainException('Scalar provider preference required.');
            if ($value===(string)$active[$name]) continue;
            if (!in_array($value,array_map('strval',$options),true)) throw new DomainException('Provider unavailable.');
            $next[$name]=(int)$value;
        }
        foreach (self::LIFECYCLE_FIELDS as $name) {
            $key='config_'.$name;
            if (!array_key_exists($key,$input)) continue;
            $value=$input[$key];
            if (!is_string($value)) throw new DomainException('Scalar lifecycle switch required.');
            if ($value === (string)$active[$name]) continue; // preserve unchanged historical values
            if (!in_array($value,['0','1'],true)) throw new DomainException('Invalid lifecycle switch.');
            $next[$name]=(int)$value;
        }
        if ($next['enabledownload']!==$active['enabledownload'] && $next['enabledownload']===1 && $next['allowarchive']!==1) {
            // Switched on together with the archive, and then the archive was switched off again: the page hides it, so it is not an error.
            $next['enabledownload'] = $active['enabledownload'];
        }
        if ($active['longwaitingemail']!==1 && $next['longwaitingemail']===1) {
            $next['forgetmenotstart']=(int)uddetime($next['timezone']);
        }
        return $next;
    }
}
