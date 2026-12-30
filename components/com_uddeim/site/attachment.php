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
// version 5.1
// ******************************************************
defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Site\Service\Fault;

function uddeIMcheckPluginA() {
	return 7;
}

// Loads the site language strings, the script and the style of attachments.
function uddeIMattachmentAssets() {
	$app = Factory::getApplication();
	$app->getLanguage()->load('com_uddeim', JPATH_SITE.'/components/com_uddeim');
	$wa = $app->getDocument()->getWebAssetManager();
	$wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
	$wa->useStyle('com_uddeim.attachments');
}

// Renders a layout of layouts/attachments; a site template may override it.
function uddeIMattachmentLayout($name, array $data) {
	// no base path: that would come before the template override
	return LayoutHelper::render('attachments.'.$name, $data, null, ['component' => 'com_uddeim', 'client' => 0]);
}

function uddeIMshowUploadButtons($config) {
	uddeIMattachmentAssets();
	Factory::getApplication()->getDocument()->getWebAssetManager()->useScript('com_uddeim.attachments');
	Text::script('COM_UDDEIM_ATTACHMENT_TOO_MANY');
	Text::script('COM_UDDEIM_ATTACHMENT_TOO_LARGE');
	$uploader = '';
	if ((int)$config->attachmentuploader === 1) {
		$uploader = 'filepond';
		Factory::getApplication()->getDocument()->getWebAssetManager()->usePreset('com_uddeim.filepond');
		foreach (array('IDLE', 'INVALID_FIELD', 'LOADING', 'LOAD_ERROR', 'ADDED', 'REMOVED', 'COUNT_SINGULAR', 'COUNT_PLURAL',
			'WAITING_FOR_SIZE', 'SIZE_NOT_AVAILABLE', 'TAP_TO_CANCEL', 'TAP_TO_RETRY', 'REMOVE', 'ABORT', 'RETRY',
			'TYPE_NOT_ALLOWED', 'EXPECTED_TYPES', 'TOO_LARGE', 'MAX_SIZE', 'BYTES') as $key)
			Text::script('COM_UDDEIM_FILEPOND_'.$key);
	}
	$accept = '';
	if (trim($config->allowedextensions) !== '')
		$accept = implode(',', array_map(static fn($ext) => '.'.$ext, uddeIMallowedExtensions($config)));
	echo uddeIMattachmentLayout('upload', array(
		'label'   => sprintf(_UDDEIM_ATTACHMENTS2, uddeIMformatFilesize($config->maxsizeattachment)),
		'max'     => max(1, (int)$config->maxattachments),
		'maxSize' => (int)$config->maxsizeattachment,
		'accept'  => $accept,
		'uploader' => $uploader,
	));
}

// Returns the allowed extensions in lower case. Accepts ";", "," and spaces
// as separator, and entries such as ".jpg" and "*.jpg".
function uddeIMallowedExtensions($config) {
	$list = preg_split('/[\s;,]+/', strtolower($config->allowedextensions));
	return array_values(array_filter(array_map(static fn($ext) => ltrim($ext, '*.'), $list), 'strlen'));
}

// Returns true when a file with this extension must not be uploaded.
// The comparison ignores upper and lower case.
function uddeIMisExtensionBlocked($ext, $config) {
	$ext = strtolower($ext);
	if (trim($config->allowedextensions) !== '') {
		// when we have a whitelist, assume everything is blocked except these
		return !in_array($ext, uddeIMallowedExtensions($config), true);
	}
	$blocked = "php;php3;php4;php5;php6;php7;php8;phps;pht;phar;phtml;cgi;pl;shtml";
	return in_array($ext, explode(';', $blocked), true);
}

// Creates the folder for the attachments with the same protection as the installer.
function uddeIMcreateAttachmentFolder($folder, $config) {
	return Attachments::ensureFolder(!$config->unprotectdownloads || !Attachments::isStandardFolder(), $folder);
}

