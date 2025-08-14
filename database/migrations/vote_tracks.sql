CREATE TABLE
  `vote_tracks` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `poll_id` int unsigned NOT NULL,
    `option_id` int unsigned NOT NULL,
    `user_id` int unsigned DEFAULT NULL,
    `voted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_vote_on_option` (`option_id`, `user_id`),
    KEY `poll_id` (`poll_id`),
    CONSTRAINT `vote_tracks_ibfk_1` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE,
    CONSTRAINT `vote_tracks_ibfk_2` FOREIGN KEY (`option_id`) REFERENCES `poll_options` (`id`) ON DELETE CASCADE
  ) ENGINE = InnoDB AUTO_INCREMENT = 2 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci