CREATE TABLE `checkins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `hospital_name` varchar(255) NOT NULL,
  `body_location` varchar(50) DEFAULT NULL,
  `issue_type` varchar(100) DEFAULT NULL,
  `priority_level` int DEFAULT NULL,
  `severity_rating` int DEFAULT NULL,
  `severity_intensity` varchar(20) DEFAULT NULL,
  `severity_questions` json DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `status` enum('waiting','in_progress','completed','cancelled') DEFAULT 'waiting',
  `check_in_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `estimated_wait_time` int DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `checkins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
)