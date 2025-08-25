CREATE TABLE `delay_notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `checkin_id` int NOT NULL,
  `message` text NOT NULL,
  `additional_wait_time` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_read` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `checkin_id` (`checkin_id`),
  CONSTRAINT `delay_notifications_ibfk_1` FOREIGN KEY (`checkin_id`) REFERENCES `checkins` (`id`)
) 
