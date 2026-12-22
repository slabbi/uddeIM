@echo off

echo This script syncs J1.6 and 3.0 code basis.
echo.
echo.
pause

@echo on

rem =====================================================================================

copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\tcplc\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\noir\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\monorange\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\monopink\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\monogram\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\monoblue\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\modernblue\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\uddeIMtemplates\trunk\uddeim_templates\default_ex\css\
copy /b .\legacy\original\com_uddeim\templates\default\css\admin.uddeim.* 		.\..\..\slabbi\com_uddeim\premium\templates\default_ex_pink\css\

rem =====================================================================================

copy /b .\legacy\original\com_uddeim\js\*.js 									.\legacy\j16\com_uddeim_j16\site\js\
copy /b .\legacy\original\com_uddeim\language\*.php				 				.\legacy\j16\com_uddeim_j16\admin\language\
copy /b .\legacy\original\com_uddeim\language.utf8\*.php					 	.\legacy\j16\com_uddeim_j16\admin\language.utf8\
copy /b .\legacy\original\com_uddeim\ReCaptcha\*.php							.\legacy\j16\com_uddeim_j16\site\ReCaptcha\
copy /b .\legacy\original\com_uddeim\ReCaptcha\RequestMethod\*.php				.\legacy\j16\com_uddeim_j16\site\ReCaptcha\RequestMethod\

copy /b .\legacy\original\com_uddeim\admin*.php							 		.\legacy\j16\com_uddeim_j16\admin\
copy /b .\legacy\original\com_uddeim\config.class.php 							.\legacy\j16\com_uddeim_j16\admin\
copy /b .\legacy\original\com_uddeim\toolbar.uddeim.php						 	.\legacy\j16\com_uddeim_j16\admin\

copy /b .\legacy\original\com_uddeim\templates\images\*.* 						.\legacy\j16\com_uddeim_j16\site\templates\images\
copy /b .\legacy\original\com_uddeim\templates\default\*.* 						.\legacy\j16\com_uddeim_j16\site\templates\default\
copy /b .\legacy\original\com_uddeim\templates\default\animated\*.* 			.\legacy\j16\com_uddeim_j16\site\templates\default\animated\
copy /b .\legacy\original\com_uddeim\templates\default\animated-extended\*.* 	.\legacy\j16\com_uddeim_j16\site\templates\default\animated-extended\
copy /b .\legacy\original\com_uddeim\templates\default\css\*.* 					.\legacy\j16\com_uddeim_j16\site\templates\default\css\
copy /b .\legacy\original\com_uddeim\templates\default\images\*.* 				.\legacy\j16\com_uddeim_j16\site\templates\default\images\

copy /b .\legacy\original\com_uddeim\archive.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\autoload.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\bbparser.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\captcha.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\captcha15.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\cb_extra.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\crypt.class.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\getpiclink.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\inbox.php 				.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\includes.db.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\includes.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\index.html				.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\json.php 				.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\monofont.ttf 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\outbox.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\recaptchalib.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\trashcan.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\uddeim.api.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\uddeim.php 			.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\uddeim_igoogle.xml 	.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\uddeimlib*.php 		.\legacy\j16\com_uddeim_j16\site\
copy /b .\legacy\original\com_uddeim\userlists.php 			.\legacy\j16\com_uddeim_j16\site\

copy /b .\legacy\original\mod_uddeim\mod_uddeim.php			.\legacy\j16\mod_uddeim_j16\
copy /b .\legacy\original\mod_uddeim\mod_uddeim\*.*			.\legacy\j16\mod_uddeim_j16\mod_uddeim\

copy /b .\legacy\original\mod_uddeim_mailbox\mod_uddeim_mailbox.php 		.\legacy\j16\mod_uddeim_mailbox_j16\
copy /b .\legacy\original\mod_uddeim_statistics\mod_uddeim_statistics.php 	.\legacy\j16\mod_uddeim_statistics_j16\
copy /b .\legacy\original\plug_uddeim_contentlink\uddeim_contentlink.php 	.\legacy\j16\plug_uddeim_contentlink_j16\
copy /b .\legacy\original\plug_uddeim_searchbot\uddeim_searchbot.php 		.\legacy\j16\plug_uddeim_searchbot_j16\

rem =====================================================================================

