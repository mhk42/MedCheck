CREATE TABLE `checkin_notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `checkin_id` int NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_read` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `checkin_id` (`checkin_id`),
  CONSTRAINT `checkin_notifications_ibfk_1` FOREIGN KEY (`checkin_id`) REFERENCES `checkins` (`id`)
) 