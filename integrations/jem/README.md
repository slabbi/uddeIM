# uddeIM for JEM

An add-on that puts notices of [JEM](https://www.joomlaeventmanager.net), an event calendar for Joomla, in the uddeIM inbox.

- **For the attendee**: you have a place, you are on the waiting list, you now have a place from the waiting list, you do not attend, your registration is cancelled, or you are invited.
- **For the organiser**, the user who made the event: who has a place, is on the waiting list or has cancelled, with the comment of the attendee. Not about the organiser's own actions.

Each notice has the date of the event and a link to it, in the language of the reader. You do not have to change JEM. Its e-mails stay the same.

<a href="../../docs/screenshots/jem-inbox.png"><img src="../../docs/screenshots/jem-inbox.png" alt="The uddeIM inbox of an attendee with notices of JEM about the waiting list and a place" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_jem_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin "uddeIM JEM".

In the options you choose whether attendees get a notice at each change, only when someone else causes the change, or never. You can switch off the notices for the organiser. New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- For a button at an event to write to its organiser, use the plugin `plug_uddeim_contentlink` of uddeIM, see [the FAQ](../../README/FAQ.md#how-do-i-show-a-button-to-write-to-the-organiser-of-an-event-in-jem).
- As with the e-mails of JEM, there is no notice of an invitation for an event that the user cannot open.
- There are no notices about a changed or deleted event, and no reminders.

Tested with JEM 5.0.2 on Joomla 5.4.12 and 6.2.2.
