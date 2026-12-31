# Add-ons for uddeIM

Screenshots: [uddeIM](screenshots/README.md) · [Community Builder](screenshots/community-builder.md) · [Kunena](screenshots/kunena.md) · **Add-ons**  
[Back to the main page](../README.md)

An add-on connects uddeIM to another extension. The other extension does not have to change. There is also a [chat window](#chat-window), which works without another extension.

| Add-on for | Button to write a message | Notices in the inbox |
| --- | --- | --- |
| [JoomCCK](#joomcck) | At each record, to its author | Yes |
| [JoomGallery](#joomgallery) | At each image, to its owner | No |
| [HikaShop](#hikashop) | At each product, to the shop | Yes |
| [JEM](#jem) | Already in uddeIM itself | Yes |
| [JComments](#jcomments) | No | Yes |
| [Akeeba Ticket System](#akeeba-ticket-system) | No | Yes |

The pictures show the development version on Joomla 6, with invented names and messages. Select a picture to see it in full size.

## Installation

1. Install or update uddeIM. The add-ons need uddeIM 6.0 or later.
2. Install the file of the add-on with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin of the add-on.

The page **Modules and plugins** of uddeIM shows which add-ons are installed and enabled. When you use one of the extensions above, it also shows the add-on that you do not have yet. The chat window is always in the list.

New versions of the add-ons and the chat window appear in **System > Update > Extensions**, each on its own line. Select them together with uddeIM.

---

## JoomCCK

With [JoomCCK](https://github.com/JoomCoder-com/JoomCCK), an administrator builds sections such as a marketplace, a business directory or a job board, and users add records to them.

**What the add-on adds:**

- The button "Send the author a message" on the page of each record. The message starts with the title of the record, as a link.
- Notices of JoomCCK in the uddeIM inbox, for example about a new comment, a reply or an approved record. You choose which notices users get.

<a href="screenshots/joomcck.png"><img src="screenshots/joomcck.png" alt="An advertisement in JoomCCK with the button Send the author a message" width="700"></a>

The author sees the message and the notices in the inbox:

<a href="screenshots/joomcck-inbox.png"><img src="screenshots/joomcck-inbox.png" alt="The uddeIM inbox with a notice of JoomCCK about a comment and a message about the same advertisement" width="700"></a>

File: `plug_uddeim_joomcck_j50.zip` · Plugin: "uddeIM JoomCCK" · [More about this add-on](../integrations/joomcck/README.md)

---

## JoomGallery

[JoomGallery](https://github.com/JoomGalleryfriends/JoomGallery) is a photo gallery in which users can also add their own images.

**What the add-on adds:**

- The button "Send the owner a message" on the page of each image. The message starts with the title of the image, as a link. You choose the place of the button on the page.

<a href="screenshots/joomgallery.png"><img src="screenshots/joomgallery.png" alt="An image in JoomGallery with the button Send the owner a message" width="500"></a>

The message can be written in a window, without leaving the image:

<a href="screenshots/joomgallery-form.png"><img src="screenshots/joomgallery-form.png" alt="The short form for a message to the owner, in a window above the image" width="700"></a>

File: `plug_uddeim_joomgallery_j50.zip` · Plugin: "uddeIM JoomGallery" · [More about this add-on](../integrations/joomgallery/README.md)

---

## HikaShop

[HikaShop](https://www.hikashop.com/) is a web shop for Joomla.

**What the add-on adds:**

- The button "Ask a question about this product" on the page of each product. The message goes to the contact person of the shop and starts with the name of the product, as a link.
- A notice for the contact person about each new order.
- A notice for the customer when the status of an order changes, for example to "shipped".

After installation, choose the contact person of the shop in the options of the plugin.

<a href="screenshots/hikashop.png"><img src="screenshots/hikashop.png" alt="A product in HikaShop with the button Ask a question about this product" width="700"></a>

The contact person sees the question and the new order in the inbox:

<a href="screenshots/hikashop-inbox.png"><img src="screenshots/hikashop-inbox.png" alt="The uddeIM inbox of the shop with a notice about a new order and a question about a product" width="700"></a>

File: `plug_uddeim_hikashop_j50.zip` · Plugin: "uddeIM HikaShop" · [More about this add-on](../integrations/hikashop/README.md)

---

## JEM

[JEM](https://www.joomlaeventmanager.net) is an event calendar in which users can register for events.

**What the add-on adds:**

- Notices for the attendee: a place, the waiting list, a place from the waiting list, a cancellation or an invitation.
- Notices for the organiser of the event about registrations, cancellations and the waiting list, with the comment of the attendee.

You choose which of these notices users get. The button at an event to write to its organiser does not need this add-on: it is in the plugin "uddeIM Content Link" of uddeIM, see [the main page](../README.md#jem-integration).

The attendee sees that a place became free:

<a href="screenshots/jem-inbox.png"><img src="screenshots/jem-inbox.png" alt="The uddeIM inbox of an attendee with notices of JEM about the waiting list and a place" width="700"></a>

The organiser sees who registered:

<a href="screenshots/jem-organiser.png"><img src="screenshots/jem-organiser.png" alt="The uddeIM inbox of the organiser with notices of JEM about two attendees" width="700"></a>

File: `plug_uddeim_jem_j50.zip` · Plugin: "uddeIM JEM" · [More about this add-on](../integrations/jem/README.md)

---

## JComments

[JComments](https://github.com/exstreme/Jcomments-4) adds comments to articles and to items of many other extensions.

**What the add-on adds:**

- A notice when someone replies to your comment, with the start of the reply and a link to it.
- Optionally, a notice for the author of the article about each new comment.

There is only a button to reply when JComments shows the comments in a tree. Set **Layout** to "Tree" in the options of JComments.

Mark replies to the comment of Lotte:

<a href="screenshots/jcomments-reply.png"><img src="screenshots/jcomments-reply.png" alt="Two comments below an article, the second is a reply to the first" width="700"></a>

Lotte sees it in the inbox:

<a href="screenshots/jcomments-notice.png"><img src="screenshots/jcomments-notice.png" alt="A notice of JComments in uddeIM: Mark Visser replied to your comment, with the text and a link" width="700"></a>

File: `plug_uddeim_jcomments_j50.zip` · Plugin: "uddeIM JComments" · [More about this add-on](../integrations/jcomments/README.md)

---

## Akeeba Ticket System

With [Akeeba Ticket System](https://www.akeeba.com/products/ats.html), a helpdesk for Joomla, users open tickets and the support staff answers them.

**What the add-on adds:**

- A notice for the customer when someone replies to the ticket.
- A notice for the support staff about a new ticket and about each reply of the customer.

Internal notes of the support staff never give a notice.

Lotte and Mark opened a ticket, and Sanne of the support staff sees it in the inbox:

<a href="screenshots/ats-staff.png"><img src="screenshots/ats-staff.png" alt="The inbox of a member of the support staff with notices about two new tickets" width="700"></a>

Lotte gets a notice about the answer:

<a href="screenshots/ats-notice.png"><img src="screenshots/ats-notice.png" alt="A notice of the helpdesk in uddeIM: Sanne de Boer replied to the ticket, with a link" width="700"></a>

File: `plug_uddeim_ats_j50.zip` · Plugin: "uddeIM Akeeba Ticket System" · [More about this add-on](../integrations/ats/README.md)

---

## Chat window

A button in the corner of every page, for users who are logged in, opens a small window with their private messages as conversations. This is a release candidate.

**What it adds:**

- Users read and answer messages without leaving the page. Every message is a normal uddeIM message, so it is also in the inbox and outbox, and the same rules apply.
- Users can start a conversation, delete and report a message, block somebody and add emoji. They can turn the window off for themselves.
- The buttons of uddeIM and its add-ons to write a message open the conversation in the window.

New messages do not arrive at once: the browser asks the site for them. The administrator chooses how often.

**Good to know:** the window needs the setting **Integration > Other extensions may read messages** of uddeIM. It is on **Only of the logged in user** by default. With **No** there is no window.

<a href="screenshots/chat.png"><img src="screenshots/chat.png" alt="A topic in the forum with the chat window open, with a conversation between Laura and Tom" width="700"></a>

File: `plug_uddeim_chat_j50.zip` · Plugin: "uddeIM Chat" · [More about the chat window](../plugins/plug_uddeim_chat/README.md)
