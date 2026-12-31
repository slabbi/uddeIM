<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;

/**
 * A menu item of the type "Contact form": a form for one user, or for one of several users that visitors can choose from.
 * An administrator chose the users in the menu item. They are only read from there, so visitors cannot write to others.
 * The page has no user names or user ids in it, only the labels from the menu item and a code for each of them.
 */
class ContactPage
{
    /** Name of the field and of the variable in the address with the code of the chosen recipient. */
    public const FIELD = 'contact_to';

    /** @param object[] $recipients code => object with userId and label. The label of the only recipient can be empty */
    private function __construct(
        public readonly int $itemId,
        public readonly string $title,
        /** HTML from an administrator, Joomla filtered it when the menu item was saved. */
        public readonly string $intro,
        private readonly array $recipients
    ) {
    }

    /** The contact form of this page. Null on every other page, also on a page for another user with the same menu item. */
    public static function find(CMSApplicationInterface $app): ?self
    {
        $input = $app->getInput();
        $item  = $app->getMenu()->getActive();

        if (!$item || $item->component !== 'com_uddeim' || ($item->query['view'] ?? '') !== 'contact'
            || !\in_array($input->getCmd('view', ''), ['', 'contact'], true) || $input->exists('recip') || $input->exists('runame')
        ) {
            return null;
        }

        $params = $item->getParams();
        $rows   = [(object) ['user' => $params->get('contact_user'), 'label' => $params->get('contact_label')]];

        if ($params->get('contact_choice')) {
            array_push($rows, ...array_values((array) $params->get('contact_more')));
        }

        $recipients = [];

        foreach ($rows as $row) {
            $row    = (object) $row;
            $userId = (int) ($row->user ?? 0);
            $label  = trim((string) ($row->label ?? ''));
            // Not the position in the list. That can change while the form is open, and then another user would get the message.
            $code   = hash_hmac('sha256', 'uddeim-contact:' . $item->id . ':' . $userId . ':' . $label, (string) $app->get('secret'));

            $recipients[substr($code, 0, 16)] = (object) ['userId' => $userId, 'label' => $label];
        }

        return new self(
            (int) $item->id,
            trim((string) $params->get('page_heading')) ?: (string) $item->title,
            trim((string) $params->get('contact_intro')),
            $recipients
        );
    }

    /** The same page with only the recipients who can get a message. @param callable(int): bool $isAvailable */
    public function filter(callable $isAvailable): self
    {
        return new self($this->itemId, $this->title, $this->intro, array_filter(
            $this->recipients,
            static fn (object $recipient): bool => $recipient->userId > 0 && $isAvailable($recipient->userId)
        ));
    }

    public function isEmpty(): bool
    {
        return !$this->recipients;
    }

    /** @return string[] code => label, empty when there is nothing to choose */
    public function getChoices(): array
    {
        return \count($this->recipients) < 2 ? [] : array_map(
            static fn (object $recipient): string => $recipient->label !== '' ? $recipient->label : Text::_('COM_UDDEIM_CONTACT_GENERAL'),
            $this->recipients
        );
    }

    /** User id of the recipient with this code, 0 when there is none. Without a code, the only recipient. */
    public function getUserId(string $code): int
    {
        if ($code === '' && \count($this->recipients) === 1) {
            return $this->recipients[array_key_first($this->recipients)]->userId;
        }

        return $this->recipients[$code]->userId ?? 0;
    }

    /** What a visitor sees as the recipient when there is nothing to choose, can be empty. */
    public function getLabel(): string
    {
        return \count($this->recipients) === 1 ? $this->recipients[array_key_first($this->recipients)]->label : '';
    }
}
