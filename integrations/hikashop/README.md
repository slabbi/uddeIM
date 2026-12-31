# uddeIM for HikaShop

An add-on that connects uddeIM to [HikaShop](https://www.hikashop.com/), a web shop for Joomla.

- **The button "Ask a question about this product"** on the page of each product. It opens a short form on the same page. The message goes to the contact person of the shop and starts with the name of the product, as a link; the user can switch this off in the form.
- **A notice about each new order** for the contact person, also when the order is not paid yet.
- **A notice for the customer** when the status of an order changes, with a link to the order.

You do not have to change HikaShop. Its e-mails stay the same.

<a href="../../docs/screenshots/hikashop.png"><img src="../../docs/screenshots/hikashop.png" alt="A product in HikaShop with the button Ask a question about this product" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_hikashop_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Open the plugin "uddeIM HikaShop", choose the contact person of the shop and enable the plugin.

In the options you can also switch each part off. New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- Without a contact person, there is no button and no notice about new orders.
- Guests do not see the button, and neither do users who may not write to the contact person because of the groups.
- Normally, the customer gets a notice when HikaShop also sends an e-mail about the status. You can change this to each change of the status.
- Customers without an account on the site have no inbox. They only get the e-mails of HikaShop.
- The link in the notice about a new order opens the order in the administrator, so the contact person needs access to it.

Tested with HikaShop Starter 6.8.6 on Joomla 5.4.12 and 6.2.2.
