CREATE TABLE IF NOT EXISTS `#__ymmudechess_games` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `game_key` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL DEFAULT '',
  `type` ENUM('bot','human') NOT NULL DEFAULT 'human',
  `status` ENUM('waiting','active','finished','abandoned','draw') NOT NULL DEFAULT 'waiting',
  `initial_fen` VARCHAR(120) NOT NULL DEFAULT 'startpos',
  `current_fen` VARCHAR(120) NOT NULL,
  `pgn` MEDIUMTEXT,
  `result` VARCHAR(20) NOT NULL DEFAULT '',
  `white_user_id` INT UNSIGNED NULL,
  `black_user_id` INT UNSIGNED NULL,
  `bot_level` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `time_control` VARCHAR(40) NOT NULL DEFAULT 'unlimited',
  `tc_min` INT NOT NULL DEFAULT 0,
  `inc_s` INT NOT NULL DEFAULT 0,
  `white_ms` BIGINT NOT NULL DEFAULT 0,
  `black_ms` BIGINT NOT NULL DEFAULT 0,
  `last_move_at` DATETIME NULL DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_game_key` (`game_key`),
  KEY `idx_status` (`status`),
  KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__ymmudechess_moves` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `game_id` INT UNSIGNED NOT NULL,
  `move_number` INT UNSIGNED NOT NULL,
  `san` VARCHAR(16) NOT NULL,
  `uci` VARCHAR(8) NOT NULL,
  `fen_after` VARCHAR(120) NOT NULL,
  `player_color` ENUM('w','b') NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `clock_ms` INT UNSIGNED NOT NULL DEFAULT 0,
  `created` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_game` (`game_id`,`move_number`),
  KEY `idx_game_seq` (`game_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `#__ymmudechess_games` ADD COLUMN IF NOT EXISTS `last_move_ms` BIGINT NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `#__ymmudechess_players` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `handle` VARCHAR(150) NOT NULL,
  `rating` SMALLINT UNSIGNED NOT NULL DEFAULT 1200,
  `games_played` INT UNSIGNED NOT NULL DEFAULT 0,
  `wins` INT UNSIGNED NOT NULL DEFAULT 0,
  `losses` INT UNSIGNED NOT NULL DEFAULT 0,
  `draws` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_seen` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__ymmudechess_chat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `game_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `handle` VARCHAR(150) NOT NULL,
  `color` CHAR(1) NOT NULL DEFAULT '',
  `message` VARCHAR(500) NOT NULL,
  `created` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_game_seq` (`game_id`,`id`),
  KEY `idx_game_user` (`game_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