function uddeIMhandleAttachments(&$uploadfile_temppathname, &$uploadfile_original, &$uploadfile_id, &$uploadfile_size, &$uploadfile_error, $config) {
	$noerror = true;
	$uploadfile_temppathname = Array();
	$uploadfile_original = Array();
	$uploadfile_id = Array(); 
	$uploadfile_size = Array(); 
	$uploadfile_error = Array();
	if ($config->enableattachment) {
		$i = 0;

		// Joomla's files input returns one array per uploaded file; the name and
		// temporary path get the same STRING filter as before (tags removed).
		$filter    = InputFilter::getInstance();
		$tmp_files = Factory::getApplication()->getInput()->files->get('uddeimfile', [], 'raw');

		foreach ($tmp_files as $key => $file) {
			$tmp_name 	= $filter->clean($file['tmp_name'] ?? '', 'string');
			$name 		= $filter->clean($file['name'] ?? '', 'string');
			$size 		= (int) ($file['size'] ?? 0);
			$error 		= (int) ($file['error'] ?? UPLOAD_ERR_OK);
			$i++;

			$ext = pathinfo($name, PATHINFO_EXTENSION);
			// own list of allowed or blocked types, then Joomla's check for unsafe files
			$block = uddeIMisExtensionBlocked($ext, $config)
				|| ($tmp_name && !Attachments::isSafeUpload(['name' => $name, 'type' => (string) ($file['type'] ?? ''), 'tmp_name' => $tmp_name, 'error' => $error, 'size' => $size]));

			if ( $error == UPLOAD_ERR_INI_SIZE || $error == UPLOAD_ERR_FORM_SIZE ) {

				$uploadfile_error[$key] = -2;		// upload exceeds the limit of the server
				$noerror = false;

			} elseif ( $error != UPLOAD_ERR_OK && $error != UPLOAD_ERR_NO_FILE ) {

				$uploadfile_error[$key] = -1;		// something went wrong
				$noerror = false;

			} elseif ( $tmp_name && $block ) {

				if (file_exists($tmp_name))
					unlink($tmp_name);
				$uploadfile_error[$key] = -3;		// file type not allowed
				$noerror = false;

			} elseif ( $tmp_name && $size > $config->maxsizeattachment ) {

				if (file_exists($tmp_name))
					unlink($tmp_name);
				$uploadfile_error[$key] = -2;		// upload exceeds the max file size
				$noerror = false;

			} elseif ( $i<=$config->maxattachments && $tmp_name && $size > 0 ) {

				$uploadfile_original[$key] = $name;
				// only letters, digits, "_" and "-" in the name on the server
				$filename = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', pathinfo($name, PATHINFO_FILENAME));
				$ext = preg_replace('/[^a-z0-9]+/i', '', $ext);
				$suffix = $ext !== '' ? '.'.$ext : '';

				$uploaddir  = Attachments::folder();
				if (!is_dir($uploaddir) || !is_file($uploaddir.'/index.html')) {
					if (!uddeIMcreateAttachmentFolder($uploaddir, $config))
						Fault::log(new \RuntimeException('Could not create the folder for attachments '.$uploaddir), 'attachments');
				}
				$id = bin2hex(random_bytes(16));
				if (!$config->unprotectdownloads) {
					$uploadfile_temppathname[$key] = $uploaddir.'/file_'.date("Ymd").'_'.$id.$suffix;
				} else {
					$uploadfile_temppathname[$key] = $uploaddir.'/'.$filename.'_'.$id.$suffix;
				}

				if (!move_uploaded_file($tmp_name, $uploadfile_temppathname[$key])) {
					if (file_exists($uploadfile_temppathname[$key]))
						unlink($uploadfile_temppathname[$key]);
					if (file_exists($tmp_name))
						unlink($tmp_name);
					unset($uploadfile_temppathname[$key]);
					unset($uploadfile_original[$key]);
					$uploadfile_error[$key] = -1;		// something went wrong
					$noerror = false;
				} else {
					$uploadfile_size[$key] = $size;		// we need this
					$uploadfile_error[$key] = 1;		// upload was fine for that file
					$uploadfile_id[$key] = $id;
				}

			} elseif ( $tmp_name && $size <= 0 ) {

				if (file_exists($tmp_name))
					unlink($tmp_name);
				$uploadfile_error[$key] = -4;		// empty file
				$noerror = false;

			} elseif ( $tmp_name ) {

				if (file_exists($tmp_name))
					unlink($tmp_name);
				$uploadfile_error[$key] = -5;		// too many files
				$noerror = false;

			} else {
				// Nothing was uploaded, thats ok for us so we do not need an errorcode here or any variables
			}
		}
	}
	return $noerror;
}

