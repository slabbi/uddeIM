<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, install script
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

// No direct access to this file
defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Version;

class com_uddeimInstallerScript extends \stdClass
{
    private const OLD_LANGUAGE_FILES = ['english.php', 'dutch.php', 'french.php', 'german.php', 'germanf.php', 'new_defines_v5+.php', 'other-translations-readme.txt'];
    private const OLD_RECAPTCHA_FILES = ['ReCaptcha', 'Response', 'RequestMethod/CurlPost', 'RequestMethod/Post', 'RequestMethod/SocketPost'];

    public $release;
    public $minimum_joomla_release;
    private string $configMode = '';
    private array $configValues = [];

    private string $stageDigest = '';
    private string $policyFile = '';
    private array $convertedValues = [];

    // Historical values the native settings form cannot show are converted once (issue #241).
    private function convertLegacyValues(ConfigInstallStorage $storage): void {
        $policy = json_decode((string) file_get_contents($this->policyFile), true, 512, JSON_THROW_ON_ERROR);
        $this->convertedValues = $storage->convertLegacyValues($policy);
    }

    private function storage(): ConfigInstallStorage {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        return new ConfigInstallStorage($db, new DatabaseConfigReader($db, new UddeimConfigDefaults()));
    }

    private function refuse(string $message = 'COM_UDDEIM_CONFIG_INSTALL_STOPPED'): bool {
        Factory::getApplication()->enqueueMessage(Text::_($message), 'warning');
        return false;
    }

