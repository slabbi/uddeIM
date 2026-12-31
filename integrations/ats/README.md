# uddeIM for Akeeba Ticket System

An add-on that puts notices of [Akeeba Ticket System](https://www.akeeba.com/products/ats.html), a helpdesk for Joomla, in the uddeIM inbox.

- **For the customer**: someone replied to the ticket, or the support staff opened a ticket for this user.
- **For the support staff**: a customer opened a ticket or replied to it.

Each notice has the title of the ticket and a link to it, in the language of the reader. You do not have to change Akeeba Ticket System. Its e-mails stay the same.

<a href="../../docs/screenshots/ats-staff.png"><img src="../../docs/screenshots/ats-staff.png" alt="The inbox of a member of the support staff with notices about two new tickets" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_ats_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin "uddeIM Akeeba Ticket System". In its options you choose who gets notices.

New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- Internal notes of the support staff never give a notice. The text of a post is not in the notice either, because a ticket can contain passwords.
- One unread notice for each ticket is enough. After you read it, the next reply gives a new one.
- The support staff are the users who may manage the category of the ticket. The options of Akeeba Ticket System about e-mails count here too: **Notify** and **Exclude support staff** in a category, and only the assigned member for an assigned ticket.
- There is no notice about your own posts, a changed post or an automatic post, when you block the author in uddeIM, or when you may not see the category. A customer gets no notice about an unpublished post, also not when it is published later.

Tested with Akeeba Ticket System Core 5.6.2 on Joomla 5.4.12 and 6.2.2. It needs version 5.6 or later. The Professional version is not tested.
