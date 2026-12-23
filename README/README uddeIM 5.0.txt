For installation and upgrade see "INSTALL AND UPGRADE.txt".

uddeIM 5.x is based on version 4.x and recoded to run on Joomla 5
and 6 only.

Because of the strict namespace requirements this code is not 
backward compatible to earlier Joomla versions.

Earlier libraries included in v4.x have been removed so there are 
only the two libs included for use with Joomla 5:
- admin.uddeimlib50.php
- uddeimlib50.php

The many version checks within the different files have not been 
removed, but the admin.uddeimlib.php, which selects the right 
library, is gone.
uddeimlib.php is kept for older Community Builder plugins that still
load it. The plugins in this package use uddeimlib50.php.

for the backend styling there is a new admin.uddeim5.css file,
which takes the new backend styling and now is placed in an 
admin folder within the templates folder.

if you want to create your own admin css within a special 
template schema you must also name it admin.uddeim5.css
(the script first looks in the template folders)

Also all old modules and plugins have been removed.

Premium files must not be installed separately and are included
in the main package.

The Postbox Plugin is still experimental. Use it on your own risk!

Attachments are stored in /images/uddeimfiles. A new installation
creates this folder with the files "index.html" and ".htaccess", so
people cannot access files directly. The ".htaccess" file only works
on web servers that support it, such as Apache. On other servers block
access to this folder in the server configuration.

The FAQ was written for uddeIM 4.0 and Joomla 1.0 to 3.

Have Fun

