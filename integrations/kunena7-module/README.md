# uddeIM Modern inbox module

A site module (`mod_uddeimmodern`) that shows one link to the uddeIM inbox with the number of unread messages. It is in development; there is no public release. It is part of `pkg_uddeim_<version>.zip`, and is not published after the installation.

It works without Kunena and without the plugin [`plg_system_uddeimmodern`](../kunena7/README.md). It uses no iframe and no window, and needs no JavaScript.

## Requirements

Joomla 5.4 or 6, PHP 8.1 or later, and a version of uddeIM with `getInboxSummary()` in the API.

## Settings

1. uddeIM settings: choose the template `modern`.
2. uddeIM settings: set "Other extensions may read messages" to "Only of the logged in user".
3. Publish the module in a position of your template, and choose its pages.

Without the first two settings the module shows nothing, and no title either. The same goes for guests, blocked users, and users who are locked or banned in uddeIM.

When several of these modules are published on one page, only the first one is shown.

The texts are in English and Dutch. Faults are written to the uddeIM log.
