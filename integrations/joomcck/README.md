# uddeIM for JoomCCK

An add-on that connects uddeIM to [JoomCCK](https://github.com/JoomCoder-com/JoomCCK). With JoomCCK, an administrator builds sections such as a marketplace, a business directory or a job board, and users add records to them.

- **The button "Send the author a message"** on the page of each record. It opens a short form on the same page. The message starts with the title of the record, as a link; the user can switch this off in the form.
- **Notices in the uddeIM inbox**: a new comment, a reply, an approved comment, and a record that is new, approved, unpublished or expired. JoomCCK chooses who gets a notice, by its settings for the section and for the user. The notices of JoomCCK itself do not change.

You do not have to change JoomCCK.

<a href="../../docs/screenshots/joomcck.png"><img src="../../docs/screenshots/joomcck.png" alt="An advertisement in JoomCCK with the button Send the author a message" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_joomcck_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin "uddeIM JoomCCK".

In the options you can switch the button and the notices on or off, and choose which notices users get. New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- There is no button for guests, at your own records, when you may not write to the author because of the groups, and when the template of JoomCCK hides the author.
- Users only get notices about records and comments that they may read. Moderators with extra rights in JoomCCK may miss a notice about a record that is not public.
- One unread notice is enough for more comments on the same record.

Tested with JoomCCK 6.4.10 on Joomla 5.4.12 and 6.2.2.
