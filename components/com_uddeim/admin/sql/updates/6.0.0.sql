-- All changes since uddeIM 5.6.3. CAN FAIL: a test site of 6.0.0 has these columns already.
CREATE TABLE IF NOT EXISTS `#__uddeim_guests` (
   `id` int(10) unsigned NOT NULL auto_increment,
   `sender` char(64) CHARACTER SET ascii NOT NULL,
   `sent` int(10) unsigned NOT NULL,
   PRIMARY KEY  (`id`),
   KEY `sender_sent` (`sender`,`sent`),
   KEY `sent` (`sent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `#__uddeim` ADD COLUMN `toreaddate` INT(11) NOT NULL DEFAULT '0' /** CAN FAIL **/;
ALTER TABLE `#__uddeim` ADD COLUMN `origin` varchar(30) NOT NULL DEFAULT '' /** CAN FAIL **/;

ALTER TABLE `#__uddeim_spam` ADD COLUMN `reason` varchar(100) NOT NULL DEFAULT '' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `status` tinyint unsigned NOT NULL DEFAULT 0 /** CAN FAIL **/;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `changed` int unsigned NOT NULL DEFAULT 0 /** CAN FAIL **/;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `changedby` int unsigned NOT NULL DEFAULT 0 /** CAN FAIL **/;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `signals` tinyint unsigned NOT NULL DEFAULT 0 /** CAN FAIL **/;

ALTER TABLE `#__uddeim_emn` ADD COLUMN `forumnotices` INT(1) NOT NULL DEFAULT '1' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `forumnoticesoff` VARCHAR(255) NOT NULL DEFAULT '' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `showoverview` INT(1) NOT NULL DEFAULT '1' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `sentday` INT(11) NOT NULL DEFAULT '0' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `daycount` INT(11) NOT NULL DEFAULT '0' /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `mailboxlimit` INT(11) NULL DEFAULT NULL /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `listview` INT(1) NULL DEFAULT NULL /** CAN FAIL **/;
ALTER TABLE `#__uddeim_emn` ADD COLUMN `overview` VARCHAR(100) NULL DEFAULT NULL /** CAN FAIL **/;
