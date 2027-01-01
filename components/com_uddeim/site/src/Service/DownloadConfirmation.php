<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Asks who is there before the messages are downloaded, because someone else can use a device that is still logged in.
 * The user enters the password of the account, or a code that uddeIM sends by e-mail: who logs in with another
 * service does not know a password. After that, downloads are possible for some minutes.
 * The administrator chooses this in the setting downloadcheck.
 */
final class DownloadConfirmation
{
    /** Values of the setting downloadcheck. */
    private const NONE = 0;

    private const ALWAYS_CODE = 2;

    private const SESSION = 'com_uddeim.download_confirmed';

    /** The attempts and the code are kept with the user: a new session must not give new attempts. */
    private const PROFILE_KEY = 'uddeim.download';

    private const VALID = 600;

    private const MAX_ATTEMPTS = 5;

    private const PAUSE = 900;

    private const TIME_BETWEEN_CODES = 60;

    private User $user;

    public function __construct(private int $userId, private object $config)
    {
        $this->user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);
    }

    public function isConfirmed(): bool
    {
        if ((int) $this->config->downloadcheck === self::NONE) {
            return true;
        }

        [$userId, $until] = (array) Factory::getApplication()->getSession()->get(self::SESSION, []) + [0, 0];

        return (int) $userId === $this->userId && $until > time();
    }

    /** With "always a code" only while uddeIM cannot send e-mail: a download without any check is never the result. */
    public function allowsPassword(): bool
    {
        return (int) $this->config->downloadcheck !== self::ALWAYS_CODE || $this->getHiddenEmail() === '';
    }

    /** The address for a code, partly hidden, or empty when uddeIM cannot send e-mail. */
    public function getHiddenEmail(): string
    {
        $email = (string) $this->user->email;
        $at    = strrpos($email, '@');

        return $this->config->emailtrafficenabled && $at ? mb_substr($email, 0, 1) . '***' . substr($email, $at) : '';
    }

    /** Whether a code was sent that can still be used. */
    public function hasCode(): bool
    {
        $state = $this->load();

        return $state['code'] !== '' && $state['sent'] + self::VALID > time();
    }

    /** @return string empty when it is right, otherwise what is wrong */
    public function checkPassword(string $password): string
    {
        return $this->check(
            fn (): bool => $this->allowsPassword() && $password !== '' && UserHelper::verifyPassword($password, (string) $this->user->password, $this->userId),
            'COM_UDDEIM_CONFIRM_WRONG_PASSWORD'
        );
    }

    /** @return string empty when it is right, otherwise what is wrong */
    public function checkCode(string $code): string
    {
        return $this->check(
            fn (array $state): bool => $state['code'] !== '' && $state['sent'] + self::VALID > time()
                && password_verify(preg_replace('/\D/', '', $code), $state['code']),
            'COM_UDDEIM_CONFIRM_WRONG_CODE'
        );
    }

    /** @return string empty when the code is sent, otherwise what is wrong */
    public function sendCode(): string
    {
        $state = $this->load();

        if ($this->getHiddenEmail() === '') {
            return Text::_('COM_UDDEIM_CONFIRM_NOT_SENT');
        }

        if ($state['sent'] + self::TIME_BETWEEN_CODES > time()) {
            return Text::_('COM_UDDEIM_CONFIRM_WAIT');
        }

        $code     = sprintf('%06d', random_int(0, 999999));
        $sitename = \uddeIMgetSitename();
        $this->save(['code' => password_hash($code, PASSWORD_DEFAULT), 'sent' => time()] + $state);
        $result = \uddeIMsendmail(
            $this->config->emn_sendername, $this->config->emn_sendermail, $this->user->name, $this->user->email,
            Text::sprintf('COM_UDDEIM_CONFIRM_MAIL_SUBJECT', $sitename),
            str_replace('\n', "\n", Text::sprintf('COM_UDDEIM_CONFIRM_MAIL_TEXT', $this->user->name, $sitename, $code, self::VALID / 60)),
            $this->config->emn_sendermail, '', '', $this->config
        );

        if ((int) $result !== 1) {
            $this->save($state);

            return Text::_('COM_UDDEIM_CONFIRM_NOT_SENT');
        }

        return '';
    }

    private function check(callable $isRight, string $error): string
    {
        $state = $this->load();

        if ($state['since'] + self::PAUSE <= time()) {
            $state['attempts'] = 0;
            $state['since']    = time();
        }

        if ($state['attempts'] >= self::MAX_ATTEMPTS) {
            return Text::sprintf('COM_UDDEIM_CONFIRM_TOO_MANY', self::PAUSE / 60);
        }

        // Counted before the check, so that attempts at the same time count too.
        $state['attempts']++;
        $this->save($state);

        if (!$isRight($state)) {
            return Text::_($error);
        }

        // A code works once.
        $this->save(null);
        Factory::getApplication()->getSession()->set(self::SESSION, [$this->userId, time() + self::VALID]);

        return '';
    }

    /** @return array{attempts: int, since: int, code: string, sent: int} */
    private function load(): array
    {
        $db    = $this->db();
        $key   = self::PROFILE_KEY;
        $query = $db->getQuery(true)
            ->select($db->quoteName('profile_value'))
            ->from($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = :key'])
            ->bind(':userid', $this->userId, ParameterType::INTEGER)
            ->bind(':key', $key);

        return (array) json_decode((string) $db->setQuery($query)->loadResult(), true) + ['attempts' => 0, 'since' => 0, 'code' => '', 'sent' => 0];
    }

    private function save(?array $state): void
    {
        $db    = $this->db();
        $key   = self::PROFILE_KEY;
        $query = $db->getQuery(true);

        if ($state === null) {
            $query->delete($db->quoteName('#__user_profiles'))
                ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = :key']);
        } else {
            $value = json_encode($state);
            $query->setQuery(
                'INSERT INTO ' . $db->quoteName('#__user_profiles') . ' (' . implode(', ', $db->quoteName(['user_id', 'profile_key', 'profile_value', 'ordering']))
                . ') VALUES (:userid, :key, :value, 0) ON DUPLICATE KEY UPDATE ' . $db->quoteName('profile_value') . ' = VALUES(' . $db->quoteName('profile_value') . ')'
            )->bind(':value', $value);
        }

        $query->bind(':userid', $this->userId, ParameterType::INTEGER)->bind(':key', $key);
        $db->setQuery($query)->execute();
    }

    private function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
