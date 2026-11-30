-- Event Registration System
-- MySQL 8.0

CREATE DATABASE IF NOT EXISTS event_registration
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE event_registration;

DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE events (
    event_id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    event_date DATETIME NOT NULL,
    capacity INT NOT NULL,
    PRIMARY KEY (event_id),
    CONSTRAINT chk_events_capacity CHECK (capacity >= 0)
) ENGINE=InnoDB;

CREATE TABLE registrations (
    registration_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (registration_id),
    UNIQUE KEY uq_registration_user_event (user_id, event_id),
    CONSTRAINT fk_registrations_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_registrations_event
        FOREIGN KEY (event_id) REFERENCES events (event_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- The common bcrypt value below is a hash of the password "password".
INSERT INTO users (username, password_hash, full_name) VALUES
    ('alice', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'Alice Smith'),
    ('bob', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'Bob Jones');

INSERT INTO events (title, description, event_date, capacity) VALUES
    ('University Football', 'Friendly 5-a-side football match', '2026-12-10 18:00:00', 20),
    ('Python Workshop', 'Introduction to Python programming', '2026-12-12 14:00:00', 15),
    ('Yoga Class', 'Beginner yoga session', '2026-12-14 09:30:00', 12),
    ('Chess Tournament', 'Casual university chess tournament', '2026-12-16 17:00:00', 16),
    ('Cinema Night', 'Community film screening and discussion', '2026-12-18 19:00:00', 30);