# uddeIM for JComments

An add-on that puts notices of [JComments](https://github.com/exstreme/Jcomments-4), a comment system for Joomla, in the uddeIM inbox.

- **For the author of a comment**: someone replied to it.
- **For the author of the article** (off by default): someone wrote a comment.

Each notice has the start of the comment and a link to it, in the language of the reader. You do not have to change JComments. Its e-mails stay the same.

<a href="../../docs/screenshots/jcomments-notice.png"><img src="../../docs/screenshots/jcomments-notice.png" alt="A notice of JComments in uddeIM: Mark Visser replied to your comment, with the text and a link" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_jcomments_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin "uddeIM JComments".
4. Set **Layout** to "Tree" in the options of JComments. In the layout "Flat", which is the default, there is no button to reply.

Leave **Enable plugins** on in the options of JComments. New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- A comment that waits for approval gives a notice when it is published, on the site or in the administrator. JComments does not tell plugins when it is published with the link in the e-mail to moderators ("Quick moderation"), so then there is no notice.
- The button "Quote" makes a new comment, not a reply, so it gives no notice.
- There is no notice about your own comments, when you block the author of the comment in uddeIM, or when you may not see the article. That includes an article that is no longer published.
- Guests have no inbox. A user gets a notice when a guest replies.

Tested with JComments 5.0.7 on Joomla 5.4.12 and 6.2.2.
