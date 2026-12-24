<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5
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

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );


define('CRYPT_MODE_BINARY'     		 ,  0);		// Vernam
define('CRYPT_MODE_BASE64'     		 ,  1);
define('CRYPT_MODE_HEXADECIMAL'		 ,  2);
define('CRYPT_MODE_STOREBINARY'		 , 16);		// Store only
define('CRYPT_MODE_STOREBASE64'		 , 17);
define('CRYPT_MODE_STOREHEXADECIMAL' , 18);
define('CRYPT_MODE_3DESBINARY'		 , 32);		// 3-DES
define('CRYPT_MODE_3DESBASE64'		 , 33);
define('CRYPT_MODE_3DESHEXADECIMAL'	 , 34);
define('CRYPT_MODE_OSSL_AES_128'     , 40);
define('CRYPT_MODE_OSSL_AES_256'     , 41);   // Openssl used
define('OSSL_AES_256_CBC' , 'AES-256-CBC');   // block size important
define('OSSL_AES_256_CTR' , 'AES-256-CTR');   // easy method

define('CRYPT_HASH_MD5' , 'md5');
define('CRYPT_HASH_SHA1', 'sha1');

function uddeIMgetMessage($message, $cryptpass, $cryptmode, $crypthash, $cryptkey, &$success = null) {
	$success = false;
	$ret = "";
	if ($cryptmode==1) {
		$key = uddeIMreadingKey((string)$cryptkey, (string)$crypthash);
		if ($key === null)
			$ret = _UDDEIM_WRONGPW;
		else
			$ret = uddeIMdecrypt($message, $key, CRYPT_MODE_BASE64, $success);
	} elseif ($cryptmode==2 && !strlen($cryptpass ?? '')) {
		$ret = _UDDEIM_PASSWORDREQ;
	} elseif ($cryptmode==2 && strlen($cryptpass)) {
		if (hash_equals((string)$crypthash, md5($cryptpass)))
			$ret = uddeIMdecrypt($message, $cryptpass, CRYPT_MODE_BASE64, $success);
		else
			$ret = _UDDEIM_WRONGPASS;
	} elseif ($cryptmode==3) {
		$ret = uddeIMdecrypt($message, "", CRYPT_MODE_STOREBASE64, $success);
	} elseif ($cryptmode==4 && !strlen($cryptpass ?? '')) {
		$ret = _UDDEIM_PASSWORDREQ;
	} elseif ($cryptmode==4 && strlen($cryptpass)) {
		if (hash_equals((string)$crypthash, md5($cryptpass)))
			$ret = uddeIMdecrypt($message, $cryptpass, CRYPT_MODE_OSSL_AES_256, $success);
		else
			$ret = _UDDEIM_WRONGPASS;
	} elseif ($cryptmode==5) {
		$plain = uddeIMsiteKeyDecrypt((string)$message);
		$success = ($plain !== null);
		$ret = $success ? $plain : _UDDEIM_WRONGPW;
	} else {
		$ret = $message;
		$success = ($cryptmode === 0 || $cryptmode === "0");
	}
	return $ret;
}

/** The key of a message in mode 1: the current key or one that was used before. Null when it is not known. */
function uddeIMreadingKey(string $cryptkey, string $crypthash): ?string
{
	static $keys = null;

	if ($crypthash === '' || hash_equals($crypthash, md5($cryptkey)))
		return $cryptkey !== '' ? $cryptkey : null;

	// Only read when a message needs it. The callers pass the current key, not the whole configuration.
	$keys ??= class_exists('uddeimconfigclass', false) ? UddeimConfigDefaults::readingKeys('', (new uddeimconfigclass())->oldcryptkeys) : [];
	return $keys[$crypthash] ?? null;
}

// ********************************************************************************************
// Message mode 5: authenticated encryption (XChaCha20-Poly1305) with a random key of this site.
// The key is in a file next to configuration.php, not in the database: a copy of the database
// alone cannot be read. Uninstalling uddeIM keeps the messages, so it keeps this file as well.
// ********************************************************************************************

/** The key file of this site. */
function uddeIMsiteKeyFile(): string
{
	return JPATH_CONFIGURATION . '/uddeim-key.php';
}

/** The key of this site, or null when the file is missing or damaged. */
function uddeIMsiteKey(): ?string
{
	static $key = null;

	if ($key === null && is_file(uddeIMsiteKeyFile())
		&& preg_match("~^return '([A-Za-z0-9+/=]+)';~m", (string) @file_get_contents(uddeIMsiteKeyFile()), $match)) {
		$found = base64_decode($match[1], true);
		if ($found !== false && strlen($found) === SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)
			$key = $found;
	}
	return $key;
}

/** Create the key file. An existing file is never replaced. */
function uddeIMcreateSiteKey(): bool
{
	$file = uddeIMsiteKeyFile();
	$handle = @fopen($file, 'x');
	if (!$handle)
		return false;
	@chmod($file, 0600);

	$content = "<?php\n"
		. "// uddeIM: key for the stored messages of this site. Keep a copy in a safe place, apart from the\n"
		. "// database backup. Without this file the encrypted messages cannot be read any more.\n"
		. "defined('_JEXEC') or die;\n"
		. "return '" . base64_encode(random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)) . "';\n";
	$written = fwrite($handle, $content);
	fclose($handle);

	if ($written !== strlen($content)) {
		@unlink($file);
		return false;
	}
	return uddeIMsiteKey() !== null;
}

