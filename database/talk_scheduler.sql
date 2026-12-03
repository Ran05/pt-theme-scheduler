CREATE DATABASE IF NOT EXISTS talk_scheduler
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE talk_scheduler;

CREATE TABLE themes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theme_name VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE songs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    song_number INT NOT NULL,
    song_title VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    person_name VARCHAR(150) NOT NULL,
    theme_id INT NOT NULL,
    song_id INT NOT NULL,
    talk_date DATE NOT NULL,
    status ENUM('active','cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_schedule_theme
        FOREIGN KEY (theme_id)
        REFERENCES themes(id),

    CONSTRAINT fk_schedule_song
        FOREIGN KEY (song_id)
        REFERENCES songs(id),

    INDEX idx_talk_date (talk_date),
    INDEX idx_theme_date (theme_id, talk_date),
    INDEX idx_status (status)
);

-- Sample themes
INSERT INTO themes (theme_name) VALUES
('Sample Talk Theme 1'),
('Sample Talk Theme 2'),
('Sample Talk Theme 3'),
('Sample Talk Theme 4'),
('Sample Talk Theme 5');

-- Sample songs
INSERT INTO songs (song_number, song_title) VALUES
(1, 'Sample Song 1'),
(2, 'Sample Song 2'),
(3, 'Sample Song 3'),
(4, 'Sample Song 4'),
(5, 'Sample Song 5');
