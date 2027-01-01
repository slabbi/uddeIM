<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Kunena\UddeimKunena\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Kunena\Forum\Libraries\Forum\Message\KunenaMessage;
use Kunena\Forum\Libraries\Integration\KunenaPrivate;
use Kunena\Forum\Libraries\User\KunenaUserHelper;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\ForumActivity;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\ForumNotices;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\InboxLink;
use Uddeim\Plugin\Kunena\UddeimKunena\Helper\PrivateMessages;

/**
 * Tells the Kunena forum to use uddeIM for private messages.
 */
final class UddeimKunena extends CMSPlugin implements SubscriberInterface
{
    /** @var int[] the posts on this page */
    private array $shownPosts = [];

    /** Does Kunena use uddeIM on this page? */
    private bool $isInUse = false;

    /**
     * Kunena uses the first answer. The priority puts this plugin before other plugins for private
     * messages, also before the older plugin "Kunena - UddeIM Integration" that came with Kunena.
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onKunenaGetPrivate'  => ['usePrivateMessages', Priority::HIGH],
            'onKunenaGetActivity' => 'followActivity',
            'onKunenaPrepare'     => 'rememberPost',
            'onAfterDispatch'     => 'markNoticesAsRead',
            'onAfterRender'       => 'tidyInboxLink',
        ];
    }

    public function usePrivateMessages(EventInterface $event): void
    {
        $api = $this->findApi();

        if (!$api) {
            return;
        }

        $this->isInUse = true;

        $private = new PrivateMessages(
            $api,
            (string) $this->params->get('display', 'inline'),
            new ForumNotices($api, $this->params)
        );

        if (method_exists($event, 'setPrivate')) {
            $event->setPrivate($private);
        } else {
            // Kunena 6
            $event->setArgument('result', [...(array) $event->getArgument('result', []), $private]);
        }

        $event->stopPropagation();
    }

    /** Kunena 7: be told about new posts and thanks, next to the other integrations. Kunena 8 has notify() for this. */
    public function followActivity(EventInterface $event): void
    {
        // Kunena 6 has an event without addResult().
        if (method_exists(KunenaPrivate::class, 'notify') || !method_exists($event, 'addResult') || !$this->params->get('notices', 1)) {
            return;
        }

        $api = $this->findApi();

        if ($api) {
            $event->addResult(new ForumActivity(new ForumNotices($api, $this->params)));
        }
    }

    /** Kunena tells this for each post on a page. Only a topic shows whole posts, not the search or the reply form. */
    public function rememberPost(EventInterface $event): void
    {
        $post   = $event->getArgument('subject');
        $params = $event->getArgument('params');

        if (
            $event->getArgument('context') === 'kunena.messages' && $post instanceof KunenaMessage && $params instanceof Registry
            && $params->get('kunena_view') === 'topic' && $params->get('kunena_layout') === 'default'
        ) {
            $this->shownPosts[] = (int) $post->id;
        }
    }

    /** All posts of the page at once. The modules come after this, so they show the new number of unread messages. */
    public function markNoticesAsRead(): void
    {
        $userId = (int) $this->getApplication()->getIdentity()?->id;

        if (!$this->shownPosts || !$userId || !$this->params->get('notices', 1)) {
            return;
        }

        $api = $this->findApi();

        try {
            $api && (new ForumNotices($api, $this->params))->markAsRead($userId, $this->getOpenPosts());
        } catch (\Throwable $e) {
            Fault::log($e, 'plg_kunena_uddeim_kunena');
        }
    }

    /** The user menu of Kunena gets the number of unread messages in a badge. */
    public function tidyInboxLink(): void
    {
        $app = $this->getApplication();

        if (!$this->isInUse || !$app->isClient('site') || $app->getDocument()->getType() !== 'html') {
            return;
        }

        $body = (string) $app->getBody();
        $new  = InboxLink::tidy($body);

        if ($new !== $body) {
            $app->setBody($new);
        }
    }

    /**
     * The layout "Threaded" of Kunena 8 shows one post, and only links to the other posts of the page.
     *
     * @return int[]
     */
    private function getOpenPosts(): array
    {
        $user = KunenaUserHelper::getMyself();

        if (!method_exists(KunenaPrivate::class, 'notify') || $user->getTopicLayout() !== 'threaded') {
            return $this->shownPosts;
        }

        $chosen = $this->getApplication()->getInput()->getInt('mesid');

        // Without a chosen post, Kunena shows the first one in the order of the user.
        return [match (true) {
            \in_array($chosen, $this->shownPosts, true) => $chosen,
            $user->getMessageOrdering() === 'desc'      => max($this->shownPosts),
            default                                     => min($this->shownPosts),
        }];
    }

    /** Without uddeIM, the forum still works. */
    private function findApi(): ?\uddeIMAPI
    {
        try {
            return $this->getApi();
        } catch (\Throwable $e) {
            if (class_exists(Fault::class)) {
                Fault::log($e, 'plg_kunena_uddeim_kunena');
            }

            return null;
        }
    }

    /** The API of uddeIM, or null if uddeIM is disabled or older than this plugin. */
    private function getApi(): ?\uddeIMAPI
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        $component = $this->getApplication()->bootComponent('com_uddeim');
        $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

        return $api && method_exists($api, 'getQuickMessageAttributes') ? $api : null;
    }
}
