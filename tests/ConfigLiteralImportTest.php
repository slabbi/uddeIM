<?php
namespace Joomla\Database {
    if (!interface_exists(DatabaseInterface::class, false)) {
        interface DatabaseInterface
        {
        }
    }
}

namespace {
    define('_JEXEC', true);
    require_once __DIR__ . '/../components/com_uddeim/admin/ConfigDefaults.php';
    require_once __DIR__ . '/../components/com_uddeim/admin/DatabaseConfigReader.php';
    require_once __DIR__ . '/../components/com_uddeim/admin/ConfigLiteralImport.php';

    $database = new class implements \Joomla\Database\DatabaseInterface {
    };
    $defaults = new \UddeimConfigDefaults();
    $reader = new \DatabaseConfigReader($database, $defaults);
    $values = \UddeimConfigDefaults::persistedDefaults();
    $values['datumsformat'] = 'Y-m-d H:i:s';

    $literal = static function ($value): string {
        if (is_string($value)) {
            return "'" . addcslashes($value, "\\'") . "'";
        }
        if (is_float($value)) {
            return (string) $value;
        }

        return (string) $value;
    };

    $source = "<?php\n"
        . "defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );\n"
        . "if (defined('_uddeConfig')) { return true; } else { define('_uddeConfig', 1); "
        . "class uddeimconfigclass extends stdClass {\n"
        . "var \$version = '2.9';\n";
    foreach ($values as $name => $value) {
        $source .= 'var $' . $name . ' = ' . $literal($value) . ";\n";
    }
    $source .= "var \$flags = 0;\nvar \$userid = 0;\nvar \$usergid = Array();\nvar \$cbitemid = 0;\n}}\n";

    $expectedFormat = 'Y-m-d H:i:s';
    if (isset($argv[1])) {
        $source = file_get_contents($argv[1]);
        if (!is_string($source)) {
            throw new \RuntimeException('Could not read the legacy configuration fixture.');
        }
        $expectedFormat = $argv[2] ?? $expectedFormat;
    }

    $imported = \ConfigLiteralImport::parse($source, $reader);
    if (($imported['datumsformat'] ?? null) !== $expectedFormat) {
        throw new \RuntimeException('A customized legacy setting was not preserved.');
    }
    if (array_key_exists('version', $imported)) {
        throw new \RuntimeException('The legacy file-format marker was persisted as a setting.');
    }

    echo "Legacy configuration import preserved settings.\n";
}
