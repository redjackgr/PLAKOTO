
CREATE DATABASE IF NOT EXISTS plakoto 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE plakoto;

-- Πίνακας παικτών
CREATE TABLE IF NOT EXISTS players (
    id VARCHAR(36) PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Πίνακας παιχνιδιών
CREATE TABLE IF NOT EXISTS games (
    id VARCHAR(36) PRIMARY KEY,
    player1_id VARCHAR(36) NOT NULL,
    player2_id VARCHAR(36) DEFAULT NULL,
    current_turn ENUM('player1', 'player2') DEFAULT 'player1',
    board_state JSON NOT NULL,
    dice JSON DEFAULT NULL,
    status ENUM('waiting', 'active', 'finished', 'deadlock') DEFAULT 'waiting',
    winner VARCHAR(36) DEFAULT NULL,
    deadlock_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (player1_id) REFERENCES players(id),
    FOREIGN KEY (player2_id) REFERENCES players(id)
) ENGINE=InnoDB;

-- Πίνακας ιστορικού κινήσεων
CREATE TABLE IF NOT EXISTS game_moves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id VARCHAR(36) NOT NULL,
    player_id VARCHAR(36) NOT NULL,
    move_number INT NOT NULL,
    from_point INT NOT NULL,
    dice_value INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB;