copy /b .\legacy\original\com_uddeim\js\*.js 									.\legacy\j30\com_uddeim_j30\site\js\
copy /b .\legacy\original\com_uddeim\language\*.php 							.\legacy\j30\com_uddeim_j30\admin\language\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\en-GB\					.\legacy\j30\com_uddeim_j30\admin\language\en-GB\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\es-ES\					.\legacy\j30\com_uddeim_j30\admin\language\es-ES\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\sv-SE\					.\legacy\j30\com_uddeim_j30\admin\language\sv-SE\
copy /b .\legacy\original\com_uddeim\language.utf8\*.php 						.\legacy\j30\com_uddeim_j30\admin\language.utf8\
copy /b .\legacy\original\com_uddeim\ReCaptcha\*.php							.\legacy\j30\com_uddeim_j30\site\ReCaptcha\
copy /b .\legacy\original\com_uddeim\ReCaptcha\RequestMethod\*.php				.\legacy\j30\com_uddeim_j30\site\ReCaptcha\RequestMethod\

copy /b .\legacy\original\com_uddeim\admin*.php		 							.\legacy\j30\com_uddeim_j30\admin\
copy /b .\legacy\original\com_uddeim\config.class.php 							.\legacy\j30\com_uddeim_j30\admin\
copy /b .\legacy\original\com_uddeim\toolbar.uddeim.php 						.\legacy\j30\com_uddeim_j30\admin\

copy /b .\legacy\original\com_uddeim\templates\images\*.* 						.\legacy\j30\com_uddeim_j30\site\templates\images\
copy /b .\legacy\original\com_uddeim\templates\default\*.* 						.\legacy\j30\com_uddeim_j30\site\templates\default\
copy /b .\legacy\original\com_uddeim\templates\default\animated\*.* 			.\legacy\j30\com_uddeim_j30\site\templates\default\animated\
copy /b .\legacy\original\com_uddeim\templates\default\animated-extended\*.* 	.\legacy\j30\com_uddeim_j30\site\templates\default\animated-extended\
copy /b .\legacy\original\com_uddeim\templates\default\css\*.* 					.\legacy\j30\com_uddeim_j30\site\templates\default\css\
copy /b .\legacy\original\com_uddeim\templates\default\images\*.* 				.\legacy\j30\com_uddeim_j30\site\templates\default\images\

copy /b .\legacy\original\com_uddeim\archive.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\autoload.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\bbparser.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\captcha.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\captcha15.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\cb_extra.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\crypt.class.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\getpiclink.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\inbox.php 				.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\includes.db.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\includes.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\index.html				.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\json.php 				.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\monofont.ttf 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\outbox.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\recaptchalib.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\trashcan.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\uddeim.api.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\uddeim.php 			.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\uddeim_igoogle.xml 	.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\uddeimlib*.php 		.\legacy\j30\com_uddeim_j30\site\
copy /b .\legacy\original\com_uddeim\userlists.php 			.\legacy\j30\com_uddeim_j30\site\

copy /b .\legacy\original\mod_uddeim\mod_uddeim.php			.\legacy\j30\mod_uddeim_j30\
copy /b .\legacy\original\mod_uddeim\mod_uddeim\*.*			.\legacy\j30\mod_uddeim_j30\mod_uddeim\

copy /b .\legacy\original\mod_uddeim_mailbox\mod_uddeim_mailbox.php 		.\legacy\j30\mod_uddeim_mailbox_j30\
copy /b .\legacy\original\mod_uddeim_statistics\mod_uddeim_statistics.php 	.\legacy\j30\mod_uddeim_statistics_j30\
copy /b .\legacy\original\plug_uddeim_contentlink\uddeim_contentlink.php 	.\legacy\j30\plug_uddeim_contentlink_j30\
copy /b .\legacy\original\plug_uddeim_searchbot\uddeim_searchbot.php 		.\legacy\j30\plug_uddeim_searchbot_j30\

rem ===================================================================================== ENGLISH ONLY

