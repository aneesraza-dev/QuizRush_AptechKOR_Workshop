-- QuizRush: phpMyAdmin > Import. Existing data delete nahi hota.
CREATE DATABASE IF NOT EXISTS quizrush3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quizrush3;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(40) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  session_token CHAR(32) NULL,
  last_seen DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quizzes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code CHAR(6) NOT NULL UNIQUE,
  phase ENUM('lobby','live','results','finished') NOT NULL DEFAULT 'lobby',
  question_number INT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME(3) NULL,
  quiz_title VARCHAR(80) NOT NULL,
  finished_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS players (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  nickname VARCHAR(40) NOT NULL,
  final_rank INT UNSIGNED NULL,
  final_score INT UNSIGNED NULL,
  UNIQUE KEY one_seat (room_id, user_id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- v4: profile picture (v3 ka data mehfooz rehta hai)
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar MEDIUMBLOB NULL;

-- Quiz bank
CREATE TABLE IF NOT EXISTS questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT UNSIGNED NOT NULL,
  question_text VARCHAR(255) NOT NULL,
  choice_a VARCHAR(100) NOT NULL,
  choice_b VARCHAR(100) NOT NULL,
  choice_c VARCHAR(100) NOT NULL,
  choice_d VARCHAR(100) NOT NULL,
  correct CHAR(1) NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Har room ki apni copy: bank edit karne se purane result nahi badalte
CREATE TABLE IF NOT EXISTS room_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  position INT UNSIGNED NOT NULL,
  question_text VARCHAR(255) NOT NULL,
  choice_a VARCHAR(100) NOT NULL,
  choice_b VARCHAR(100) NOT NULL,
  choice_c VARCHAR(100) NOT NULL,
  choice_d VARCHAR(100) NOT NULL,
  correct CHAR(1) NOT NULL,
  UNIQUE KEY room_position (room_id, position),
  FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS answers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  player_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  choice CHAR(1) NOT NULL,
  elapsed_ms INT UNSIGNED NOT NULL,
  points INT UNSIGNED NOT NULL,
  UNIQUE KEY one_answer (player_id, question_id),
  FOREIGN KEY (player_id) REFERENCES players(id),
  FOREIGN KEY (question_id) REFERENCES room_questions(id)
) ENGINE=InnoDB;

-- Demo quiz (dobara import karne par duplicate nahi banta)
INSERT IGNORE INTO quizzes (id, title) VALUES (1, 'Web Basics');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'What gives a web page structure?', 'HTML', 'CSS', 'PHP', 'SQL', 'A' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'What gives a web page structure?');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'What styles a web page?', 'SQL', 'CSS', 'HTML', 'PHP', 'B' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'What styles a web page?');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'Which one is a database system?', 'PHP', 'CSS', 'MySQL', 'HTML', 'C' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'Which one is a database system?');
