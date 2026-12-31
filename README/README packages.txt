==================================================================
JOOMLA 5 AND 6: PLEASE READ "INSTALL AND UPGRADE.txt" FIRST
==================================================================

Install pkg_uddeim_<version>.zip with the Joomla extension installer.
It contains the component, the modules, the plugins contentlink,
kunena, hooks, user, task, privacy and actionlog, and the plugin and
module that show uddeIM inside the Kunena forum. Then create a link in the
menu for registered users (set the access level to "Public" when you
plan to enable uddeIM's public frontend feature) to this component.

The "unzip1st" download contains every extension as a separate
package. Use the packages with the suffix "_j50" for Joomla 5 and 6:

com_uddeim_j50                    the main component
mod_uddeim_j50                    notifier module
mod_uddeim_simple_notifier_j50    legacy, icon with message count; use
                                  the layout "icon" of mod_uddeim
mod_uddeim_mailbox_j50            mailbox module
mod_uddeim_statistics_j50         statistics module
plug_uddeim_contentlink_j50       link to the compose form in content
plug_uddeim_kunena_j50            private messages in the Kunena forum
plug_uddeim_hooks_j50             legacy, only for older extensions that
                                  use the hooks of uddeIM
plug_uddeim_user_j50              removes the uddeIM data of a user when
                                  the Joomla account is deleted
plug_uddeim_privacy_j50           messages and settings of a user in the
                                  privacy requests of Joomla
plug_uddeim_actionlog_j50         actions of administrators and users in
                                  the action log of Joomla
plug_uddeim_task_j50              scheduled tasks: clean-up of messages
                                  and attachments, reminder e-mails
cb2_plug_pms_uddeim_j50           Community Builder: messages
cb2_plug_pms_uddeim_inbox_j50         "     inbox tab
cb2_plug_pms_uddeim_blocking_j50      "     blocking tab
cb2_plug_pms_uddeim_profilelink_j50   "     link on the profile page
plg_system_uddeimmodern_j50       uddeIM inside the Kunena forum
mod_uddeimmodern_j50              link to the inbox, also outside the forum
plug_uddeim_joomcck_j50           add-on for the extension JoomCCK
plug_uddeim_joomgallery_j50       add-on for the extension JoomGallery
plug_uddeim_hikashop_j50          add-on for the extension HikaShop
plug_uddeim_jem_j50               add-on for the extension JEM
plug_uddeim_jcomments_j50         add-on for the extension JComments
plug_uddeim_ats_j50               add-on for Akeeba Ticket System
plug_uddeim_chat_j50              chat window for private messages

Install the "cb2_" packages with the plugin installer of Community
Builder, all other packages with the Joomla extension installer.

The plugin for Kunena replaces "Kunena - UddeIM Integration" that came
with Kunena up to version 7.1. The Kunena team no longer develops it.

The descriptions below apply to the packages of all generations.


NOTE:
A package without "_" suffix can be used with Joomla 1.0 and 1.5 
only! The suffix "_j16" indicates that this package can be used 
with Joomla 1.6, 1.7 and 2.5. The suffix "_j30" indicates that 
this package can be used with Joomla 3.x, "_j40" with Joomla 4.x.
Community Builder ("cb_" and "cb2_") packages without a suffix are for
Joomla versions before Joomla 5.

com_uddeim        the main component for Joomla 1.0, 1.5
com_uddeim_j16    the main component for Joomla 1.6, 1.7, 2.5
com_uddeim_j30    the main component for Joomla 3.x
com_uddeim_j40    the main component for Joomla 4.x
com_uddeim_j50    the main component for Joomla 5.x, 6.x


com_uddeim                                            (COMPONENT)
------------------------------------------------------------------
com_uddeim        uddeIM - the main component


mod_uddeim                                               (MODULE)
------------------------------------------------------------------
A message notifier module. Install this module with the module
installer. The module shows new messages, with an optional
notification in a corner of the page and automatic refresh.


mod_uddeim_mailbox                                       (MODULE)
------------------------------------------------------------------
A mailbox module for uddeIM. Install this module with the 
module installer. The module shows some statistics and links 
to the inbox, outbox, trashcan, archive, settings and compose
form.
Note: This module does several database queries. Do not install
when you have performance problems on your server.


mod_uddeim_statistics                                    (MODULE)
------------------------------------------------------------------
A statistics module for uddeIM. Install this module with the 
module installer. The module shows some statistics about 
numbers of PMs written with uddeIM (all, last 7/30/365 days).
Note: This module does several database queries. Do not install
when you have performance problems on your server.


plug_uddeim_contentlink                           (MAMBOT/PLUGIN)
------------------------------------------------------------------
A content mambot/plugin which creates a simple link allowing to 
compose a message to a certain user. A short form opens on the same
page. A button in the Joomla editor inserts the link. It can also
show a button at articles, contacts and events of JEM, and tell
authors that their article is published. Update uddeIM itself
before this plugin. See "How do I link to a user from
an article?" in FAQ.md.


plug_uddeim_searchbot                             (MAMBOT/PLUGIN)
------------------------------------------------------------------
A search mambot/plugin which integrates uddeIM into Joomla
search. Note: It does not search inside obfuscated, encrypted or
encoded messages.
This plugin needs the classic Joomla search component (com_search).
It is no longer part of the current release, because uddeIM has its
own message search.


plug_uddeim_user                                         (PLUGIN)
------------------------------------------------------------------
Removes the uddeIM settings, blocks, contact lists and mailbox of
a user when the account is deleted in Joomla. Messages stay in the
mailboxes of other users. Optionally, new users get a welcome
message. Enable the plugin after installation.


plug_uddeim_kunena                                       (PLUGIN)
------------------------------------------------------------------
Uses uddeIM for private messages in the Kunena forum: links to
write a message, a link to the inbox and the number of unread
messages. A short form opens in the forum page. Update uddeIM itself
before this plugin, and enable the plugin after installation. It also
puts notices of the forum in the uddeIM inbox (Kunena 7.1 and 8).


plg_system_uddeimmodern                                  (PLUGIN)
------------------------------------------------------------------
Shows the pages of uddeIM inside the Kunena forum, with an Inbox item
in the forum menu and a message button below each post (in
development). Enable the plugin after installation.


mod_uddeimmodern                                         (MODULE)
------------------------------------------------------------------
A link to the inbox with the number of unread messages, also outside
the forum (in development).


plug_uddeim_joomcck                                      (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. A button at each record of JoomCCK to
write to its author, and the notices of JoomCCK in the uddeIM inbox.
Update uddeIM itself before this plugin, and enable the plugin after
installation.


plug_uddeim_joomgallery                                  (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. A button at each image of JoomGallery
to write to its owner. Update uddeIM itself before this plugin, and
enable the plugin after installation.


plug_uddeim_hikashop                                     (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. A button at each product of HikaShop
to ask the shop a question, and notices about orders in the uddeIM
inbox. Update uddeIM itself before this plugin, enable the plugin
after installation and choose the contact person of the shop.


plug_uddeim_jem                                          (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. Notices in the uddeIM inbox about
registrations, cancellations and the waiting list of events in JEM.
Update uddeIM itself before this plugin, and enable the plugin after
installation.


plug_uddeim_jcomments                                    (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. Notices in the uddeIM inbox when
someone replies to your comment in JComments. Update uddeIM itself
before this plugin, enable the plugin after installation and set the
layout "Tree" in JComments.


plug_uddeim_ats                                          (PLUGIN)
------------------------------------------------------------------
Add-on, not part of pkg_uddeim. Notices in the uddeIM inbox about
new tickets and replies in the helpdesk Akeeba Ticket System. Update
uddeIM itself before this plugin, and enable the plugin after
installation.


plug_uddeim_chat                                         (PLUGIN)
------------------------------------------------------------------
Not part of pkg_uddeim. A chat window on every page of the site for
users who are logged in, with their private messages as conversations.
Update uddeIM itself before this plugin, and enable the plugin after
installation. In the settings of uddeIM, set "Integration > Other
extensions may read messages" to "Only of the logged in user". Without
this setting there is no window. This is a release candidate.


plug_uddeim_privacy                                      (PLUGIN)
------------------------------------------------------------------
Adds the uddeIM data to the privacy requests of Joomla (Users >
Privacy). An export contains the messages, settings, contact lists
and blocks of the user. A removal deletes these, but messages stay
in the mailboxes of other users. Works for guests too, by their
e-mail address. Enable the plugin after installation.


plug_uddeim_actionlog                                    (PLUGIN)
------------------------------------------------------------------
Writes what administrators and users do in uddeIM to the action log
of Joomla (Users > User Actions Log): changed settings, delivered
and deleted messages, reports, blocks and more. Never the text of
messages. Enable the plugin after installation; its options choose
what is logged.


plug_uddeim_task                                         (PLUGIN)
------------------------------------------------------------------
Two routines for Joomla's scheduled tasks: clean up messages (with
the reminder e-mails for unread messages), and remove attachments
that no message uses. A new installation of the package enables the
plugin and makes the tasks. On other sites, choose "Set up the
scheduled tasks" in the Maintenance page of uddeIM.


plug_uddeim_hooks                                        (PLUGIN)
------------------------------------------------------------------
Legacy. A system plugin for the older uddeIM hooks. Please
refer to API.md in the DEVELOPER folder for more information.
Only older extensions that use registerHook() need it. New
extensions use the Joomla events of uddeIM, see API.md as well.


cb_plug_pms_uddeim                 (COMMUNITY BUILDER 1.x PLUGIN)
cb2_plug_pms_uddeim                (COMMUNITY BUILDER 2.x PLUGIN)
------------------------------------------------------------------
A plugin for the Community Builder that allows to send
a "Quick message" from a user's profile. Install this
with the plugin installer in CB. You have also to publish
and configure a tab in CB.

Note: The version for Community Builder 2.x uses the CAPTCHA of uddeIM
      and the delay between two messages.

Unpublish Community Builder's own plugin plug_pms_mypmspro ("Private
Message System"). It can also send messages through uddeIM, but it does
not follow the rules of uddeIM, such as blocked users.


cb_plug_pms_uddeim_inbox           (COMMUNITY BUILDER 1.x PLUGIN)
cb2_plug_pms_uddeim_inbox          (COMMUNITY BUILDER 2.x PLUGIN)
------------------------------------------------------------------
A plugin for the Community Builder that shows the content
of the inbox in a profile tab. Install this with the plugin 
installer in CB and you have also to publish and configure a 
tab in CB.


cb_plug_pms_uddeim_blocking        (COMMUNITY BUILDER 1.x PLUGIN)
cb2_plug_pms_uddeim_blocking       (COMMUNITY BUILDER 2.x PLUGIN)
------------------------------------------------------------------
This plugin adds a "Blocking" tab so you can block and unblock
users quite easy. Note that the same functionality is already
implemented in the uddeIM main component (to block a user
open a message and choose "block user", to unblock users open
the settings and choose the users you want to unblock).


cb_plug_pms_uddeim_profilelink     (COMMUNITY BUILDER 1.x PLUGIN)
cb2_plug_pms_uddeim_profilelink    (COMMUNITY BUILDER 2.x PLUGIN)
------------------------------------------------------------------
This plugin adds a simple link that points to the uddeIM compose 
page to the users' profile page (you may also use CB's field
substitution feature for that).


uddeim_templates                           (ADDITIONAL TEMPLATES)
------------------------------------------------------------------
Templates for uddeIM. Upload these templates into
\components\com_uddeim\templates\