    // A typed table alone does not prove that the installed component uses it.
    // Compare the installed entry point with the supported database reader syntax,
    // not the entire package or a particular release hash. Never execute either file.
    private function isDatabaseEntryPoint(string $file, string $expected): bool {
        if (!is_file($file) || is_link($file) || !is_readable($file) || filesize($file) > 1048576) return false;
        $actual = file_get_contents($file);
        $reference = file_get_contents($expected);
        if (!is_string($actual) || !is_string($reference)) return false;
        $syntax = static function (string $code): array {
            $tokens = array_values(array_filter(token_get_all($code, TOKEN_PARSE), static fn($t) => !is_array($t) || !in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
            return array_map(static fn($t) => is_array($t) ? [$t[0], $t[0] === T_OPEN_TAG ? trim($t[1]) : $t[1]] : $t, $tokens);
        };
        try { return $syntax($actual) === $syntax($reference); }
        catch (\ParseError $e) { return false; }
    }

    // Existing supported schemas can be upgraded online; conversion is explicit maintenance.
    private function inspectUnicodeUpgrade(): bool {
        try {
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            UddeimUnicodeSchemaMigration::inspect($db);
            return true;
        } catch (\Throwable $e) {
            // Which table or column it is. Other errors may contain database details.
            if ($e instanceof \DomainException) Factory::getApplication()->enqueueMessage('uddeIM: '.$e->getMessage(), 'warning');
            return $this->refuse('COM_UDDEIM_UNICODE_REVIEW');
        }
    }

    private function verifyUnicodeReady(): bool {
        try {
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            $plan = UddeimUnicodeSchemaMigration::inspect($db);
            if (!$plan || $this->configMode !== 'fresh') return true;
        } catch (\Throwable $e) { /* Do not display database details. */ }
        return $this->refuse('COM_UDDEIM_UNICODE_REVIEW');
    }

    function install($parent) {
        if (!$this->verifyUnicodeReady()) return false;
        try {
            if ($this->configMode === 'retained') {
                $storage = $this->storage();
                $storage->upgradePublished();
                $this->convertLegacyValues($storage);
            } elseif (in_array($this->configMode, ['migration', 'defaults'], true)) {
                $storage = $this->storage();
                $storage->resumeStagedMigration($this->configValues, $this->stageDigest);
                $this->convertLegacyValues($storage);
            } elseif ($this->configMode === 'fresh') {
                uddeIM_com_install($this->storage());
            } else return $this->refuse();
            return true;
        } catch (\Throwable $e) { return $this->refuse(); }
    }

    function uninstall($parent) {
        echo '<p>' . Text::_('COM_UDDEIM_UNINSTALL_TEXT') . '</p>';
        // Match the existing uninstall policy: do not drop uddeIM data tables.
        return true;
    }

    function update($parent) {
        if (!$this->verifyUnicodeReady()) return false;
        try {
            $storage = $this->storage();
            if ($this->configMode === 'migration') {
                // The old settings were already stored before Joomla replaced any files.
                $storage->resumeStagedMigration($this->configValues, $this->stageDigest);
            } elseif (in_array($this->configMode, ['update', 'recover'], true)) {
                $storage->upgradePublished();
            } else return $this->refuse();
            $this->convertLegacyValues($storage);
            return true;
        } catch (\Throwable $e) { return $this->refuse(); }
    }

    function preflight($type, $parent) {
        if (!$this->checkInstallation($type, $parent)) return false;
        if ($type === 'update') $this->keepAddedTranslations();
        return true;
    }

    // The first installation stopped after Joomla had copied the files, but before the settings were stored.
    // Only when there is nothing to lose: no settings, no messages and no settings file of an older version.
    private function isUnfinishedInstallation(\Joomla\Database\DatabaseInterface $db, string $file, string $entryPoint): bool {
        if (!is_dir(dirname($file)) || is_link($file)) return false;
        if (file_exists($file) && !$this->isDatabaseEntryPoint($file, $entryPoint)) return false;
        $prefix = $db->getPrefix();
        $tables = $db->getTableList();
        foreach (['uddeim_config', 'uddeim_config_backups', 'uddeim_config_legacy'] as $name) {
            if (in_array($prefix.$name, $tables, true)) return false;
        }
        foreach (['uddeim', 'uddeim_blocks', 'uddeim_emn', 'uddeim_userlists', 'uddeim_spam', 'uddeim_attachments', 'uddeim_guests'] as $name) {
            if (in_array($prefix.$name, $tables, true) && $db->setQuery('SELECT COUNT(*) FROM '.$db->quoteName('#__'.$name))->loadResult()) return false;
        }
        return true;
    }

    private function checkInstallation($type, $parent) {
        // Uninstall must not depend on a working configuration reader.
        if ($type === 'uninstall') return true;
        $ver = new Version();
        $this->release = $parent->getManifest()->version;
        $this->minimum_joomla_release = $parent->getManifest()->attributes()->version;
        if (version_compare($ver->getShortVersion(), $this->minimum_joomla_release, 'lt')) {
            Factory::getApplication()->enqueueMessage('Cannot install uddeIM in a Joomla release prior to '.$this->minimum_joomla_release, 'warning');
            return false;
        }
        try {
            $source = $parent->getParent()->getPath('source') . '/admin/';
            foreach (['ConfigDefaults','DatabaseConfigReader','ConfigInstallState','ConfigLiteralImport','ConfigInstallStorage','ConfigValueNormalizer','UnicodeSchemaMigration'] as $name) require_once $source.$name.'.php';
            $this->policyFile = $source.'ConfigFieldPolicy.json';
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            $state = ConfigInstallState::inspect($db)['state'];
            $file = JPATH_ADMINISTRATOR.'/components/com_uddeim/config.class.php';
            if ($this->isUnfinishedInstallation($db, $file, $source.'config.class.php')) {
                try { UddeimUnicodeSchemaMigration::assertConnection($db); }
                catch (\Throwable $e) { return $this->refuse('COM_UDDEIM_UNICODE_REVIEW'); }
                foreach (['uddeim_config_stage', 'uddeim_config_backups_stage'] as $name) {
                    $db->setQuery('DROP TABLE IF EXISTS '.$db->quoteName('#__'.$name))->execute();
                }
                // Joomla sees the files and calls it an update, but the tables are only made by an installation.
                $parent->setRoute('install');
                $this->configMode = 'fresh';
                return true;
            }
            if ($type === 'install' && $state === 'empty_schema' && !file_exists($file)) {
                foreach ($db->getTableList() as $table) {
                    if ($table === $db->getPrefix().'uddeim' || str_starts_with($table, $db->getPrefix().'uddeim_')) return $this->refuse();
                }
                try { UddeimUnicodeSchemaMigration::assertConnection($db); }
                catch (\Throwable $e) { return $this->refuse('COM_UDDEIM_UNICODE_REVIEW'); }
                $this->configMode = 'fresh';
                return true;
            }
            if ($type === 'install' && in_array($state, ['database_shape', 'legacy_shape'], true) && !file_exists($file) && !is_link($file)) {
                // A normal uninstall leaves data behind. Require the complete original data-table set.
                $tables = $db->getTableList();
                foreach (['uddeim','uddeim_blocks','uddeim_emn','uddeim_userlists','uddeim_spam','uddeim_attachments'] as $name) {
                    if (!in_array($db->getPrefix().$name, $tables, true)) return $this->refuse();
                }
                $registered = $db->setQuery('SELECT COUNT(*) FROM #__extensions WHERE type='.$db->quote('component').' AND element='.$db->quote('com_uddeim'))->loadResult();
                if ((int)$registered !== 0) return $this->refuse();
                if ($state === 'legacy_shape') {
                    // uddeIM 5.6.3 and older kept the settings in a file that uninstalling removed.
                    // Use the copy in the database, or the defaults when no copy was saved.
                    $rows = $db->setQuery('SELECT varname,value FROM #__uddeim_config ORDER BY varname')->loadAssocList('varname','value');
                    $this->configValues = $rows !== []
                        ? (new DatabaseConfigReader($db, new UddeimConfigDefaults()))->importLegacy($rows)
                        : UddeimConfigDefaults::persistedDefaults();
                    if (!$this->inspectUnicodeUpgrade()) return false;
                    $storage = $this->storage();
                    $storage->stage('migration', $this->configValues);
                    $this->stageDigest = $storage->reviewStagedMigration($this->configValues);
                    $this->configMode = $rows !== [] ? 'migration' : 'defaults';
                    return true;
                }
                $this->storage()->validatePublished(true,true);
                if (!$this->inspectUnicodeUpgrade()) return false;
                $this->configMode = 'retained';
                return true;
            }
            if ($type !== 'update' || version_compare((string)$this->release, (string)$this->getParam('version'), 'lt')) return $this->refuse();
            if ($state === 'database_shape') {
                // A fully versioned and validated database is authoritative. Never import
                // settings from a secondary historical file when returning to this format.
                $backup = dirname($file).'/config.class_bak.php';
                if (is_link(dirname($file)) || is_link($file) || is_link($backup)
                    || (file_exists($file) && (!is_file($file) || !is_readable($file)))
                    || (file_exists($backup) && !is_file($backup))) {
                    return $this->refuse('COM_UDDEIM_CONFIG_INSTALL_CONFLICT');
                }
                $recover = !$this->isDatabaseEntryPoint($file, $source.'config.class.php');
                if ($recover && !(!file_exists($file)
                    && $this->isDatabaseEntryPoint($backup, $source.'config.class.php'))) {
                    // Without a recognised reader, require the complete persisted version
                    // contract; unversioned or partially migrated storage is not sufficient.
                    $this->storage()->validatePublished(true);
                } else {
                    $this->storage()->validatePublished(true,true);
                }
                if (!$this->inspectUnicodeUpgrade()) return false;
                $this->configMode = $recover ? 'recover' : 'update';
                return true;
            }
            if (!in_array($state, ['legacy_shape', 'hold_staging'], true) || !is_file($file) || is_link($file)) return $this->refuse();
            $raw = file_get_contents($file);
            if (!is_string($raw)) return $this->refuse();
            $reader = new DatabaseConfigReader($db, new UddeimConfigDefaults());
            if ($state === 'hold_staging' && $this->isDatabaseEntryPoint($file, $source.'config.class.php')) {
                // An earlier attempt stopped after Joomla had replaced the settings file.
                // Use the staged settings; the review below compares them with their snapshot.
                $staged = $db->setQuery('SELECT payload FROM #__uddeim_config_stage WHERE id=1')->loadResult();
                $this->configValues = $reader->validate(json_decode((string) $staged, true, 512, JSON_THROW_ON_ERROR));
            } else {
                $this->configValues = ConfigLiteralImport::parse($raw, $reader);
            }
            // Stage and verify the full active settings and historical backup BEFORE file copy.
            // On interruption the stages remain; do not silently select a recovery file or reset.
            $storage = $this->storage();
            if ($state === 'hold_staging') {
                $storage->reviewStagedMigration($this->configValues);
            } else {
                // Validate a legacy configuration backup before any Unicode DDL.
                $rows = $db->setQuery('SELECT varname,value FROM #__uddeim_config ORDER BY varname')->loadAssocList('varname','value');
                if ($rows !== []) $reader->importLegacy($rows);
            }
            if (!$this->inspectUnicodeUpgrade()) return false;
            if ($state === 'legacy_shape') {
                $storage->stage('migration', $this->configValues);
            }
            // Retry only when the complete staged rows agree with the settings above.
            // Partial stages are refused.
            $this->stageDigest = $storage->reviewStagedMigration($this->configValues);
            $this->configMode = 'migration';
            return true;
        } catch (\Throwable $e) { return $this->refuse(); }
    }

    function postflight($type, $parent) {
        if ($type === 'uninstall') return true;
        $this->removeOldLanguageFiles();
        $this->removeOldReCaptchaFiles();
        try {
            $this->storage()->validatePublished();
            // Joomla reads the address of the Help button in the options from this parameter.
            $this->setParams(['helpURL' => 'components/com_uddeim/help/{keyref}.html']);
            $this->setDefaultAccess();
            $this->addNewColumns();
            $this->replaceSlowIndexes();
            $this->rememberOldKey();
            $this->makeSettingsUnique();
            if ($type === 'update' && function_exists('opcache_reset')) opcache_reset();
            $message = match ($this->configMode) {
                'migration' => 'COM_UDDEIM_CONFIG_INSTALL_MIGRATED',
                'recover' => 'COM_UDDEIM_CONFIG_INSTALL_RECOVERED',
                'update', 'retained' => 'COM_UDDEIM_CONFIG_INSTALL_PRESERVED',
                'fresh', 'defaults' => 'COM_UDDEIM_CONFIG_INSTALL_FRESH',
                default => throw new \DomainException('Unknown configuration installation mode.'),
            };
            echo '<p>' . Text::_($message) . '</p>';
            if ($this->convertedValues !== []) {
                Factory::getApplication()->enqueueMessage(Text::sprintf('COM_UDDEIM_CONFIG_INSTALL_CONVERTED', count($this->convertedValues), UddeimConfigValueNormalizer::describe($this->convertedValues)), 'notice');
            }
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            if (UddeimUnicodeSchemaMigration::inspect($db)) {
                Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_PENDING'), 'warning');
            }
            $this->reportOldCommunityBuilderPlugins();
            return true;
        } catch (\Throwable $e) { return $this->refuse(); }
    }

    // The Community Builder plugins are not in the package, so they stay behind when uddeIM is updated.
    private function reportOldCommunityBuilderPlugins(): void {
        try {
            // Joomla does not know the classes of a component that was installed in this request yet.
            \JLoader::registerNamespace('Uddeim\\Component\\Uddeim\\Administrator', JPATH_ADMINISTRATOR.'/components/com_uddeim/src');
            $warning = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
                ->createModel('Modules', 'Administrator', ['ignore_request' => true])->getCommunityBuilderWarning((string) $this->release);
            if ($warning !== '') Factory::getApplication()->enqueueMessage($warning, 'warning');
        } catch (\Throwable $e) { /* Not needed to install uddeIM. The settings page checks it too. */ }
    }

    // Until 5.6.3 the texts were in PHP files in language.utf8. Joomla removes that folder during the update,
    // so first move translations that a site added itself. uddeIMloadLanguage() still reads them.
    private function keepAddedTranslations(): void {
        $folder = JPATH_ADMINISTRATOR.'/components/com_uddeim/';
        foreach (glob($folder.'language.utf8/*.php') ?: [] as $file) {
            if (!in_array(basename($file), self::OLD_LANGUAGE_FILES, true) && is_dir($folder.'language')) copy($file, $folder.'language/'.basename($file));
        }
    }

    private function removeOldLanguageFiles(): void {
        // english.php stays: it loads the texts for modules and plugins of older versions.
        foreach (array_diff(self::OLD_LANGUAGE_FILES, ['english.php']) as $name) {
            $file = JPATH_ADMINISTRATOR.'/components/com_uddeim/language/'.$name;
            if (is_file($file)) unlink($file);
        }
    }

    // Joomla does not remove files from a folder that is still in the package. uddeIM never loaded these files.
    private function removeOldReCaptchaFiles(): void {
        foreach (self::OLD_RECAPTCHA_FILES as $name) {
            $file = JPATH_SITE.'/components/com_uddeim/ReCaptcha/'.$name;
            if (is_file($file)) unlink($file);
        }
    }

    // Messages stored before the settings were replaced stay readable. The key can also be entered in the settings.
    private function rememberOldKey(): void {
        $file = JPATH_ADMINISTRATOR.'/components/com_uddeim/config.class_bak.php';
        try {
            if (is_file($file) && !is_link($file) && filesize($file) <= 1048576) $this->storage()->rememberFileKey((string) file_get_contents($file));
        } catch (\Throwable $e) { /* Not needed to install uddeIM. */ }
    }

    // As in Joomla's own components, the group Administrator (7) gets full access.
    // Only when uddeIM has no permissions of its own: "Allowed" and "Denied" set by a site stay.
    private function setDefaultAccess(): void {
        try {
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            $where = ' WHERE name = ' . $db->quote('com_uddeim');
            $rules = json_decode((string) $db->setQuery('SELECT rules FROM #__assets' . $where)->loadResult(), true);
            if ($rules !== [] || !$db->setQuery('SELECT COUNT(*) FROM #__usergroups WHERE id = 7')->loadResult()) return;
            // Not when the site took access to the administrator pages away from this group.
            if (!\Joomla\CMS\Access\Access::checkGroup(7, 'core.manage', 'com_uddeim')) return;
            $db->setQuery('UPDATE #__assets SET rules = ' . $db->quote('{"core.admin":{"7":1}}') . $where)->execute();
        } catch (\Throwable $e) { /* Access can also be set in the options of uddeIM. */ }
    }

    // The SQL files of an update add these columns. A table that was kept after uninstalling an older version still needs them.
    private function addNewColumns(): void {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $columns = [
            '#__uddeim' => ['toreaddate' => 'int(11) NOT NULL DEFAULT 0', 'origin' => "varchar(30) NOT NULL DEFAULT ''"],
            '#__uddeim_spam' => ['reason' => "varchar(100) NOT NULL DEFAULT ''", 'status' => 'tinyint unsigned NOT NULL DEFAULT 0', 'changed' => 'int unsigned NOT NULL DEFAULT 0', 'changedby' => 'int unsigned NOT NULL DEFAULT 0', 'signals' => 'tinyint unsigned NOT NULL DEFAULT 0'],
            '#__uddeim_emn' => ['forumnotices' => 'int(1) NOT NULL DEFAULT 1', 'forumnoticesoff' => "varchar(255) NOT NULL DEFAULT ''", 'sentday' => 'int(11) NOT NULL DEFAULT 0', 'daycount' => 'int(11) NOT NULL DEFAULT 0'],
        ];
        foreach ($columns as $table => $names) {
            $present = $db->getTableColumns($table);
            foreach ($names as $name => $type) {
                if (!isset($present[$name])) {
                    $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD COLUMN ' . $db->quoteName($name) . ' ' . $type)->execute();
                }
            }
        }
    }

    // The indexes systemflag and delayed have the same value for almost every message. With InnoDB the database combined
    // them with the index of the user, and read most of the index for every page. Not every old table has them.
    private function replaceSlowIndexes(): void {
        try {
            $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
            $table = $db->quoteName('#__uddeim');
            $present = array_column($db->setQuery('SHOW INDEX FROM ' . $table)->loadAssocList(), 'Key_name');
            $changes = [];
            foreach (array_intersect(['systemflag', 'delayed'], $present) as $name) $changes[] = 'DROP INDEX ' . $db->quoteName($name);
            if (!in_array('delayed_datum', $present, true)) $changes[] = 'ADD INDEX ' . $db->quoteName('delayed_datum') . ' (' . $db->quoteName('delayed') . ',' . $db->quoteName('datum') . ')';
            if ($changes) $db->setQuery('ALTER TABLE ' . $table . ' ' . implode(', ', $changes))->execute();
        } catch (\Throwable $e) { /* uddeIM also works with the old indexes. */ }
    }

    // One row of settings per user. Double rows of older versions are merged first.
    private function makeSettingsUnique(): void {
        try {
            require_once JPATH_ADMINISTRATOR.'/components/com_uddeim/src/Helper/SettingsRows.php';
            \Uddeim\Component\Uddeim\Administrator\Helper\SettingsRows::makeUnique(Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        } catch (\Throwable $e) { /* uddeIM also works without the unique index. */ }
    }

	function getParam( $name ) {
		$db = Factory::getContainer()->get('DatabaseDriver');
		$db->setQuery('SELECT manifest_cache FROM `#__extensions` WHERE name = "uddeim"');
		$manifest = json_decode( $db->loadResult(), true );
		return $manifest[ $name ];
	}
	
	function setParams($param_array) {
		if ( count($param_array) > 0 ) {
			// read the existing component value(s)
			$db = Factory::getContainer()->get('DatabaseDriver');
			$db->setQuery('SELECT params FROM `#__extensions` WHERE name = "uddeim"');
			$params = json_decode( $db->loadResult(), true );
			// add the new variable(s) to the existing one(s)
			foreach ( $param_array as $name => $value ) {
				$params[ (string) $name ] = (string) $value;
			}
			// store the combined new and existing values back as a JSON string
			$paramsString = json_encode( $params );
			$db->setQuery('UPDATE `#__extensions` SET params = ' .
				$db->quote( $paramsString ) .
				' WHERE name = "uddeim"' );
				$db->execute();
		}
	}
}

function uddeIM_com_install(ConfigInstallStorage $storage) {
	$ver = new Version();

	require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');
	require_once(JPATH_SITE.'/administrator/components/com_uddeim/admin.uddeimlib50.php');
    $adminpath = uddeIMgetPath('absolute_path')."/administrator/components/com_uddeim/";

	// ConfigDefaults was loaded from the validated installer source in preflight.
	require_once($adminpath."admin.shared.php");

	$mosConfig_locale = uddeIMgetLocale();
	$mosConfig_sitename = uddeIMgetSitename();
	$mosConfig_lang = uddeIMgetLang();
	$database = uddeIMgetDatabase();
	$version = uddeIMgetVersion();
	$pathtoadmin = uddeIMgetPath('admin');
	$pathtouser  = uddeIMgetPath('user');
	$config = new UddeimConfigDefaults();

	// set initial values
	$config->cryptkey = 'uddeIMOpensslKey';
	$config->datumsformat = 'j M, H:i';
	$config->ldatumsformat = 'j F Y, H:i';
	$config->emn_sendermail = (string) Factory::getApplication()->get('mailfrom', '');
	$config->emn_sendername = 'Messaging';
	$config->sysm_username = 'System';
	$config->emn_body_nomessage = '';
	$config->emn_body_withmessage = '';
	$config->emn_forgetmenot = '';
	$config->export_format = '';
	$config->showtitle = '';
	// Only a new installation starts with "modern". Existing sites keep their own template, and
	// ConfigDefaults keeps "default" for sites without stored settings.
	$config->templatedir = 'modern';
	$config->quotedivider= '__________';
	$config->blockgroups = '';
	$config->pubblockgroups = '';

    $suser = Factory::getApplication()->getIdentity()?->id ?? ''; 
	$config->hideusers = (string)$suser;
	$config->pubhideusers = (string)$suser;
	$config->attachmentgroups = '';
	$config->recaptchaprv = '';
	$config->recaptchapub = '';
	$config->allowedextensions = 'jpg;jpeg;png;gif;webp;pdf;txt;csv;docx;xlsx;pptx;odt;ods;odp';
	$config->attachmentfolder = '';
	$config->attachmentuploader = 1;
	$config->badwords = '';
	$config->gravatard = '';
	$config->gravatarr = '';
	$config->groupsadmin = '';
	$config->groupsspecial = '';

	$config->ReadMessagesLifespan = 36524;
	$config->UnreadMessagesLifespan = 36524;
	$config->SentMessagesLifespan = 36524;
	$config->TrashLifespan = 2;
	$config->ReadMessagesLifespanNote = 0;
	$config->UnreadMessagesLifespanNote = 0;
	$config->SentMessagesLifespanNote = 0;
	$config->TrashLifespanNote = 1;
	$config->adminignitiononly = 1;
	$config->pmsimportdone = 0;
	$config->blockalert = 0;
	$config->blocksystem = 1;
	$config->allowemailnotify = 0;
	$config->notifydefault = 0;
	$config->popupdefault = 0;
	$config->allowsysgm = 0;
    $config->allowurltext = 0;
	$config->emailwithmessage = 0;
	$config->firstwordsinbox = 40;
	$config->longwaitingdays = 75;
	$config->longwaitingemail = 0;
	$config->maxlength = 2500;
	$config->showcblink = 0;
	$config->showmenulink = 0;
	$config->showcbpic = 0;
	$config->showonline = 1;
	$config->allowarchive = 0;
	$config->maxarchive = 100;
	$config->allowcopytome = 1;
	$config->trashoriginal = 1;
	$config->perpage = 8;
	$config->enabledownload = 0;
	$config->inboxlimit = 0;
	$config->showinboxlimit = 0;
	$config->allowpopup = 0;
	$config->allowbb = 1;
	$config->allowsmile = 1;
	$config->animated = 0;
	$config->animatedex = 0;
	$config->showmenuicons = 1;
	$config->bottomlineicons = 1;
	$config->actionicons = 1;
	$config->showconnex = 0;
	$config->showsettingslink = 2;
	$config->connex_listbox = 1;
	$config->forgetmenotstart = 0;
	$config->emailtrafficenabled = 0;
	$config->mailhtml = 1;
	$config->mailcolour = '#112855';
	$config->mailback = '#eef1f5';
	$config->mailcorners = 2;
	$config->mailfont = 'arial';
	$config->maillogo = 'site';
	$config->mailtexts = '';
	$config->getpiclink = 0;
	$config->realnames = 0;
	$config->cryptmode = 0;
	$config->modeshowallusers = 1;
	$config->allowmultipleuser = 1;
	$config->connexallowmultipleuser = 1;
	$config->allowmultiplerecipients = 1;
	$config->showtextcounter = 1;
	$config->allowforwards = 1;
	$config->showgroups = 0;
	$config->mailsystem = 1;
	$config->maxrecipients = 10;
	$config->usecaptcha = 0;
	$config->captchalen = 4;
	$config->pubfrontend = 0;
	$config->pubfrontenddefault = 0;
	$config->pubmodeshowallusers = 1;
	$config->hideallusers = 0;
	$config->pubhideallusers = 0;
	$config->unblockCBconnections = 1;
	$config->CBgallery = 0;
	$config->enablelists = 0;
	$config->maxonlists = 100;
	$config->timedelay = 10;
	$config->pubrealnames = 0;
	$config->pubreplies = 0;
	$config->pubemail = 0;
	$config->pubtimedelay = 30;
	$config->pubmaxperhour = 10;
	$config->trashrestriction = 0;
	$config->replytruncate = 0;
	$config->allowflagged = 0;
	$config->overwriteitemid = 0;
	$config->useitemid = 0;
	$config->timezone = 0;
	$config->pubsearchinstring = 1;
	$config->pubuseautocomplete = 0;
    $config->searchinstring = 1;
    $config->useautocomplete = 0;
	$config->autocompleter = 1;
    $config->autocompletestart = 1;
	$config->autoresponder = 0;
	$config->autoforward = 0;
	$config->rows = 10;
	$config->cols = 60;
	$config->width = 0;
	$config->enablefilter = 0;
	$config->enablereply = 0;
	$config->enablerss = 0;
	$config->showhelp = 0;
	$config->separator = 0;
	$config->rsslimit = 20;
	$config->restrictallusers = 0;
	$config->trashoriginalsent = 0;
	$config->reportspam = 1;
	$config->reportreasons = 'SPAM; INAPPROPRIATE; THREAT; OTHER';
	$config->reportlifespan = 30;
	$config->noticelifespan = 0;
	$config->badwordshold = 0;
	$config->badwordswhole = 0;
	$config->holdlinks = 0;
	$config->holdsame = 0;
	$config->holdreports = 0;
	$config->checkbanned = 0;
	$config->enableattachment = 0;
	$config->maxsizeattachment = 16384;
	$config->maxattachments = 1;
	$config->fileadminignitiononly = 1;
	$config->showlistattachment = 1;
	$config->showmenucount = 0;
	$config->showoverview = 0;
	$config->encodeheader = 0;
	$config->enablesort = 0;
	$config->enablesearch = 1;
	$config->captchatype = 0;
	$config->unprotectdownloads = 0;
	$config->waitdays = 0;
	$config->avatarw = 0;
	$config->avatarh = 0;
	$config->gravatar = 0;
	$config->addccline = 0;
	$config->modnewusers = 0;
	$config->showheldtext = 1;
	$config->modpubusers = 0;
	$config->restrictcon = 0;
	$config->restrictrem = 0;
	$config->stime = 0;
	$config->dontsefmsglink = 0;
	$config->enablepostbox = 0;
	$config->postboxfull = 0;
	$config->postboxavatars = 0;
	$config->replytext = 1;
	$config->apiread = 1;
    $config->saveconfigdb = 0;
	// temporary variables
	$config->flags = 0;
	$config->userid = 0;
	$config->usergid = 0;
	$config->cbitemid = 0;


	// try to determine the best settings for uddeIM on this installation 
	// is uddeIM already installed and are messages in the archive?
	$sql="SELECT count(id) FROM `#__uddeim` WHERE archived=1";
	$database->setQuery($sql);
	$archivedmessages=$database->loadResult();
	$config->allowarchive = 0;
	$config->enabledownload = 0;
	if ($archivedmessages) {
		$config->allowarchive = 1;
		$config->enabledownload = 1;	
	}

	switch ($mosConfig_lang) {
		case "germani":
		case "germanf":
		case "german":
			$config->datumsformat = 'j M, H:i';
			$config->ldatumsformat = 'j. F Y, H:i';
			break;
		default:
			$config->datumsformat = 'j M, H:i';
			$config->ldatumsformat = 'j F Y, H:i';
			break;
	}

	// is CB installed? CB only, NOT CBE!
	$config->showcblink = 0;
	$config->showcbpic = 0;
	$config->showconnex = 0;
	$config->checkbanned = 0;
	$config->realnames = 0;
	if (uddeIMfileExists("/components/com_comprofiler/comprofiler.php")) {
		$config->showcblink = 1;
		$config->showcbpic = 1;
		$config->showconnex = 1;
		$config->checkbanned = 1;
		// now look for the CB config file
		// if realnames are used in CB, use realnames in uddeIM as well
		if (uddeIMfileExists("/administrator/components/com_comprofiler/ue_config.php")) {
			global $ueConfig;
			include_once(uddeIMgetPath('absolute_path')."/administrator/components/com_comprofiler/ue_config.php");
			if (isset($ueConfig['name_format'])) {
				if ($ueConfig['name_format']=='1') {
					$config->realnames=1;
					$config->pubrealnames=1;
				}
			}
		}
	}
	if (uddeIMfileExists("/components/com_cbe/cbe.php")) {
		$config->showcblink = 4;
		$config->showcbpic = 4;
		$config->showconnex = 1;
		$config->checkbanned = 1;
		// now look for the CBE config file
		// if realnames are used in CBE, use realnames in uddeIM as well
		if (uddeIMfileExists("/administrator/components/com_cbe/ue_config.php")) {
			global $ueConfig;
			include_once(uddeIMgetPath('absolute_path')."/administrator/components/com_cbe/ue_config.php");
			if (isset($ueConfig['name_format'])) {
				if ($ueConfig['name_format']=='1') {
					$config->realnames=1;
					$config->pubrealnames=1;
				}
			}
		}
	}
	if (uddeIMfileExists("/administrator/components/com_comprofiler/ue_config.php")) {
		global $ueConfig;
		include_once(uddeIMgetPath('absolute_path')."/administrator/components/com_comprofiler/ue_config.php");
		if (isset($ueConfig['thumbWidth'])) {
			if ($ueConfig['thumbWidth'])
				$config->avatarw = (int)$ueConfig['thumbWidth'];
		}
		if (isset($ueConfig['thumbHeight'])) {
			if ($ueConfig['thumbHeight'])
				$config->avatarh = (int)$ueConfig['thumbHeight'];
		}
	} elseif (uddeIMfileExists("/administrator/components/com_cbe/ue_config.php")) {
		global $ueConfig;
		include_once(uddeIMgetPath('absolute_path')."/administrator/components/com_cbe/ue_config.php");
		if (isset($ueConfig['thumbWidth'])) {
			if ($ueConfig['thumbWidth'])
				$config->avatarw = (int)$ueConfig['thumbWidth'];
		}
		if (isset($ueConfig['thumbHeight'])) {
			if ($ueConfig['thumbHeight'])
				$config->avatarh = (int)$ueConfig['thumbHeight'];
		}
	}

	uddeIMloadLanguage($pathtoadmin, $config);

	// Now save these settings
	$storage->prepare('fresh', array_diff_key(get_object_vars($config), array_flip(['version','flags','userid','usergid','cbitemid'])));

	// Now write a welcome message to the Admin
	$userid = uddeIMgetUserID();
	if ($userid) {
		$rightnow = uddetime($config->timezone);
		$welcome_time = $rightnow;
		$welcome_user = "uddeIM";
		$welcome_msg = Text::_('COM_UDDEIM_ADM_WELCOMEMSG');
		// its not a reply, so replyid=0
		$sql="INSERT INTO `#__uddeim` (fromid, toid, toread, message, datum, systemflag, disablereply, systemmessage, totrashoutbox, totrashdateoutbox) VALUES (".$userid.", ".$userid.", 0, ".$database->quote($welcome_msg).", ".$welcome_time.", 1, 1, '".$welcome_user."', 1, ".$welcome_time.")";
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to save a message. " . get_class($e));
		}
	}

	// create folder for attachments
	$folder = "/images/uddeimfiles";
	if (!uddeIMfolderExists($folder)) {
		if (!uddeIMmkdir($folder)) {
			echo "<b><span style='color: red;'>".Text::_('COM_UDDEIM_ADM_FOLDERCREATE_ERROR').$folder."</span></b>";
		} else {
			$file = $folder."/index.html";
			if (!uddeIMfileExists($file)) {
				$cf  = "<!DOCTYPE HTML PUBLIC \"-//W3C//DTD HTML 4.01 Transitional//EN\">\n";
				$cf .= "<html><head></head><body></body></html>";
				uddeIMwriteFile($file, $cf);
			}

			$file = $folder."/.htaccess";
			if (!uddeIMfileExists($file)) {
				$cf  = "# Having a .htaccess prevents users from directly\n";
				$cf .= "# accessing the files in your /images/uddeimfiles folder\n";
				$cf .= "#\n";
				$cf .= "deny from all\n";
				uddeIMwriteFile($file, $cf);
			}
		}
	}
	
	echo "<div style='width: 600px; text-align: left;'>";
	echo "<p><b>".Text::_('COM_UDDEIM_ADM_UDDEINSTCOMPLETE')."</b></p>";
	echo "<p>".Text::_('COM_UDDEIM_ADM_REVIEWSETTINGS')."</p>";
	echo "<ul>";
	echo "<li>".Text::_('COM_UDDEIM_ADM_REVIEWLANG')."</li>";
	echo "<li>".Text::_('COM_UDDEIM_ADM_REVIEWEMAILSTOP')."</li>";
	echo "<li>".Text::_('COM_UDDEIM_ADM_REVIEWUPDATE')."</li>";
	$folder = "/uddeimfiles";
	if (uddeIMfolderExists($folder)) {
		echo "<li>".Text::_('COM_UDDEIM_ADM_CHECKFILESFOLDER')."</li>";
	}
	echo "</ul>";

	// redirect to settings
	echo "<p><a href='".uddeIMredirectIndex()."?option=com_uddeim'>".ucfirst(Text::_('COM_UDDEIM_ADM_CONTINUE'))."</a></p>";
	echo "</div>";
}