copy /b .\legacy\j16\com_uddeim_j16\admin\							.\legacy\j16\com_uddeim_j16_english_only\admin\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\eng*.php		.\legacy\j16\com_uddeim_j16_english_only\admin\language\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\index.*			.\legacy\j16\com_uddeim_j16_english_only\admin\language\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\en-GB\			.\legacy\j16\com_uddeim_j16_english_only\admin\language\en-GB\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\es-ES\			.\legacy\j16\com_uddeim_j16_english_only\admin\language\es-ES\
copy /b .\legacy\j16\com_uddeim_j16\admin\language\sv-SE\			.\legacy\j16\com_uddeim_j16_english_only\admin\language\sv-SE\
copy /b .\legacy\j16\com_uddeim_j16\admin\language.utf8\eng*.php	.\legacy\j16\com_uddeim_j16_english_only\admin\language.utf8\
copy /b .\legacy\j16\com_uddeim_j16\admin\language.utf8\index.*	.\legacy\j16\com_uddeim_j16_english_only\admin\language.utf8\
copy /b .\legacy\j16\com_uddeim_j16\admin\sql\						.\legacy\j16\com_uddeim_j16_english_only\admin\sql\
copy /b .\legacy\j16\com_uddeim_j16\admin\sql\updates\				.\legacy\j16\com_uddeim_j16_english_only\admin\sql\updates\
copy /b .\legacy\j16\com_uddeim_j16\ReCaptcha\*.php				.\legacy\j16\com_uddeim_j16_english_only\site\ReCaptcha\
copy /b .\legacy\j16\com_uddeim_j16\ReCaptcha\RequestMethod\*.php	.\legacy\j16\com_uddeim_j16_english_only\site\ReCaptcha\RequestMethod\

copy /b .\legacy\original\com_uddeim\templates\images\*.* 						.\legacy\j16\com_uddeim_j16_english_only\site\templates\images\
copy /b .\legacy\original\com_uddeim\templates\default\*.* 						.\legacy\j16\com_uddeim_j16_english_only\site\templates\default\
copy /b .\legacy\original\com_uddeim\templates\default\animated\*.* 			.\legacy\j16\com_uddeim_j16_english_only\site\templates\default\animated\
copy /b .\legacy\original\com_uddeim\templates\default\animated-extended\*.* 	.\legacy\j16\com_uddeim_j16_english_only\site\templates\default\animated-extended\
copy /b .\legacy\original\com_uddeim\templates\default\css\*.* 					.\legacy\j16\com_uddeim_j16_english_only\site\templates\default\css\
copy /b .\legacy\original\com_uddeim\templates\default\images\*.* 				.\legacy\j16\com_uddeim_j16_english_only\site\templates\default\images\

copy /b .\legacy\j16\com_uddeim_j16\site\							.\legacy\j16\com_uddeim_j16_english_only\site\
copy /b .\legacy\j16\com_uddeim_j16\site\js\						.\legacy\j16\com_uddeim_j16_english_only\site\js\
copy /b .\legacy\j16\com_uddeim_j16\site\language\en-GB\			.\legacy\j16\com_uddeim_j16_english_only\site\language\en-GB\
copy /b .\legacy\j16\com_uddeim_j16\site\language\es-ES\			.\legacy\j16\com_uddeim_j16_english_only\site\language\es-ES\
copy /b .\legacy\j16\com_uddeim_j16\site\language\sv-SE\			.\legacy\j16\com_uddeim_j16_english_only\site\language\sv-SE\
copy /b .\legacy\j16\com_uddeim_j16\site\views\select\tmpl\		.\legacy\j16\com_uddeim_j16_english_only\site\views\select\tmpl\

copy /b .\legacy\j16\com_uddeim_j16\*.*							.\legacy\j16\com_uddeim_j16_english_only\

rem ===================================================================================== JOOMLA 3.0

copy /b .\legacy\j16\com_uddeim_j16\script.php						.\legacy\j30\com_uddeim_j30\
copy /b .\legacy\j16\com_uddeim_j16\admin\access.xml				.\legacy\j30\com_uddeim_j30\admin\
copy /b .\legacy\j16\com_uddeim_j16\admin\config.xml				.\legacy\j30\com_uddeim_j30\admin\

copy /b .\legacy\j16\com_uddeim_j16\admin\sql\						.\legacy\j30\com_uddeim_j30\admin\sql\
copy /b .\legacy\j16\com_uddeim_j16\admin\sql\updates\				.\legacy\j30\com_uddeim_j30\admin\sql\updates\

rem ===================================================================================== CB 2.0

copy /b .\legacy\community-builder\cb_plug_pms_uddeim\*.php						.\legacy\community-builder\cb2_plug_pms_uddeim\
copy /b .\legacy\community-builder\cb_plug_pms_uddeim_blocking\*.php				.\legacy\community-builder\cb2_plug_pms_uddeim_blocking\
copy /b .\legacy\community-builder\cb_plug_pms_uddeim_inbox\*.php				.\legacy\community-builder\cb2_plug_pms_uddeim_inbox\
copy /b .\legacy\community-builder\cb_plug_pms_uddeim_profilelink\*.php			.\legacy\community-builder\cb2_plug_pms_uddeim_profilelink\

pause
