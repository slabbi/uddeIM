
You will find the API documentation is the FAQ (see README folder).

Differences from the FAQ in uddeIM for Joomla 5 and 6:
- The API version is 6. sendNewSysMessage() has an extra last parameter,
  $onerecipient: the user id, used when $recipients is "one".
- sendNewMessage() has an extra last parameter, $delayed. With the value
  1 the message waits for approval in the Message Control Center. This is
  the same as calling sendNewMessageDelayed().
- The hook event onAbout is no longer called, because the frontend page
  "About" was removed.


Joomla events
=============

uddeIM sends events to Joomla plugins. The plugin plug_uddeim_hooks is not
needed for this. Use a plugin of the group "system" that subscribes to the
event:

  public static function getSubscribedEvents(): array
  {
      return ['onUddeimAfterSaveMessage' => 'messageSaved'];
  }

  public function messageSaved(\Joomla\Event\Event $event): void
  {
      $id = $event->getArgument('id');
  }

A message has been stored:
- onUddeimAfterSaveMessage, with the arguments
    id       number of the message
    fromid   user id of the sender, 0 = guest
    toid     user id of the recipient, 0 = guest
    replyid  number of the message that this one answers, or 0
    held     true = the message waits for approval
    system   true = system or general message
  There is one event for each recipient. It is also sent for messages of
  guests and for messages that an extension sends with the API of uddeIM.
  There is no event for a copy to the sender, a forwarded copy, an automatic
  reply, or a message sent by the Community Builder plugin of uddeIM.
  An error in a plugin does not stop the message. It goes to the Joomla log
  if "Log Almost Everything" is on in the Global Configuration.

The events of the hooks in the FAQ are sent as Joomla events too, with the
same arguments. "on" becomes "onUddeim":
- A page is opened (userid): onUddeimInbox, onUddeimOutbox, onUddeimPostbox,
  onUddeimTrashcan, onUddeimArchive, onUddeimCompose, onUddeimSettings,
  onUddeimHelp
- Just before a message of a user is stored (fromid, toid, replyid):
  onUddeimSaveMessage, onUddeimSavePublicMessage (reply to a guest)
- Just before the attachments of a message are stored (num, fromid, toid,
  replyid): onUddeimSaveMessageAttachment

registerHook() and the plugin plug_uddeim_hooks work as before.
