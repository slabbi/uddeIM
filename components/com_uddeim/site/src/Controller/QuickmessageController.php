<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;

/**
 * Sends a message from the short form, see getQuickMessageAttributes() in the API.
 */
class QuickmessageController extends BaseController
{
    public function send(): void
    {
        $api = $this->app->bootComponent('com_uddeim')->getApi();
        [$sent, $text] = $this->sendMessage($api);

        echo new JsonResponse(null, html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'), !$sent, true);
    }

    /** The emoji picker for the short form, or nothing if it is off or the database is not ready for emoji. */
    public function emoji(): void
    {
        $config = $this->app->bootComponent('com_uddeim')->getApi()->getConfiguration();

        require_once JPATH_SITE . '/components/com_uddeim/emoji-picker.php';

        if ($this->app->getIdentity()?->id && \UddeimEmojiPicker::ready($config)) {
            \UddeimEmojiPicker::output($config);
        }
    }

    /** @return array{0: bool, 1: string} sent, text for the user */
    private function sendMessage(\uddeIMAPI $api): array
    {
        $config = $api->getConfiguration();
        $userId = (int) $this->app->getIdentity()?->id;

        if (!$userId) {
            return [false, _UDDEIM_NOTLOGGEDIN];
        }

        if (!Session::checkToken()) {
            return [false, _UDDEIM_QUICK_EXPIRED];
        }

        // The short form has no CAPTCHA, so it is not for users who have to solve one.
        if (\uddeIMneedsCAPTCHA(\uddeIMgetGID($userId), $config)) {
            return [false, _UDDEIM_WRONGCAPTCHA];
        }

        $message = \uddeIMinputMessage($this->input->post, 'pmessage');

        if ($message === '') {
            return [false, $this->explain('empty', $userId, $config)];
        }

        $reason = '';
        $id     = $api->sendUserMessage(
            $userId, $this->input->post->getInt('recip'), $message, 0, $reason,
            reference: $this->input->post->getString('about', ''), quote: \uddeIMinputQuote($this->input->post)
        );

        // Without this setting, the sender may not notice the block. The normal form does the same.
        if (!$id && !($reason === 'blocked' && !$config->blockalert)) {
            return [false, $this->explain($reason, $userId, $config)];
        }

        // A message to a user with a hidden block is not stored, but the answer must be the same as for other recipients.
        $held = $id
            ? \uddeIMgetDelayed($id)
            : \uddeIMgetEMNmoderated($userId) || MessageFilter::check(trim(\uddeIMstripTags($message)), $userId, [$this->input->post->getInt('recip')], $config);

        return [true, _UDDEIM_MESSAGE_SENT . ($held ? '. ' . _UDDEIM_HELDFORAPPROVAL : '')];
    }

    /** The text for a reason of sendUserMessage(). */
    private function explain(string $reason, int $userId, object $config): string
    {
        switch ($reason) {
            case 'locked':
                return _UDDEIM_ACCOUNTLOCKED;
            case 'newmember':
                $days = \uddeIMgetWaitingDays($userId, \uddeIMgetGID($userId), $config);

                return _UDDEIM_WAITDAYS1 . sprintf('%0.1f', $days >= 1 ? $days : $days * 24) . ($days >= 1 ? _UDDEIM_WAITDAYS2 : _UDDEIM_WAITDAYS2H);
            case 'full':
                return _UDDEIM_MSGLIMITREACHED;
            case 'recipient':
                return _UDDEIM_NOID;
            case 'self':
                return _UDDEIM_NOTTOYOURSELF;
            case 'banned':
                return _UDDEIM_USERBANNED;
            case 'blocked':
                return _UDDEIM_YOUAREBLOCKED;
            case 'group':
                return _UDDEIM_GROUPBLOCKED;
            case 'empty':
                return \defined('_UDDEIM_PM_EMPTYMESSAGE') ? _UDDEIM_PM_EMPTYMESSAGE : 'Empty message.';
            case 'toosoon':
                return _UDDEIM_YOUHAVETOWAIT;
            case 'daylimit':
                return \uddeIMgetDayLimitText($userId, $config);
            case 'badword':
                return _UDDEIM_BADWORD;
            default:
                return _UDDEIM_QUICK_ERROR;
        }
    }
}
