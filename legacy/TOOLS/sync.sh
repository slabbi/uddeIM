#!/bin/sh

echo This script syncs J1.6 and 3.0 code basis.
echo
echo

# =====================================================================================

cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/tcplc/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/noir/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/monorange/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/monopink/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/monogram/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/monoblue/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/modernblue/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../uddeIMtemplates/trunk/uddeim_templates/default_ex/css/
cp -vr ./legacy/original/com_uddeim/templates/default/css/admin.uddeim.* 		./../../slabbi/com_uddeim/premium/templates/default_ex_pink/css/

# =====================================================================================

cp -vr ./legacy/original/com_uddeim/js/*.js 									./legacy/j16/com_uddeim_j16/site/js/
cp -vr ./legacy/original/com_uddeim/language/*.php				 				./legacy/j16/com_uddeim_j16/admin/language/
cp -vr ./legacy/original/com_uddeim/language.utf8/*.php					 	./legacy/j16/com_uddeim_j16/admin/language.utf8/
cp -vr ./legacy/original/com_uddeim/ReCaptcha/*.php							./legacy/j16/com_uddeim_j16/site/ReCaptcha/
cp -vr ./legacy/original/com_uddeim/ReCaptcha/RequestMethod/*.php				./legacy/j16/com_uddeim_j16/site/ReCaptcha/RequestMethod/

cp -vr ./legacy/original/com_uddeim/admin*.php							 		./legacy/j16/com_uddeim_j16/admin/
cp -vr ./legacy/original/com_uddeim/config.class.php 							./legacy/j16/com_uddeim_j16/admin/
cp -vr ./legacy/original/com_uddeim/toolbar.uddeim.php						 	./legacy/j16/com_uddeim_j16/admin/

cp -vr ./legacy/original/com_uddeim/templates/images/*.* 						./legacy/j16/com_uddeim_j16/site/templates/images/
cp -vr ./legacy/original/com_uddeim/templates/default/*.* 						./legacy/j16/com_uddeim_j16/site/templates/default/
cp -vr ./legacy/original/com_uddeim/templates/default/animated/*.* 			./legacy/j16/com_uddeim_j16/site/templates/default/animated/
cp -vr ./legacy/original/com_uddeim/templates/default/animated-extended/*.* 	./legacy/j16/com_uddeim_j16/site/templates/default/animated-extended/
cp -vr ./legacy/original/com_uddeim/templates/default/css/*.* 					./legacy/j16/com_uddeim_j16/site/templates/default/css/
cp -vr ./legacy/original/com_uddeim/templates/default/images/*.* 				./legacy/j16/com_uddeim_j16/site/templates/default/images/

cp -vr ./legacy/original/com_uddeim/archive.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/autoload.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/bbparser.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/captcha.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/captcha15.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/cb_extra.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/crypt.class.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/getpiclink.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/inbox.php 				./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/includes.db.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/includes.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/index.html				./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/json.php 				./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/monofont.ttf 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/outbox.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/recaptchalib.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/trashcan.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/uddeim.api.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/uddeim.php 			./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/uddeim_igoogle.xml 	./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/uddeimlib*.php 		./legacy/j16/com_uddeim_j16/site/
cp -vr ./legacy/original/com_uddeim/userlists.php 			./legacy/j16/com_uddeim_j16/site/

cp -vr ./legacy/original/mod_uddeim/mod_uddeim.php			./legacy/j16/mod_uddeim_j16/
cp -vr ./legacy/original/mod_uddeim/mod_uddeim/*.*			./legacy/j16/mod_uddeim_j16/mod_uddeim/

cp -vr ./legacy/original/mod_uddeim_mailbox/mod_uddeim_mailbox.php 		./legacy/j16/mod_uddeim_mailbox_j16/
cp -vr ./legacy/original/mod_uddeim_statistics/mod_uddeim_statistics.php 	./legacy/j16/mod_uddeim_statistics_j16/
cp -vr ./legacy/original/plug_uddeim_contentlink/uddeim_contentlink.php 	./legacy/j16/plug_uddeim_contentlink_j16/
cp -vr ./legacy/original/plug_uddeim_searchbot/uddeim_searchbot.php 		./legacy/j16/plug_uddeim_searchbot_j16/

# =====================================================================================

cp -vr ./legacy/original/com_uddeim/js/*.js 									./legacy/j30/com_uddeim_j30/site/js/
cp -vr ./legacy/original/com_uddeim/language/*.php 							./legacy/j30/com_uddeim_j30/admin/language/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/en-GB/					./legacy/j30/com_uddeim_j30/admin/language/en-GB/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/es-ES/					./legacy/j30/com_uddeim_j30/admin/language/es-ES/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/sv-SE/					./legacy/j30/com_uddeim_j30/admin/language/sv-SE/
cp -vr ./legacy/original/com_uddeim/language.utf8/*.php 						./legacy/j30/com_uddeim_j30/admin/language.utf8/
cp -vr ./legacy/original/com_uddeim/ReCaptcha/*.php							./legacy/j30/com_uddeim_j30/site/ReCaptcha/
cp -vr ./legacy/original/com_uddeim/ReCaptcha/RequestMethod/*.php				./legacy/j30/com_uddeim_j30/site/ReCaptcha/RequestMethod/

cp -vr ./legacy/original/com_uddeim/admin*.php		 							./legacy/j30/com_uddeim_j30/admin/
cp -vr ./legacy/original/com_uddeim/config.class.php 							./legacy/j30/com_uddeim_j30/admin/
cp -vr ./legacy/original/com_uddeim/toolbar.uddeim.php 						./legacy/j30/com_uddeim_j30/admin/

cp -vr ./legacy/original/com_uddeim/templates/images/*.* 						./legacy/j30/com_uddeim_j30/site/templates/images/
cp -vr ./legacy/original/com_uddeim/templates/default/*.* 						./legacy/j30/com_uddeim_j30/site/templates/default/
cp -vr ./legacy/original/com_uddeim/templates/default/animated/*.* 			./legacy/j30/com_uddeim_j30/site/templates/default/animated/
cp -vr ./legacy/original/com_uddeim/templates/default/animated-extended/*.* 	./legacy/j30/com_uddeim_j30/site/templates/default/animated-extended/
cp -vr ./legacy/original/com_uddeim/templates/default/css/*.* 					./legacy/j30/com_uddeim_j30/site/templates/default/css/
cp -vr ./legacy/original/com_uddeim/templates/default/images/*.* 				./legacy/j30/com_uddeim_j30/site/templates/default/images/

cp -vr ./legacy/original/com_uddeim/archive.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/autoload.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/bbparser.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/captcha.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/captcha15.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/cb_extra.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/crypt.class.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/getpiclink.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/inbox.php 				./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/includes.db.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/includes.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/index.html				./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/json.php 				./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/monofont.ttf 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/outbox.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/recaptchalib.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/trashcan.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/uddeim.api.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/uddeim.php 			./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/uddeim_igoogle.xml 	./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/uddeimlib*.php 		./legacy/j30/com_uddeim_j30/site/
cp -vr ./legacy/original/com_uddeim/userlists.php 			./legacy/j30/com_uddeim_j30/site/

cp -vr ./legacy/original/mod_uddeim/mod_uddeim.php			./legacy/j30/mod_uddeim_j30/
cp -vr ./legacy/original/mod_uddeim/mod_uddeim/*.*			./legacy/j30/mod_uddeim_j30/mod_uddeim/

cp -vr ./legacy/original/mod_uddeim_mailbox/mod_uddeim_mailbox.php 		./legacy/j30/mod_uddeim_mailbox_j30/
cp -vr ./legacy/original/mod_uddeim_statistics/mod_uddeim_statistics.php 	./legacy/j30/mod_uddeim_statistics_j30/
cp -vr ./legacy/original/plug_uddeim_contentlink/uddeim_contentlink.php 	./legacy/j30/plug_uddeim_contentlink_j30/
cp -vr ./legacy/original/plug_uddeim_searchbot/uddeim_searchbot.php 		./legacy/j30/plug_uddeim_searchbot_j30/

# ===================================================================================== ENGLISH ONLY

cp -vr ./legacy/j16/com_uddeim_j16/admin/							./legacy/j16/com_uddeim_j16_english_only/admin/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/eng*.php		./legacy/j16/com_uddeim_j16_english_only/admin/language/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/index.*			./legacy/j16/com_uddeim_j16_english_only/admin/language/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/en-GB/			./legacy/j16/com_uddeim_j16_english_only/admin/language/en-GB/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/es-ES/			./legacy/j16/com_uddeim_j16_english_only/admin/language/es-ES/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language/sv-SE/			./legacy/j16/com_uddeim_j16_english_only/admin/language/sv-SE/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language.utf8/eng*.php	./legacy/j16/com_uddeim_j16_english_only/admin/language.utf8/
cp -vr ./legacy/j16/com_uddeim_j16/admin/language.utf8/index.*	./legacy/j16/com_uddeim_j16_english_only/admin/language.utf8/
cp -vr ./legacy/j16/com_uddeim_j16/admin/sql/						./legacy/j16/com_uddeim_j16_english_only/admin/sql/
cp -vr ./legacy/j16/com_uddeim_j16/admin/sql/updates/				./legacy/j16/com_uddeim_j16_english_only/admin/sql/updates/
cp -vr ./legacy/j16/com_uddeim_j16/ReCaptcha/*.php				./legacy/j16/com_uddeim_j16_english_only/site/ReCaptcha/
cp -vr ./legacy/j16/com_uddeim_j16/ReCaptcha/RequestMethod/*.php	./legacy/j16/com_uddeim_j16_english_only/site/ReCaptcha/RequestMethod/

cp -vr ./legacy/original/com_uddeim/templates/images/*.* 						./legacy/j16/com_uddeim_j16_english_only/site/templates/images/
cp -vr ./legacy/original/com_uddeim/templates/default/*.* 						./legacy/j16/com_uddeim_j16_english_only/site/templates/default/
cp -vr ./legacy/original/com_uddeim/templates/default/animated/*.* 			./legacy/j16/com_uddeim_j16_english_only/site/templates/default/animated/
cp -vr ./legacy/original/com_uddeim/templates/default/animated-extended/*.* 	./legacy/j16/com_uddeim_j16_english_only/site/templates/default/animated-extended/
cp -vr ./legacy/original/com_uddeim/templates/default/css/*.* 					./legacy/j16/com_uddeim_j16_english_only/site/templates/default/css/
cp -vr ./legacy/original/com_uddeim/templates/default/images/*.* 				./legacy/j16/com_uddeim_j16_english_only/site/templates/default/images/

cp -vr ./legacy/j16/com_uddeim_j16/site/							./legacy/j16/com_uddeim_j16_english_only/site/
cp -vr ./legacy/j16/com_uddeim_j16/site/js/						./legacy/j16/com_uddeim_j16_english_only/site/js/
cp -vr ./legacy/j16/com_uddeim_j16/site/language/en-GB/			./legacy/j16/com_uddeim_j16_english_only/site/language/en-GB/
cp -vr ./legacy/j16/com_uddeim_j16/site/language/es-ES/			./legacy/j16/com_uddeim_j16_english_only/site/language/es-ES/
cp -vr ./legacy/j16/com_uddeim_j16/site/language/sv-SE/			./legacy/j16/com_uddeim_j16_english_only/site/language/sv-SE/
cp -vr ./legacy/j16/com_uddeim_j16/site/views/select/tmpl/		./legacy/j16/com_uddeim_j16_english_only/site/views/select/tmpl/

cp -vr ./legacy/j16/com_uddeim_j16/*.*							./legacy/j16/com_uddeim_j16_english_only/

# ===================================================================================== JOOMLA 3.0

cp -vr ./legacy/j16/com_uddeim_j16/script.php						./legacy/j30/com_uddeim_j30/
cp -vr ./legacy/j16/com_uddeim_j16/admin/access.xml				./legacy/j30/com_uddeim_j30/admin/
cp -vr ./legacy/j16/com_uddeim_j16/admin/config.xml				./legacy/j30/com_uddeim_j30/admin/

cp -vr ./legacy/j16/com_uddeim_j16/admin/sql/						./legacy/j30/com_uddeim_j30/admin/sql/
cp -vr ./legacy/j16/com_uddeim_j16/admin/sql/updates/				./legacy/j30/com_uddeim_j30/admin/sql/updates/

# ===================================================================================== CB 2.0

cp -vr ./legacy/community-builder/cb_plug_pms_uddeim/*.php						./legacy/community-builder/cb2_plug_pms_uddeim/
cp -vr ./legacy/community-builder/cb_plug_pms_uddeim_blocking/*.php				./legacy/community-builder/cb2_plug_pms_uddeim_blocking/
cp -vr ./legacy/community-builder/cb_plug_pms_uddeim_inbox/*.php				./legacy/community-builder/cb2_plug_pms_uddeim_inbox/
cp -vr ./legacy/community-builder/cb_plug_pms_uddeim_profilelink/*.php			./legacy/community-builder/cb2_plug_pms_uddeim_profilelink/

echo Done
