<?php
/**
 * udde Instant Messages (uddeIM)
 *
 * Read a complete 2.8 or 2.9 literal configuration without including the file.
 *
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * Original project copyright notices: see config.class.php.
 */
final class ConfigLiteralImport
{
    public static function parse(string $source, DatabaseConfigReader $reader): array
    {
        if (strlen($source) > 1048576) throw new DomainException('Configuration file too large');
        $tokens = array_values(array_filter(token_get_all($source), static fn($t) => !is_array($t) || !in_array($t[0], [T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)));
        $i = 0;
        $take = static function () use (&$i,$tokens) { return $tokens[$i++] ?? null; };
        $expect = static function ($wanted) use ($take): void {
            $t=$take();
            if (is_int($wanted) ? (!is_array($t)||$t[0]!==$wanted) : ((is_array($t)?$t[1]:$t)!==$wanted)) throw new DomainException('Unexpected configuration syntax');
        };
        $expect(T_OPEN_TAG);
        foreach (['defined','(',"'_JEXEC'",')','or','die','(',"'Direct Access to this location is not allowed.'",')',';','if','(','defined','(',"'_uddeConfig'",')',')','{','return','true',';','}','else','{','define','(',"'_uddeConfig'",',','1',')',';','class','uddeimconfigclass','extends','stdClass','{'] as $x) $expect($x);
        $values=[];
        while (($tokens[$i]??null)!=='}') {
            $expect(T_VAR); $t=$take();
            if (!is_array($t)||$t[0]!==T_VARIABLE) throw new DomainException('Expected property');
            $name=substr($t[1],1);
            if (array_key_exists($name,$values)) throw new DomainException('Duplicate property');
            $expect('='); $t=$take();
            if ($name==='usergid') {
                if (!is_array($t)||$t[0]!==T_ARRAY) throw new DomainException('Unexpected runtime array');
                $expect('(');$expect(')');$value=[];
            } elseif (is_array($t)&&$t[0]===T_CONSTANT_ENCAPSED_STRING&&str_starts_with($t[1],"'")) {
                $value=preg_replace_callback("/\\\\(['\\\\])/",static fn($m)=>$m[1],substr($t[1],1,-1));
            } else {
                $sign=''; if ($t==='-') {$sign='-';$t=$take();}
                if (!is_array($t)||!in_array($t[0],[T_LNUMBER,T_DNUMBER],true)) throw new DomainException('Expected literal');
                $raw=$sign.$t[1];
                if (preg_match('/^(0|-?[1-9][0-9]*)$/D',$raw)&& (string)(int)$raw===$raw) $value=(int)$raw;
                elseif (preg_match('/^-?(?:0|[1-9][0-9]*)\.[0-9]+$/D',$raw)&&is_finite((float)$raw)) $value=(float)$raw;
                else throw new DomainException('Invalid numeric literal');
            }
            $expect(';');$values[$name]=$value;
        }
        $expect('}');$expect('}');
        if ($i!==count($tokens)) throw new DomainException('Trailing configuration content');
        $added = UddeimConfigDefaults::LEGACY_FORMATS[$values['version'] ?? ''] ?? null;
        if ($added === null||($values['flags']??null)!==0||($values['userid']??null)!==0||($values['usergid']??null)!==[]||($values['cbitemid']??null)!==0) throw new DomainException('Unexpected compatibility or runtime fields');
        return $reader->completeHistorical(array_diff_key($values,array_flip(['version','flags','userid','usergid','cbitemid'])) + $added);
    }
}