/** Identifies the key in the crypthash column; the key cannot be derived from it. */
function uddeIMsiteKeyId(): string
{
	return substr(hash_hmac('sha256', 'uddeim-key-id', (string) uddeIMsiteKey()), 0, 32);
}

/** Encrypt for storage. Never falls back to a readable message when the key is missing. */
function uddeIMsiteKeyEncrypt(string $text): string
{
	$key = uddeIMsiteKey();
	if ($key === null)
		throw new RuntimeException('The message was not saved: the uddeIM key file is missing or damaged. Please contact the administrator.');

	$nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
	return base64_encode($nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($text, 'uddeim-message', $nonce, $key));
}

/** The text, or null when the key is missing or the stored message was made with another key or changed. */
function uddeIMsiteKeyDecrypt(string $stored): ?string
{
	$key = uddeIMsiteKey();
	$data = base64_decode($stored, true);
	$noncesize = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
	if ($key === null || $data === false || strlen($data) < $noncesize + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES)
		return null;

	$text = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($data, $noncesize), 'uddeim-message', substr($data, 0, $noncesize), $key);
	return $text === false ? null : $text;
}

/** The copy of a reported message in #__uddeim_spam: encrypted when the message itself is. */
function uddeIMencodeReport(string $html, $cryptmode): string
{
	return (int) $cryptmode === 5 ? 'key:' . uddeIMsiteKeyEncrypt($html) : (string) uddeIMencrypt($html, '', CRYPT_MODE_STOREBASE64);
}

function uddeIMdecodeReport(string $stored): string
{
	return str_starts_with($stored, 'key:') ? uddeIMsiteKeyDecrypt(substr($stored, 4)) ?? _UDDEIM_WRONGPW : (string) uddeIMdecrypt($stored, '', CRYPT_MODE_STOREBASE64);
}

function uddeIMencrypt($data,$key,$mode) {
	$data = (string) $data;
	if ($mode>=0 && $mode<16) {
		for ($i=0;$i<strlen($data);$i++)
			@$encrypt .= $data[$i] ^ $key[$i % strlen($key)];
	}
	if ($mode>=16 && $mode<32) {
		@$encrypt = $data;
	}
	if ($mode>=32 && $mode<48) {

		@$encrypt = uddeIMdoEncrypt_OSSL($data, $key, OSSL_AES_256_CBC);
        return @$encrypt;
	}

	$mode = $mode & 0x0f;
	if ($mode == CRYPT_MODE_BINARY)
		return @$encrypt;

	@$encrypt = base64_encode(@$encrypt);
	if ($mode == CRYPT_MODE_BASE64)
		return @$encrypt;
	if ($mode == CRYPT_MODE_HEXADECIMAL)
		return uddeIMdoEncodeHexadecimal(@$encrypt);
}

function uddeIMdecrypt($crypt,$key,$mode, &$success = null) {
	$success = false;

	$mode2 = $mode & 0x0f;
	if ($mode2 == CRYPT_MODE_HEXADECIMAL)
		$crypt = uddeIMdoDecodeHexadecimal($crypt);
	elseif ($mode2 == CRYPT_MODE_BASE64)
		$crypt = (string)base64_decode($crypt);
	
	if ($mode>=0 && $mode<16) {
		$success = true;
		for ($i=0;$i<strlen($crypt);$i++)
			@$data .= $crypt[$i] ^ $key[$i % strlen($key)];
	}
	elseif ($mode>=16 && $mode<32) {
		@$data = $crypt;
		$success = true;
	}
    elseif ($mode>=32 && $mode<48) {
		@$data = uddeIMdoDecrypt_OSSL($crypt, $key, OSSL_AES_256_CBC, $success);
	}
	return @$data;
}

function uddeIMdoEncodeHexadecimal($data) {
	$data = (string) $data;
	for ($i=0;$i<strlen($data);$i++)
		@$hexcrypt .= dechex(ord($data[$i]));
	return @$hexcrypt;
}

function uddeIMdoDecodeHexadecimal($hexcrypt) {
	$hexcrypt = (string) $hexcrypt;
	for ($i=0;$i<strlen($hexcrypt);$i+=2)
		@$data .= chr(hexdec(substr($hexcrypt, $i, 2)));
	return @$data;
}

/*** mcrypt support ended with php7.2 ***/


function uddeIMdoEncrypt_OSSL(string $data, string $key, string $method): string
{
    $ivsize = openssl_cipher_iv_length($method);
    $iv = openssl_random_pseudo_bytes($ivsize);
    $key256 = openssl_digest( $key , 'sha256', true);

    $encrypted = openssl_encrypt($data, $method, $key256, OPENSSL_RAW_DATA, $iv);
    // For storage/transmission, we simply concatenate the IV and cipher text
    $encrypted = base64_encode($iv . $encrypted);
    //return openssl_error_string();

    return $encrypted;
}

function uddeIMdoDecrypt_OSSL(string $data, string $key, string $method, &$success = null): string
{
    $data = base64_decode($data);
    $ivsize = openssl_cipher_iv_length($method);
    $key256 = openssl_digest( $key , 'sha256', true);
    $iv = substr($data, 0, $ivsize);

    $data = openssl_decrypt(substr($data, $ivsize), $method, $key256, OPENSSL_RAW_DATA, $iv);
    $success = ($data !== false);
    return $data;
}
