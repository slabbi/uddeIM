ALTER TABLE `#__uddeim_spam` ADD COLUMN `reason` varchar(100) NOT NULL DEFAULT '';
ALTER TABLE `#__uddeim_spam` ADD COLUMN `status` tinyint unsigned NOT NULL DEFAULT 0;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `changed` int unsigned NOT NULL DEFAULT 0;
ALTER TABLE `#__uddeim_spam` ADD COLUMN `changedby` int unsigned NOT NULL DEFAULT 0;
