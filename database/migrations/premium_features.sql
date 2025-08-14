CREATE TABLE
  `premium_features` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `poll_id` int unsigned NOT NULL,
    `is_private` tinyint(1) NOT NULL DEFAULT '0',
    `view_password_hash` varchar(255) DEFAULT NULL,
    `is_vote_passcode_required` tinyint(1) NOT NULL DEFAULT '0',
    `vote_passcode_hash` varchar(255) DEFAULT NULL,
    `track_voters` tinyint(1) NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    UNIQUE KEY `poll_id` (`poll_id`),
    CONSTRAINT `premium_features_ibfk_1` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci