# uddeIM for JoomGallery

An add-on that connects uddeIM to [JoomGallery](https://github.com/JoomGalleryfriends/JoomGallery), a photo gallery for Joomla.

**The button "Send the owner a message"** is on the page of each image. It opens a short form on the same page. The message starts with the title of the image, as a link; the user can switch this off in the form.

You do not have to change JoomGallery, and you do not have to create a module.

<a href="../../docs/screenshots/joomgallery.png"><img src="../../docs/screenshots/joomgallery.png" alt="An image in JoomGallery with the button Send the owner a message" width="700"></a>

## Installation

1. Install or update uddeIM. The add-on needs uddeIM 6.0 or later.
2. Install `plug_uddeim_joomgallery_j50.zip` with the Joomla extension installer. It is in the unzip-first download, not in `pkg_uddeim_<version>.zip`.
3. Enable the plugin "uddeIM JoomGallery".

In the options you can choose the place of the button and how the form opens. New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

## Good to know

- There is no button for guests, at your own images, when you may not write to the owner because of the groups, and when the settings of JoomGallery hide the owner.
- For an image in a category with a password, the button works, but the message does not contain the title of the image.
- A template that replaces the image page of JoomGallery must keep its module positions `jg_image_top`, `jg_image_bottom`, `jg_image_before_info` and `jg_image_after_info`.

Tested with JoomGallery 4.5.0 on Joomla 5.4.12 and 6.2.2.
