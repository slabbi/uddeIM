# Historical uddeIM source

This directory keeps the source of earlier uddeIM generations for reference. It is not developed further, and it is not part of the current installation packages.

The current source, for Joomla 5 and Joomla 6, is in `components/`, `modules/`, `plugins/` and `integrations/` at the top level of the repository.

| Extensions | Platform |
| --- | --- |
| `original/` | Joomla 1.0 and 1.5 |
| `j16/` | Joomla 1.6, 1.7 and 2.5 |
| `j30/` | Joomla 3.x |
| `j40/` | Joomla 4.x |
| `j50/` | Joomla 5.x: the search package and the Searchbot plugin. They need the classic Joomla search component (`com_search`), which Joomla itself no longer contains. uddeIM now has its own message search. |
| `community-builder/` | Community Builder 1.x (`cb_`) and 2.x (`cb2_`) plugins from before Joomla 5 |

| Other files | Contents |
| --- | --- |
| `premium/` | The former premium plugins for older uddeIM versions. Their features are now part of the component, so do not copy these files to a current site. |
| `MANUALS/` | The FAQ of 2017 for Joomla 1.0 to 3, as a PDF and as the Word source. The [current FAQ](../README/FAQ.md) replaces it for Joomla 5 and 6. |
| `EXTRAS/` | Description of the former premium plugins |
| `3rd party/` | Extensions by other authors for old Joomla versions: AdsManager, JoomSEF, sh404SEF and the first versions of the Simple Notifier module |
| `TRANSLATIONS/` | A French language package for Joomla 2.5 and the tools that converted language files to UTF-8. Do not install the package on a current site: it replaces the current French file with an old one. |
| `TOOLS/` | Scripts that synchronised and packaged the historical source. Run `sync` from the top level of the repository. |

The directory names inside these folders are unchanged. Copyright and licence notices in the files still apply.

## History

The directories were moved here from the top level of the repository without changing the source files. To see the history of a file from before the move, use:

```
git log --follow -- legacy/j30/com_uddeim_j30/script.php
```