function uddeIMattachmentNames(array $names): array {
	return array_map(function ($name) {
		$stored = uddeIMcolumnText($name, '#__uddeim_attachments', 'filename');
		return $stored !== $name && str_starts_with($stored, '.') ? 'file' . $stored : $stored;		// keep a name before the extension
	}, $names);
}

function uddeIMsaveAttachments($insID, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config) {
	Attachments::store((int)$insID, $uploadfile_temppathname, uddeIMattachmentNames($uploadfile_original), $uploadfile_id, $uploadfile_size, (int)$savedatum);
}

// Stores the uploads of a system message that waits for the confirmation of the sender.
function uddeIMpreSaveAttachments($uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config) {
	Attachments::store(Attachments::PENDING, $uploadfile_temppathname, uddeIMattachmentNames($uploadfile_original), $uploadfile_id, $uploadfile_size, (int)$savedatum);
}

// Reads the uploads that wait for the confirmation of a system message.
function uddeIMloadPendingAttachments($ids, &$uploadfile_temppathname, &$uploadfile_original, &$uploadfile_id, &$uploadfile_size) {
	$uploadfile_temppathname = array();
	$uploadfile_original = array();
	$uploadfile_id = array();
	$uploadfile_size = array();
	foreach (Attachments::pending((array)$ids) as $row) {
		$uploadfile_temppathname[] = Attachments::path($row->tempname);
		$uploadfile_original[] = $row->filename;
		$uploadfile_id[] = $row->fileid;
		$uploadfile_size[] = $row->size;
	}
}

// Removes the markers of these uploads, the files stay.
function uddeIMpreSaveAttachmentsFinish($ids, $config) {
	Attachments::forgetPending((array)$ids);
}

function uddeIMunlinkTempfiles($uploadfile_temppathname, $config) {
	if (count($uploadfile_temppathname)>0) {
		foreach ($uploadfile_temppathname as $key => $row) {
			if (file_exists($uploadfile_temppathname[$key]))
				unlink($uploadfile_temppathname[$key]);
		}
	}
}

