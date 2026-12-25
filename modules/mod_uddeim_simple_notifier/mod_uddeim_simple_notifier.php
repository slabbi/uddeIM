<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\Fault;

// A fault in this module must not replace the whole page by an error page. The reason is in the log of Joomla.
ob_start();

try {
	require __DIR__ . '/content.php';
	$output = ob_get_clean();

	// Without text, Joomla also leaves out the title of the module.
	if (trim($output) !== '') {
		echo $output;
	}
} catch (\Throwable $e) {
	ob_end_clean();

	if (JDEBUG) {
		throw $e;
	}

	if (class_exists(Fault::class)) {
		Fault::log($e, 'mod_uddeim_simple_notifier');
	}
}
