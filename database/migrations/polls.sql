CREATE TABLE
  `polls` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned NOT NULL,
    `slug` varchar(20) NOT NULL,
    `title` varchar(255) NOT NULL,
    `description` text,
    `poll_type` enum('single_choice', 'multiple_choice') NOT NULL DEFAULT 'single_choice',
    `results_visibility` enum('always', 'after_vote', 'after_close') NOT NULL DEFAULT 'always',
    `status` enum('draft', 'active', 'closed') NOT NULL DEFAULT 'draft',
    `poll_end_date` datetime DEFAULT NULL,
    `is_premium` tinyint(1) NOT NULL DEFAULT '0',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `slug` (`slug`),
    KEY `polls_user_id_idx` (`user_id`),
    CONSTRAINT `polls_relation_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
  ) ENGINE = InnoDB AUTO_INCREMENT = 2 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci