# Historical uddeIM source

This directory keeps the source of earlier uddeIM generations for reference. It is not developed further, and it is not part of the current installation packages.

The current source, for Joomla 5 and Joomla 6, is at the top level of the repository, in the directories ending in `_j50`.

| Directory | Platform |
| --- | --- |
| `original/` | Joomla 1.0 and 1.5 |
| `j16/` | Joomla 1.6, 1.7 and 2.5 |
| `j30/` | Joomla 3.x |
| `j40/` | Joomla 4.x |
| `community-builder/` | Community Builder 1.x (`cb_`) and 2.x (`cb2_`) plugins from before the `_j50` generation |

The directory names inside these folders are unchanged. Copyright and licence notices in the files still apply.

## History

The directories were moved here from the top level of the repository without changing any file. To see the history of a file from before the move, use:

```
git log --follow -- legacy/j30/com_uddeim_j30/script.php
```
