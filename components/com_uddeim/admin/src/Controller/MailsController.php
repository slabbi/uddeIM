<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;
use Uddeim\Component\Uddeim\Site\Service\MailTexts;

/**
 * The page "E-mail templates": save, example and test e-mail.
 *
 * The values are settings of uddeIM, so DatabaseConfigWriter checks and stores them.
 */
class MailsController extends BaseController
{
    private const FIELDS = ['mailhtml', 'mailcolour', 'mailback', 'mailcorners', 'mailfont', 'maillogo', 'mailtexts'];

    public function save(): void
    {
        $this->setRedirect(ReturnUrl::keep('index.php?option=com_uddeim&view=mails'));

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_REFUSED'), 'warning');

            return;
        }

        require JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.bootstrap.php';
        require_once $pathtoadmin . '/DatabaseConfigWriter.php';

        // The page opens again with the same e-mail and language.
        $this->app->setUserState('com_uddeim.mails.type', $this->input->post->getCmd('type'));
        $this->app->setUserState('com_uddeim.mails.lang', $this->input->post->getCmd('lang'));

        $post = $this->fields() + ['settings_stamp' => $this->input->post->getString('settings_stamp')];

        try {
            $reader = new \DatabaseConfigReader(uddeIMgetDatabase(), $config);
            $writer = new \DatabaseConfigWriter(uddeIMgetDatabase(), $reader);
            $writer->save($post, (string) $this->app->get('secret'));
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_ADM_SETTINGSSAVED'), 'message');

            if ($writer->changed) {
                Actions::tell('mails.save');
            }
        } catch (\StaleConfigFormException $e) {
            // Keep what was entered: another tab or administrator changed a setting in the meantime.
            $this->app->setUserState('com_uddeim.mails.data', $post);
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_MAILS_STALE'), 'warning');
        } catch (\ConfigFieldValidationException $e) {
            $this->app->setUserState('com_uddeim.mails.data', $post);

            foreach (\UddeimValidationMessages::translate($e->errors, $this->app->getLanguage()) as $message) {
                $this->app->enqueueMessage($message, 'warning');
            }
        } catch (\DomainException | \JsonException $e) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_INVALID'), 'warning');
        }
    }

    public function cancel(): void
    {
        $this->checkToken();
        $this->setRedirect(ReturnUrl::back());
    }

    /** The example on the page, with the values that are not saved yet. */
    public function preview(): void
    {
        $this->answer(function (string $type, string $tag, object $config): array {
            [$subject, $text, $html] = MailLayout::example($type, $tag, $this->app->getIdentity()->name, $config, true);

            return ['subject' => $subject, 'text' => $text, 'html' => $html];
        });
    }

    /** Send the e-mail on the page to the administrator who is logged in. This also works while uddeIM sends no other e-mails. */
    public function test(): void
    {
        $this->answer(function (string $type, string $tag, object $config): string {
            $user                    = $this->app->getIdentity();
            [$subject, $text, $html] = MailLayout::example($type, $tag, $user->name, $config);
            $sent                    = uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $user->name, $user->email, $subject, $text, $user->email, '', '', $config, $html);

            if ((int) $sent !== 1) {
                throw new \DomainException(Text::sprintf('COM_UDDEIM_CONFIG_TESTMAIL_FAILED', $user->email));
            }

            return Text::sprintf('COM_UDDEIM_CONFIG_TESTMAIL_SENT', $user->email);
        });
    }

    /** Runs an action with the values of the page, and answers with JSON. */
    private function answer(callable $action): void
    {
        $result = null;

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            $result = new JsonResponse(null, Text::_('COM_UDDEIM_CONFIG_SAVE_REFUSED'), true);
        } else {
            require JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.bootstrap.php';
            require_once $pathtoadmin . '/DatabaseConfigWriter.php';

            $type = $this->input->post->getCmd('type', '');
            $tag  = $this->input->post->getCmd('lang', '');

            try {
                if (!isset(MailTexts::TYPES[$type], MailTexts::languages()[$tag])) {
                    throw new \DomainException(Text::_('COM_UDDEIM_CONFIG_SAVE_INVALID'));
                }

                foreach (\DatabaseConfigWriter::changes(get_object_vars($storedContext), $this->fields()) as $name => $value) {
                    if (\in_array($name, self::FIELDS, true)) {
                        $config->$name = $value;
                    }
                }

                $result = new JsonResponse($action($type, $tag, $config));
            } catch (\ConfigFieldValidationException $e) {
                $result = new JsonResponse(null, implode(' ', \UddeimValidationMessages::translate($e->errors, $this->app->getLanguage())), true);
            } catch (\DomainException $e) {
                $result = new JsonResponse(null, $e->getMessage(), true);
            }
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo $result;
        $this->app->close();
    }

    /** Only the settings of this page. The writer checks the values. */
    private function fields(): array
    {
        $post = [];

        foreach (self::FIELDS as $name) {
            $value = $this->input->post->get('config_' . $name, null, 'raw');

            if ($value !== null) {
                $post['config_' . $name] = $value;
            }
        }

        return $post;
    }
}
