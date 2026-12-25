CREATE TABLE IF NOT EXISTS `#__uddeim_guests` (
   `id` int(10) unsigned NOT NULL auto_increment,
   `sender` char(64) CHARACTER SET ascii NOT NULL,
   `sent` int(10) unsigned NOT NULL,
   PRIMARY KEY  (`id`),
   KEY `sender_sent` (`sender`,`sent`),
   KEY `sent` (`sent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
