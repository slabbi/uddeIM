<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View;

defined('_JEXEC') or die;

/** The text about the message limit and the storage time of the inbox, also used for the conversations. */
trait InboxStatusTrait
{
    protected function describeStorage(): string
    {
        $config = $this->config;
        $stored = $this->getModel()->getStored($config);

        if ($config->inboxlimit) {
            return $this->describeLimit(
                $stored, $config->allowarchive ? _UDDEIM_ARC_UNIVERSE_BOTH : _UDDEIM_ARC_UNIVERSE_INBOX, _UDDEIM_INBOX_LIMIT_4
            );
        }

        // Without a limit for the inbox, only the archive has one.
        return _UDDEIM_INBOX_LIMIT_1 . ' ' . $stored . ' '
            . ($stored == 1 ? _UDDEIM_INBOX_LIMIT_2_SINGULAR : _UDDEIM_INBOX_LIMIT_2) . ' ' . _UDDEIM_ARC_UNIVERSE_INBOX . '.';
    }

    /** @return string[] */
    protected function describeLifespan(): array
    {
        $config = $this->config;
        $notes  = [];

        if ($config->ReadMessagesLifespanNote) {
            $notes[] = _UDDEIM_READ_INFO_1 . $config->ReadMessagesLifespan * 1 . _UDDEIM_READ_INFO_2;
        }
        if ($config->UnreadMessagesLifespanNote) {
            $notes[] = _UDDEIM_UNREAD_INFO_1 . $config->UnreadMessagesLifespan * 1 . _UDDEIM_UNREAD_INFO_2;
        }

        return $notes;
    }
}
