<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** What an administrator wants to see on the page Statistics: the parts and the period. Each administrator has an own choice. */
class StatisticsChoice
{
    /** Parts of the page in order => shown at first. */
    public const PARTS = [
        'totals' => true, 'sent' => true, 'busy' => true, 'top' => true, 'read' => false, 'writers' => false, 'files' => false, 'reports' => false,
        'stored' => true, 'reminders' => true, 'functions' => false, 'list' => true,
    ];

    /** Parts that use the chosen period. */
    public const IN_PERIOD = ['sent', 'busy', 'top', 'read', 'writers', 'files', 'reports'];

    /** Numbers of days, all messages, or two dates. */
    public const PERIODS = ['7', '30', '90', '365', 'all', 'custom'];

    private const KEY = 'uddeim.statistics';

    /** @var string[] */
    public array $parts;

    public string $period = '30';

    /** Dates as Y-m-d, for the period "custom". */
    public string $from = '';

    public string $to = '';

    public function __construct(array $data = [])
    {
        $this->parts = isset($data['parts'])
            ? array_values(array_intersect(array_keys(self::PARTS), (array) $data['parts']))
            : array_keys(array_filter(self::PARTS));

        if (\in_array((string) ($data['period'] ?? ''), self::PERIODS, true)) {
            $this->period = (string) $data['period'];
        }

        $dates = [self::date($data['from'] ?? ''), self::date($data['to'] ?? '')];

        // Dates in the wrong order are exchanged.
        if ($dates[0] !== '' && $dates[1] !== '') {
            sort($dates);
        }

        [$this->from, $this->to] = $dates;
    }

    public function shows(string $part): bool
    {
        return \in_array($part, $this->parts, true);
    }

    /** @return string[]  The parts to show, from these */
    public function only(array $parts): array
    {
        return array_values(array_intersect($parts, $this->parts));
    }

    public static function load(int $userId): self
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $key   = self::KEY;
        $query = $db->getQuery(true)
            ->select($db->quoteName('profile_value'))
            ->from($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = :key'])
            ->bind(':userid', $userId, ParameterType::INTEGER)
            ->bind(':key', $key);

        return new self((array) json_decode((string) $db->setQuery($query)->loadResult(), true));
    }

    public function save(int $userId): void
    {
        self::reset($userId);
        $row = (object) ['user_id' => $userId, 'profile_key' => self::KEY, 'profile_value' => json_encode($this), 'ordering' => 0];
        Factory::getContainer()->get(DatabaseInterface::class)->insertObject('#__user_profiles', $row);
    }

    /** Back to the choice for everyone. */
    public static function reset(int $userId): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $key   = self::KEY;
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = :key'])
            ->bind(':userid', $userId, ParameterType::INTEGER)
            ->bind(':key', $key);
        $db->setQuery($query)->execute();
    }

    /** A date as Y-m-d, or '' when it is not one. */
    private static function date($value): string
    {
        $value = \is_string($value) ? $value : '';

        return preg_match('/^((?:19|20)\d\d)-(\d\d)-(\d\d)$/D', $value, $match) && checkdate((int) $match[2], (int) $match[3], (int) $match[1]) ? $value : '';
    }
}