function uddeIMshowAttachments($box, $item_id, $messageid, $config) {
	$pathtosite = uddeIMgetPath('live_site');
	$task = ($box=="outbox") ? "downloadOutbox" : "downloadInbox";

	$files = array();
	foreach (Attachments::forMessage((int)$messageid) as $row) {
		$exists = Attachments::exists($row->tempname);
		$link = '';
		if ($exists) {
			// direct links only work for the standard folder inside the website, and a browser must not open a web page there
			if (!$config->unprotectdownloads || !Attachments::isStandardFolder() || Attachments::isDangerousType($row->tempname))
				$link = uddeIMsefRelToAbs("index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id."&messageid=".$row->mid."&fileid=".$row->id."&no_html=1");
			else
				$link = $pathtosite.Attachments::FOLDER."/".rawurlencode($row->tempname);
		}
		$files[] = array('name' => $row->filename, 'size' => uddeIMformatFilesize($row->size), 'link' => $link, 'deleted' => !$exists);
	}
	if (!$files)
		return;

	uddeIMattachmentAssets();
	echo uddeIMattachmentLayout('list', array(
		'files'    => $files,
		'icon'     => uddeIMimageUrl('disk.gif', $config),
		'download' => _UDDEIM_DOWNLOAD,
		'deleted'  => _UDDEIM_ATT_FILEDELETED,
	));
}

// Sends an attachment the user may download; otherwise the user goes to the mailbox and sees why.
function uddeIMdownloadAttachments($box, $userid, $item_id, $messageid, $fileid, $config) {
	$row = Attachments::forDownload((string)$box, (int)$userid, (int)$messageid, (int)$fileid);
	if (!$row || !Attachments::exists((string) $row->tempname))
		uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".(int)$item_id, $row ? _UDDEIM_ATT_FILENOTEXISTS : _UDDEIM_VIOLATION, '', 'warning');
	Attachments::send($row, uddeIMext2mime(pathinfo($row->filename, PATHINFO_EXTENSION)));
}

function uddeIMformatFilesize($bytes) {
	if ($bytes >= 1048576) {			// 1024^2
		$strbytes = sprintf("%1.1f", $bytes/1048576 )." "._UDDEADM_MBYTES;
	} else if ($bytes >= 1024) {		// 1024^1
		$strbytes = sprintf("%1.1f", $bytes/1024 )." "._UDDEADM_KBYTES;
	} else {
		$strbytes =  $bytes." "._UDDEADM_BYTES;
	}
	return $strbytes;
}

function uddeIMext2mime($ext) {
	$map = array(
		'3ds' => 'image/x-3ds',
		'BLEND' => 'application/x-blender',
		'C' => 'text/x-c++src',
		'CSSL' => 'text/css',
		'NSV' => 'video/x-nsv',
		'XM' => 'audio/x-mod',
		'Z' => 'application/x-compress',
		'a' => 'application/x-archive',
		'abw' => 'application/x-abiword',
		'abw.gz' => 'application/x-abiword',
		'ac3' => 'audio/ac3',
		'adb' => 'text/x-adasrc',
		'ads' => 'text/x-adasrc',
		'afm' => 'application/x-font-afm',
		'ag' => 'image/x-applix-graphics',
		'ai' => 'application/illustrator',
		'aif' => 'audio/x-aiff',
		'aifc' => 'audio/x-aiff',
		'aiff' => 'audio/x-aiff',
		'al' => 'application/x-perl',
		'arj' => 'application/x-arj',
		'as' => 'application/x-applix-spreadsheet',
		'asc' => 'text/plain',
		'asf' => 'video/x-ms-asf',
		'asp' => 'application/x-asp',
		'asx' => 'video/x-ms-asf',
		'au' => 'audio/basic',
		'avi' => 'video/x-msvideo',
		'aw' => 'application/x-applix-word',
		'bak' => 'application/x-trash',
		'bcpio' => 'application/x-bcpio',
		'bdf' => 'application/x-font-bdf',
		'bib' => 'text/x-bibtex',
		'bin' => 'application/octet-stream',
		'blend' => 'application/x-blender',
		'blender' => 'application/x-blender',
		'bmp' => 'image/bmp',
		'bz' => 'application/x-bzip',
		'bz2' => 'application/x-bzip',
		'c' => 'text/x-csrc',
		'c++' => 'text/x-c++src',
		'cc' => 'text/x-c++src',
		'cdf' => 'application/x-netcdf',
		'cdr' => 'application/vnd.corel-draw',
		'cer' => 'application/x-x509-ca-cert',
		'cert' => 'application/x-x509-ca-cert',
		'cgi' => 'application/x-cgi',
		'cgm' => 'image/cgm',
		'chrt' => 'application/x-kchart',
		'class' => 'application/x-java',
		'cls' => 'text/x-tex',
		'cpio' => 'application/x-cpio',
		'cpio.gz' => 'application/x-cpio-compressed',
		'cpp' => 'text/x-c++src',
		'cpt' => 'application/mac-compactpro',
		'crt' => 'application/x-x509-ca-cert',
		'cs' => 'text/x-csharp',
		'csh' => 'application/x-shellscript',
		'css' => 'text/css',
		'csv' => 'text/x-comma-separated-values',
		'cur' => 'image/x-win-bitmap',
		'cxx' => 'text/x-c++src',
		'dat' => 'video/mpeg',
		'dbf' => 'application/x-dbase',
		'dc' => 'application/x-dc-rom',
		'dcl' => 'text/x-dcl',
		'dcm' => 'image/x-dcm',
		'dcr' => 'application/x-director',
		'deb' => 'application/x-deb',
		'der' => 'application/x-x509-ca-cert',
		'desktop' => 'application/x-desktop',
		'dia' => 'application/x-dia-diagram',
		'diff' => 'text/x-patch',
		'dir' => 'application/x-director',
		'djv' => 'image/vnd.djvu',
		'djvu' => 'image/vnd.djvu',
		'dll' => 'application/octet-stream',
		'dms' => 'application/octet-stream',
		'doc' => 'application/msword',
		'dsl' => 'text/x-dsl',
		'dtd' => 'text/x-dtd',
		'dvi' => 'application/x-dvi',
		'dwg' => 'image/vnd.dwg',
		'dxf' => 'image/vnd.dxf',
		'dxr' => 'application/x-director',
		'egon' => 'application/x-egon',
		'el' => 'text/x-emacs-lisp',
		'eps' => 'image/x-eps',
		'epsf' => 'image/x-eps',
		'epsi' => 'image/x-eps',
		'etheme' => 'application/x-e-theme',
		'etx' => 'text/x-setext',
		'exe' => 'application/x-executable',
		'ez' => 'application/andrew-inset',
		'f' => 'text/x-fortran',
		'fig' => 'image/x-xfig',
		'fits' => 'image/x-fits',
		'flac' => 'audio/x-flac',
		'flc' => 'video/x-flic',
		'fli' => 'video/x-flic',
		'flw' => 'application/x-kivio',
		'fo' => 'text/x-xslfo',
		'g3' => 'image/fax-g3',
		'gb' => 'application/x-gameboy-rom',
		'gcrd' => 'text/x-vcard',
		'gen' => 'application/x-genesis-rom',
		'gg' => 'application/x-sms-rom',
		'gif' => 'image/gif',
		'glade' => 'application/x-glade',
		'gmo' => 'application/x-gettext-translation',
		'gnc' => 'application/x-gnucash',
		'gnucash' => 'application/x-gnucash',
		'gnumeric' => 'application/x-gnumeric',
		'gra' => 'application/x-graphite',
		'gsf' => 'application/x-font-type1',
		'gtar' => 'application/x-gtar',
		'gz' => 'application/x-gzip',
		'h' => 'text/x-chdr',
		'h++' => 'text/x-chdr',
		'hdf' => 'application/x-hdf',
		'hh' => 'text/x-c++hdr',
		'hp' => 'text/x-chdr',
		'hpgl' => 'application/vnd.hp-hpgl',
		'hqx' => 'application/mac-binhex40',
		'hs' => 'text/x-haskell',
		'htm' => 'text/html',
		'html' => 'text/html',
		'icb' => 'image/x-icb',
		'ice' => 'x-conference/x-cooltalk',
		'ico' => 'image/x-ico',
		'ics' => 'text/calendar',
		'idl' => 'text/x-idl',
		'ief' => 'image/ief',
		'ifb' => 'text/calendar',
		'iff' => 'image/x-iff',
		'iges' => 'model/iges',
		'igs' => 'model/iges',
		'ilbm' => 'image/x-ilbm',
		'iso' => 'application/x-cd-image',
		'it' => 'audio/x-it',
		'jar' => 'application/x-jar',
		'java' => 'text/x-java',
		'jng' => 'image/x-jng',
		'jp2' => 'image/jpeg2000',
		'jpg' => 'image/jpeg',
		'jpe' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'jpr' => 'application/x-jbuilder-project',
		'jpx' => 'application/x-jbuilder-project',
		'js' => 'application/x-javascript',
		'kar' => 'audio/midi',
		'karbon' => 'application/x-karbon',
		'kdelnk' => 'application/x-desktop',
		'kfo' => 'application/x-kformula',
		'kil' => 'application/x-killustrator',
		'kon' => 'application/x-kontour',
		'kpm' => 'application/x-kpovmodeler',
		'kpr' => 'application/x-kpresenter',
		'kpt' => 'application/x-kpresenter',
		'kra' => 'application/x-krita',
		'ksp' => 'application/x-kspread',
		'kud' => 'application/x-kugar',
		'kwd' => 'application/x-kword',
		'kwt' => 'application/x-kword',
		'la' => 'application/x-shared-library-la',
		'latex' => 'application/x-latex',
		'lha' => 'application/x-lha',
		'lhs' => 'text/x-literate-haskell',
		'lhz' => 'application/x-lhz',
		'log' => 'text/x-log',
		'ltx' => 'text/x-tex',
		'lwo' => 'image/x-lwo',
		'lwob' => 'image/x-lwo',
		'lws' => 'image/x-lws',
		'lyx' => 'application/x-lyx',
		'lzh' => 'application/x-lha',
		'lzo' => 'application/x-lzop',
		'm' => 'text/x-objcsrc',
		'm15' => 'audio/x-mod',
		'm3u' => 'audio/x-mpegurl',
		'man' => 'application/x-troff-man',
		'md' => 'application/x-genesis-rom',
		'me' => 'text/x-troff-me',
		'mesh' => 'model/mesh',
		'mgp' => 'application/x-magicpoint',
		'mid' => 'audio/midi',
		'midi' => 'audio/midi',
		'mif' => 'application/x-mif',
		'mkv' => 'application/x-matroska',
		'mm' => 'text/x-troff-mm',
		'mml' => 'text/mathml',
		'mng' => 'video/x-mng',
		'moc' => 'text/x-moc',
		'mod' => 'audio/x-mod',
		'moov' => 'video/quicktime',
		'mov' => 'video/quicktime',
		'movie' => 'video/x-sgi-movie',
		'mp2' => 'video/mpeg',
		'mp3' => 'audio/x-mp3',
		'mpe' => 'video/mpeg',
		'mpeg' => 'video/mpeg',
		'mpg' => 'video/mpeg',
		'mpga' => 'audio/mpeg',
		'ms' => 'text/x-troff-ms',
		'msh' => 'model/mesh',
		'msod' => 'image/x-msod',
		'msx' => 'application/x-msx-rom',
		'mtm' => 'audio/x-mod',
		'mxu' => 'video/vnd.mpegurl',
		'n64' => 'application/x-n64-rom',
		'nc' => 'application/x-netcdf',
		'nes' => 'application/x-nes-rom',
		'nsv' => 'video/x-nsv',
		'o' => 'application/x-object',
		'obj' => 'application/x-tgif',
		'oda' => 'application/oda',
		'odb' => 'application/vnd.oasis.opendocument.database',
		'odc' => 'application/vnd.oasis.opendocument.chart',
		'odf' => 'application/vnd.oasis.opendocument.formula',
		'odg' => 'application/vnd.oasis.opendocument.graphics',
		'odi' => 'application/vnd.oasis.opendocument.image',
		'odm' => 'application/vnd.oasis.opendocument.text-master',
		'odp' => 'application/vnd.oasis.opendocument.presentation',
		'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
		'odt' => 'application/vnd.oasis.opendocument.text',
		'ogg' => 'application/ogg',
		'old' => 'application/x-trash',
		'oleo' => 'application/x-oleo',
		'otg' => 'application/vnd.oasis.opendocument.graphics-template',
		'oth' => 'application/vnd.oasis.opendocument.text-web',
		'otp' => 'application/vnd.oasis.opendocument.presentation-template',
		'ots' => 'application/vnd.oasis.opendocument.spreadsheet-template',
		'ott' => 'application/vnd.oasis.opendocument.text-template',
		'p' => 'text/x-pascal',
		'p12' => 'application/x-pkcs12',
		'p7s' => 'application/pkcs7-signature',
		'pas' => 'text/x-pascal',
		'patch' => 'text/x-patch',
		'pbm' => 'image/x-portable-bitmap',
		'pcd' => 'image/x-photo-cd',
		'pcf' => 'application/x-font-pcf',
		'pcf.Z' => 'application/x-font-type1',
		'pcl' => 'application/vnd.hp-pcl',
		'pdb' => 'application/vnd.palm',
		'pdf' => 'application/pdf',
		'pem' => 'application/x-x509-ca-cert',
		'perl' => 'application/x-perl',
		'pfa' => 'application/x-font-type1',
		'pfb' => 'application/x-font-type1',
		'pfx' => 'application/x-pkcs12',
		'pgm' => 'image/x-portable-graymap',
		'pgn' => 'application/x-chess-pgn',
		'pgp' => 'application/pgp',
		'php' => 'application/x-php',
		'php3' => 'application/x-php',
		'php4' => 'application/x-php',
		'pict' => 'image/x-pict',
		'pict1' => 'image/x-pict',
		'pict2' => 'image/x-pict',
		'pl' => 'application/x-perl',
		'pls' => 'audio/x-scpls',
		'pm' => 'application/x-perl',
		'png' => 'image/png',
		'pnm' => 'image/x-portable-anymap',
		'po' => 'text/x-gettext-translation',
		'pot' => 'application/vnd.ms-powerpoint',
		'ppm' => 'image/x-portable-pixmap',
		'pps' => 'application/vnd.ms-powerpoint',
		'ppt' => 'application/vnd.ms-powerpoint',
		'ppz' => 'application/vnd.ms-powerpoint',
		'ps' => 'application/postscript',
		'ps.gz' => 'application/x-gzpostscript',
		'psd' => 'image/x-psd',
		'psf' => 'application/x-font-linux-psf',
		'psid' => 'audio/prs.sid',
		'pw' => 'application/x-pw',
		'py' => 'application/x-python',
		'pyc' => 'application/x-python-bytecode',
		'pyo' => 'application/x-python-bytecode',
		'qif' => 'application/x-qw',
		'qt' => 'video/quicktime',
		'qtvr' => 'video/quicktime',
		'ra' => 'audio/x-pn-realaudio',
		'ram' => 'audio/x-pn-realaudio',
		'rar' => 'application/x-rar',
		'ras' => 'image/x-cmu-raster',
		'rdf' => 'text/rdf',
		'rej' => 'application/x-reject',
		'rgb' => 'image/x-rgb',
		'rle' => 'image/rle',
		'rm' => 'audio/x-pn-realaudio',
		'roff' => 'application/x-troff',
		'rpm' => 'application/x-rpm',
		'rss' => 'text/rss',
		'rtf' => 'application/rtf',
		'rtx' => 'text/richtext',
		's3m' => 'audio/x-s3m',
		'sam' => 'application/x-amipro',
		'scm' => 'text/x-scheme',
		'sda' => 'application/vnd.stardivision.draw',
		'sdc' => 'application/vnd.stardivision.calc',
		'sdd' => 'application/vnd.stardivision.impress',
		'sdp' => 'application/vnd.stardivision.impress',
		'sds' => 'application/vnd.stardivision.chart',
		'sdw' => 'application/vnd.stardivision.writer',
		'sgi' => 'image/x-sgi',
		'sgl' => 'application/vnd.stardivision.writer',
		'sgm' => 'text/sgml',
		'sgml' => 'text/sgml',
		'sh' => 'application/x-shellscript',
		'shar' => 'application/x-shar',
		'shtml' => 'text/html',
		'siag' => 'application/x-siag',
		'sid' => 'audio/prs.sid',
		'sik' => 'application/x-trash',
		'silo' => 'model/mesh',
		'sit' => 'application/x-stuffit',
		'skd' => 'application/x-koan',
		'skm' => 'application/x-koan',
		'skp' => 'application/x-koan',
		'skt' => 'application/x-koan',
		'slk' => 'text/spreadsheet',
		'smd' => 'application/vnd.stardivision.mail',
		'smf' => 'application/vnd.stardivision.math',
		'smi' => 'application/smil',
		'smil' => 'application/smil',
		'sml' => 'application/smil',
		'sms' => 'application/x-sms-rom',
		'snd' => 'audio/basic',
		'so' => 'application/x-sharedlib',
		'spd' => 'application/x-font-speedo',
		'spl' => 'application/x-futuresplash',
		'sql' => 'text/x-sql',
		'src' => 'application/x-wais-source',
		'stc' => 'application/vnd.sun.xml.calc.template',
		'std' => 'application/vnd.sun.xml.draw.template',
		'sti' => 'application/vnd.sun.xml.impress.template',
		'stm' => 'audio/x-stm',
		'stw' => 'application/vnd.sun.xml.writer.template',
		'sty' => 'text/x-tex',
		'sun' => 'image/x-sun-raster',
		'sv4cpio' => 'application/x-sv4cpio',
		'sv4crc' => 'application/x-sv4crc',
		'svg' => 'image/svg+xml',
		'swf' => 'application/x-shockwave-flash',
		'sxc' => 'application/vnd.sun.xml.calc',
		'sxd' => 'application/vnd.sun.xml.draw',
		'sxg' => 'application/vnd.sun.xml.writer.global',
		'sxi' => 'application/vnd.sun.xml.impress',
		'sxm' => 'application/vnd.sun.xml.math',
		'sxw' => 'application/vnd.sun.xml.writer',
		'sylk' => 'text/spreadsheet',
		't' => 'application/x-troff',
		'tar' => 'application/x-tar',
		'tar.Z' => 'application/x-tarz',
		'tar.bz' => 'application/x-bzip-compressed-tar',
		'tar.bz2' => 'application/x-bzip-compressed-tar',
		'tar.gz' => 'application/x-compressed-tar',
		'tar.lzo' => 'application/x-tzo',
		'tcl' => 'text/x-tcl',
		'tex' => 'text/x-tex',
		'texi' => 'text/x-texinfo',
		'texinfo' => 'text/x-texinfo',
		'tga' => 'image/x-tga',
		'tgz' => 'application/x-compressed-tar',
		'theme' => 'application/x-theme',
		'tif' => 'image/tiff',
		'tiff' => 'image/tiff',
		'tk' => 'text/x-tcl',
		'torrent' => 'application/x-bittorrent',
		'tr' => 'application/x-troff',
		'ts' => 'application/x-linguist',
		'tsv' => 'text/tab-separated-values',
		'ttf' => 'application/x-font-ttf',
		'txt' => 'text/plain',
		'tzo' => 'application/x-tzo',
		'ui' => 'application/x-designer',
		'uil' => 'text/x-uil',
		'ult' => 'audio/x-mod',
		'uni' => 'audio/x-mod',
		'uri' => 'text/x-uri',
		'url' => 'text/x-uri',
		'ustar' => 'application/x-ustar',
		'vcd' => 'application/x-cdlink',
		'vcf' => 'text/x-vcalendar',
		'vcs' => 'text/x-vcalendar',
		'vct' => 'text/x-vcard',
		'vfb' => 'text/calendar',
		'vob' => 'video/mpeg',
		'voc' => 'audio/x-voc',
		'vor' => 'application/vnd.stardivision.writer',
		'vrml' => 'model/vrml',
		'vsd' => 'application/vnd.visio',
		'wav' => 'audio/x-wav',
		'wax' => 'audio/x-ms-wax',
		'wb1' => 'application/x-quattropro',
		'wb2' => 'application/x-quattropro',
		'wb3' => 'application/x-quattropro',
		'wbmp' => 'image/vnd.wap.wbmp',
		'wbxml' => 'application/vnd.wap.wbxml',
		'wk1' => 'application/vnd.lotus-1-2-3',
		'wk3' => 'application/vnd.lotus-1-2-3',
		'wk4' => 'application/vnd.lotus-1-2-3',
		'wks' => 'application/vnd.lotus-1-2-3',
		'wm' => 'video/x-ms-wm',
		'wma' => 'audio/x-ms-wma',
		'wmd' => 'application/x-ms-wmd',
		'wmf' => 'image/x-wmf',
		'wml' => 'text/vnd.wap.wml',
		'wmlc' => 'application/vnd.wap.wmlc',
		'wmls' => 'text/vnd.wap.wmlscript',
		'wmlsc' => 'application/vnd.wap.wmlscriptc',
		'wmv' => 'video/x-ms-wmv',
		'wmx' => 'video/x-ms-wmx',
		'wmz' => 'application/x-ms-wmz',
		'wpd' => 'application/wordperfect',
		'wpg' => 'application/x-wpg',
		'wri' => 'application/x-mswrite',
		'wrl' => 'model/vrml',
		'wvx' => 'video/x-ms-wvx',
		'xac' => 'application/x-gnucash',
		'xbel' => 'application/x-xbel',
		'xbm' => 'image/x-xbitmap',
		'xcf' => 'image/x-xcf',
		'xcf.bz2' => 'image/x-compressed-xcf',
		'xcf.gz' => 'image/x-compressed-xcf',
		'xht' => 'application/xhtml+xml',
		'xhtml' => 'application/xhtml+xml',
		'xi' => 'audio/x-xi',
		'xls' => 'application/vnd.ms-excel',
		'xla' => 'application/vnd.ms-excel',
		'xlc' => 'application/vnd.ms-excel',
		'xld' => 'application/vnd.ms-excel',
		'xll' => 'application/vnd.ms-excel',
		'xlm' => 'application/vnd.ms-excel',
		'xlt' => 'application/vnd.ms-excel',
		'xlw' => 'application/vnd.ms-excel',
		'xm' => 'audio/x-xm',
		'xml' => 'text/xml',
		'xpm' => 'image/x-xpixmap',
		'xsl' => 'text/x-xslt',
		'xslfo' => 'text/x-xslfo',
		'xslt' => 'text/x-xslt',
		'xwd' => 'image/x-xwindowdump',
		'xyz' => 'chemical/x-xyz',
		'zabw' => 'application/x-abiword',
		'zip' => 'application/zip',
		'zoo' => 'application/x-zoo',
		'123' => 'application/vnd.lotus-1-2-3',
		'669' => 'audio/x-mod'
    );
	if (isset($map[$ext])) {
		return $map[$ext];
	}
	$ext = strtolower($ext);
	if (isset($map[$ext])) {
		return $map[$ext];
	}
	// return 'x-extension/' . $ext;
	// return 'application/octet-stream';
	return 'application/force-download';
}
