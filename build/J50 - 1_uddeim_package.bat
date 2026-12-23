set path=%path%;"C:\Program Files (x86)\WinZip"
set uddeim=uddeIM_5.6

md %uddeIM%_j50_unzip1st
xcopy /e "..\github\uddeIM-github\DEVELOPER"							"%uddeIM%_j50_unzip1st\DEVELOPER\"
xcopy /e "..\github\uddeIM-github\LANGUAGES"							"%uddeIM%_j50_unzip1st\LANGUAGES\"
xcopy /e "..\github\uddeIM-github\LICENSES"								"%uddeIM%_j50_unzip1st\LICENSES\"
xcopy /e "..\github\uddeIM-github\README"								"%uddeIM%_j50_unzip1st\README\"
xcopy /e "..\github\uddeIM-github\integrations\community-builder\cb2_plug_pms_uddeim"				"%uddeIM%_j50_unzip1st\cb2_plug_pms_uddeim_j50\"
xcopy /e "..\github\uddeIM-github\integrations\community-builder\cb2_plug_pms_uddeim_blocking"		"%uddeIM%_j50_unzip1st\cb2_plug_pms_uddeim_blocking_j50\"
xcopy /e "..\github\uddeIM-github\integrations\community-builder\cb2_plug_pms_uddeim_inbox"		"%uddeIM%_j50_unzip1st\cb2_plug_pms_uddeim_inbox_j50\"
xcopy /e "..\github\uddeIM-github\integrations\community-builder\cb2_plug_pms_uddeim_profilelink"	"%uddeIM%_j50_unzip1st\cb2_plug_pms_uddeim_profilelink_j50\"
xcopy /e "..\github\uddeIM-github\components\com_uddeim"						"%uddeIM%_j50_unzip1st\com_uddeim_j50\"
xcopy /e "..\github\uddeIM-github\modules\mod_uddeim"						"%uddeIM%_j50_unzip1st\mod_uddeim_j50\"
xcopy /e "..\github\uddeIM-github\modules\mod_uddeim_mailbox"				"%uddeIM%_j50_unzip1st\mod_uddeim_mailbox_j50\"
xcopy /e "..\github\uddeIM-github\modules\mod_uddeim_simple_notifier"		"%uddeIM%_j50_unzip1st\mod_uddeim_simple_notifier_j50\"
xcopy /e "..\github\uddeIM-github\modules\mod_uddeim_statistics"			"%uddeIM%_j50_unzip1st\mod_uddeim_statistics_j50\"
xcopy /e "..\github\uddeIM-github\packages\pkg_uddeim_search"				"%uddeIM%_j50_unzip1st\pkg_uddeim_search_j50\"
xcopy /e "..\github\uddeIM-github\plugins\plug_uddeim_contentlink"			"%uddeIM%_j50_unzip1st\plug_uddeim_contentlink_j50\"
xcopy /e "..\github\uddeIM-github\plugins\plug_uddeim_hooks"				"%uddeIM%_j50_unzip1st\plug_uddeim_hooks_j50\"
xcopy /e "..\github\uddeIM-github\plugins\plug_uddeim_user"				"%uddeIM%_j50_unzip1st\plug_uddeim_user_j50\"
xcopy /e "..\github\uddeIM-github\plugins\plug_uddeim_searchbot"			"%uddeIM%_j50_unzip1st\plug_uddeim_searchbot_j50\"
echo. >	"%uddeIM%_j50_unzip1st\%uddeIM%.txt"
rem copy     "..\github\uddeIM-github\MANUALS\FAQ.pdf"					"%uddeIM%_j50_unzip1st\"							

pause
