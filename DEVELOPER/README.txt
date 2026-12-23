
You will find the API documentation is the FAQ (see README folder).

Differences from the FAQ in uddeIM for Joomla 5 and 6:
- The API version is 6. sendNewSysMessage() has an extra last parameter,
  $onerecipient: the user id, used when $recipients is "one".
- sendNewMessage() has an extra last parameter, $delayed. With the value
  1 the message waits for approval in the Message Control Center. This is
  the same as calling sendNewMessageDelayed().
- The hook event onAbout is no longer called, because the frontend page
  "About" was removed.
