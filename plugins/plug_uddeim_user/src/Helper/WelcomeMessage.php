<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\User\Uddeim\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * The welcome message for a new user. An account can wait for its activation, and Joomla does not tell later
 * that it was new. So a mark in the user profiles keeps this until the message is sent, only once.
 */
final class WelcomeMessage
{
    private const MARK = 'uddeim.welcome';

    public function __construct(private DatabaseInterface $db)
    {
    }

    /** This new user gets the message as soon as the account can be used. */
    public function expect(int $userId): void
    {
        $mark = (object) ['user_id' => $userId, 'profile_key' => self::MARK, 'profile_value' => '1', 'ordering' => 0];
        $this->db->insertObject('#__user_profiles', $mark);
    }

    /** @param string $text the text of the administrator, or empty for the standard text in the language of the user */
    public function send(\uddeIMAPI $api, int $userId, string $text, string $siteName): void
    {
        // Existing users have no mark. Whoever removes the mark sends the message, so there is never a second one.
        if (!$this->removeMark($userId)) {
            return;
        }

        $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);
        $text = strtr($text !== '' ? $text : $this->getStandardText($user), [
            '{name}'     => $this->escape((string) $user->name),
            '{username}' => $this->escape((string) $user->username),
            '{sitename}' => $this->escape($siteName),
        ]);

        $api->sendNotice($userId, (string) $api->getConfiguration()->sysm_username, $text);
    }

    public static function logFault(\Throwable $error): void
    {
        if (class_exists(Fault::class)) {
            Fault::log($error, 'plg_user_uddeim');
        }
    }

    private function removeMark(int $userId): bool
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = ' . $db->quote(self::MARK)])
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        return $db->getAffectedRows() > 0;
    }

    /** A name cannot contain formatting codes of uddeIM. */
    private function escape(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($name, '[]', '()')));
    }

    private function getStandardText(User $user): string
    {
        $tag      = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

        // English first, for a language without a translation.
        foreach (array_unique(['en-GB', $tag]) as $name) {
            $language->load('plg_user_uddeim', \dirname(__DIR__, 2), $name, true, false);
        }

        return $language->_('PLG_USER_UDDEIM_WELCOME_TEXT');
    }
}
