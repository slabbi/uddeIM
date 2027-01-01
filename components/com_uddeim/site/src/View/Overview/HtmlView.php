<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Overview;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Input\Input;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Component\Uddeim\Site\Service\Overview\Blocks;
use Uddeim\Component\Uddeim\Site\Service\Overview\Connections;
use Uddeim\Component\Uddeim\Site\Service\Overview\Forum;
use Uddeim\Component\Uddeim\Site\Service\Overview\Messages;
use Uddeim\Component\Uddeim\Site\Service\Overview\Pictures;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/**
 * The page "My overview": what is new for this user in uddeIM, the Kunena forum and Community Builder.
 * A part is null when it is switched off or its extension is not there. These values are not escaped, the template does that.
 */
class HtmlView extends MailboxHtmlView
{
    /** @var object name, picture and url of the user, the last two can be empty */
    public $me;

    /** @var string text that the user has too many messages, HTML, can be empty */
    public $warning = '';

    /** @var ?object see Messages::getConversations() */
    public $messages;

    /** @var ?object see Messages::getFlagged() */
    public $flagged;

    /** @var ?object see Messages::getNotices() */
    public $notices;

    /** @var ?object see Forum::getNewReplies() */
    public $forum;

    /** @var ?object see Connections::get() */
    public $connections;

    /** @var array<string, int> the blocks that this user can adjust => lines, 0 = off. Empty when users cannot do this */
    public $choices = [];

    /** @var bool has the user an own choice of blocks? */
    public $hasChoice = false;

    /** @var string address to store that choice, ready for use in an attribute */
    public $saveUrl = '';

    /** @var string address of this page, ready for use in an attribute */
    public $pageUrl = '';

    /** @var string address for the answer to a connection request, ready for use in an attribute */
    public $answerUrl = '';

    public function display($tpl = null)
    {
        $app         = Factory::getApplication();
        $db          = Factory::getContainer()->get(DatabaseInterface::class);
        $api         = $app->bootComponent('com_uddeim')->getApi();
        $user        = $app->getIdentity();
        $pictures    = new Pictures($this->config);
        $messages    = new Messages($db, $api, $this->config, $this->userId, $pictures);
        $forum       = new Forum($db, $this->userId);
        $connections = new Connections($db, $api, $this->config, $this->userId, $pictures);

        $stored = \uddeIMgetEMNoverview($this->userId);
        $blocks = Blocks::get($this->config, $this->getPreview($app->getInput(), $stored));

        $this->menu        = $this->renderMenu('overview');
        $this->warning     = $this->describeFullMailbox();
        $this->messages    = $messages->getConversations($blocks['messages']);
        $this->flagged     = $blocks['flagged'] ? $messages->getFlagged($blocks['flagged']) : null;
        $this->notices     = $blocks['notices'] ? $messages->getNotices($blocks['notices']) : null;
        $this->forum       = $blocks['forum'] ? $this->guard(static fn () => $forum->getNewReplies($blocks['forum'])) : null;
        $this->connections = $blocks['connections'] ? $this->guard(static fn () => $connections->get($blocks['connections'])) : null;
        $this->answerUrl   = $this->link('overview.answer');
        $this->me          = (object) [
            'name'    => (string) ($this->config->realnames ? $user->name : $user->username),
            'picture' => (string) $this->guard(fn () => $pictures->get($this->userId)),
            'url'     => (string) ($this->guard(static fn () => $connections->getProfileUrl()) ?: $this->guard(static fn () => $forum->getProfileUrl())),
        ];
        $this->footer = $this->renderFooter();

        if ($this->config->overviewchoice) {
            $this->choices = array_filter($blocks, fn (string $name): bool => match ($name) {
                'flagged'     => (bool) $this->config->allowflagged,
                'forum'       => (bool) $this->guard($forum->isAvailable(...)),
                'connections' => (bool) $this->guard($connections->isAvailable(...)),
                default       => true,
            }, ARRAY_FILTER_USE_KEY);
            $this->hasChoice = $stored !== null;
            $this->saveUrl   = $this->link('overview.save');
            $this->pageUrl   = $this->link('overview');
        }

        $assets = $app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_uddeim');
        $assets->useStyle('com_uddeim.overview');

        if ($this->choices) {
            $assets->useScript('com_uddeim.overview');
        }

        parent::display($tpl);
    }

    /** The stored choice, or the one that overview.js asks for while the user is still choosing. */
    private function getPreview(Input $input, ?string $stored): ?string
    {
        return $input->getInt('preview') ? Blocks::fromForm($input->get('lines', [], 'array'), $input->get('shown', [], 'array'), $stored) : $stored;
    }

    /** The result of the action, or null after a fault: another extension must not take the page away. The reason is in the log. */
    private function guard(callable $action): mixed
    {
        $level = ob_get_level();
        ob_start();

        try {
            return $action();
        } catch (\Throwable $error) {
            Fault::log($error);

            return null;
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
