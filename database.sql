-- =====================================================================
-- IsyaratKu database. Import in phpMyAdmin (Import tab > choose this file).
-- WARNING: re-importing RESETS all IsyaratKu data.
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS isyaratku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE isyaratku;

-- Drop child tables before their parents (because of foreign keys)
DROP TABLE IF EXISTS login_attempts, sign_requests, progress, quiz_results, quiz_questions, signs, categories, users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,          -- never the plain password
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(60) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE signs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    word        VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,                    -- handshape and movement
    media_type  ENUM('video','gif','image','youtube') NOT NULL DEFAULT 'image',
    media_url   VARCHAR(255) NOT NULL,            -- file path, or YouTube video id
    still_url   VARCHAR(255) NULL,                -- still image for Lite Mode
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_word (word),
    -- RESTRICT: a category that still contains signs cannot be deleted
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- A question shows one sign; the correct answer is that sign's word.
-- The 3 wrong options are picked at random from other signs.
CREATE TABLE quiz_questions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sign_id       INT UNSIGNED NOT NULL,
    question_text VARCHAR(255) NOT NULL DEFAULT 'What does this sign mean?',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,  -- 0 = hidden from quizzes
    FOREIGN KEY (sign_id) REFERENCES signs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_results (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    score       TINYINT UNSIGNED NOT NULL,
    total       TINYINT UNSIGNED NOT NULL,
    taken_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE progress (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    sign_id    INT UNSIGNED NOT NULL,
    learned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_sign (user_id, sign_id),   -- a sign is learned only once
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (sign_id) REFERENCES signs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sign_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    word        VARCHAR(100) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
    admin_reply TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Failed logins, for rate limiting. No foreign key on purpose:
-- attempts on emails that do not exist must be counted too.
CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(150) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip           VARCHAR(45) NOT NULL,            -- 45 characters fits IPv6
    INDEX idx_email_time (email, attempted_at)
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DATA
-- =====================================================================
-- Admin: admin@isyaratku.test / Admin@1234     User: user@isyaratku.test / User@1234
INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Site Admin',  'admin@isyaratku.test', '$2y$10$nbL/7EWVKTA5LM2J23Jd7eESHKvu0RmuaT665RIKcWI7McrGBA2YK', 'admin'),
(2, 'Sample User', 'user@isyaratku.test',  '$2y$10$m5VXz7pkEDJ1WPx1uxl4huxvDkdKF4XnqCGLXn9aa811/NWd0Pww6',  'user');

INSERT INTO categories (id, name, description) VALUES
(1, 'Alphabet',          'Fingerspelling letters, useful for names and new words.'),
(2, 'Numbers',           'Basic counting signs.'),
(3, 'Greetings',         'Polite everyday greetings and expressions.'),
(4, 'Family',            'Signs for the people closest to you.'),
(5, 'Food',              'Common words for eating and drinking.'),
(6, 'Emergency Phrases', 'Important signs for urgent situations.'),
(7, 'Campus Words',      'Useful signs for university life.');

-- YouTube videos: Bahasa Isyarat Malaysia by MFD (Malaysian Federation of the Deaf).
-- Descriptions that start with [TO DO] still have to be written.
INSERT INTO signs (category_id, word, description, media_type, media_url) VALUES
(1, 'A', 'Fingerspelled letter A in the BIM manual alphabet. Used to spell names and words that have no sign of their own.', 'youtube', 'mrtQKEIWYqc'),
(1, 'B', 'Fingerspelled letter B in the BIM manual alphabet.', 'youtube', 'LdM4S6BST0g'),
(1, 'C', 'Fingerspelled letter C in the BIM manual alphabet.', 'youtube', 'Fbv-7HAS5wU'),
(1, 'D', 'Fingerspelled letter D in the BIM manual alphabet.', 'youtube', 'XKbgTKnANcY'),
(1, 'I', 'Fingerspelled letter I in the BIM manual alphabet.', 'youtube', 'xGonomZ36bw'),
(2, '1, Satu (One)', 'The number one.', 'youtube', 'vOyAXUVWJL4'),
(2, '2, Dua (Two)', 'The number two.', 'youtube', 'CT5FP-m9Rxk'),
(2, '3, Tiga (Three)', 'The number three.', 'youtube', 'QvoSdxYjJQs'),
(2, '4, Empat (Four)', 'The number four.', 'youtube', 'fTG6rB5aWxI'),
(2, '5, Lima (Five)', 'The number five.', 'youtube', 'j1aq6NX9szI'),
(3, 'Hai, Hello (Hi, Hello)', 'A casual greeting for friends and classmates when you meet them.', 'youtube', 'J3Yts6SKxOQ'),
(3, 'Terima kasih (Thank you)', 'Shows thanks after someone helps you or gives you something.', 'youtube', 'uQiZ5mBhers'),
(3, 'Maaf (Sorry)', 'Apologises for a mistake. (BIM SignBank lists this as Maaf (II); Maaf (I) means \'excuse me\'.)', 'youtube', 'WzP6REJMWwg'),
(3, 'Apa khabar (How are you)', 'Asks how someone is doing. Usually follows a greeting.', 'youtube', 'pIH-Ma-NyXw'),
(4, 'Emak, Ibu (Mother, Mom)', 'Refers to your mother.', 'youtube', 'xqtJtDP7zBE'),
(4, 'Bapa, Ayah (Father, Dad)', 'Refers to your father.', 'youtube', '387R2ObhNFk'),
(4, 'Abang (Elder brother)', 'Refers to an older brother. Also used to address an older man politely.', 'youtube', 'LoGOEPehHa4'),
(4, 'Kakak (Elder sister)', 'Refers to an older sister. Also used to address an older woman politely.', 'youtube', 'U4Mf_p9DM0E'),
(5, 'Makan, Makanan (Eat, Food)', 'Means to eat, or food in general. Useful for asking someone to join a meal.', 'youtube', 'TjRPpGqBfDM'),
(5, 'Minum, Minuman (Drink, Drinks)', 'Means to drink, or a drink. Useful when ordering at a stall.', 'youtube', '_3VQDFUTPgU'),
(5, 'Nasi (Rice)', 'Cooked rice, the base of most Malaysian meals.', 'youtube', 'x3MUXiqqXIk'),
(5, 'Air (Water)', 'Water, for drinking or in general.', 'youtube', '6OcFfrXHt6Y'),
(6, 'Tolong / Bantu (Help, Assist)', 'Asks for help or offers help. Different from \'Tolong(lah)\', which means \'please\'.', 'youtube', 'NV1FIqb3k-0'),
(6, 'Sakit, Penyakit (Sick, Disease)', 'Says that someone is ill or in pain.', 'youtube', 'Bt95tREA6cw'),
(6, 'Polis (Police)', 'The police. Useful when reporting a crime or asking for help.', 'youtube', 'xCWQ58uHY40'),
(6, 'Hospital', 'The hospital. Useful for giving or asking directions in an emergency.', 'youtube', 'C4iZeB0Hw1c'),
(7, 'Pelajar (Student)', 'A student at a school, college or university.', 'youtube', 'v6XUWKmZ8HI'),
(7, 'Pensyarah (Lecturer)', 'A university or college lecturer.', 'youtube', 'fMYSYS7zuZQ'),
(7, 'Perpustakaan (Library)', 'The library.', 'youtube', 'yG12wX1g4Fk'),
(7, 'Kelas (Class)', 'A class or classroom.', 'youtube', 'Dtpt1rppR4s'),
(1, 'E', 'Fingerspelled letter E in the BIM manual alphabet.', 'youtube', 'Sxv8yrdfT9Q'),
(1, 'F', 'Fingerspelled letter F in the BIM manual alphabet.', 'youtube', 'AcSxG1__wxs'),
(1, 'G', 'Fingerspelled letter G in the BIM manual alphabet.', 'youtube', 'l-MF20_qOWs'),
(1, 'H', 'Fingerspelled letter H in the BIM manual alphabet.', 'youtube', 'UujVOdmfQNI'),
(1, 'J', 'Fingerspelled letter J in the BIM manual alphabet.', 'youtube', 'HeGhbHKOK9k'),
-- K to Z: drawings from BIM SignBank (bimsignbank.org) by MFD. The files are numbered, so that their names do not give away quiz answers.
(1, 'K', 'Fingerspelled letter K in the BIM manual alphabet.', 'image', 'assets/media/letters/11.webp'),
(1, 'L', 'Fingerspelled letter L in the BIM manual alphabet.', 'image', 'assets/media/letters/12.webp'),
(1, 'M', 'Fingerspelled letter M in the BIM manual alphabet.', 'image', 'assets/media/letters/13.webp'),
(1, 'N', 'Fingerspelled letter N in the BIM manual alphabet.', 'image', 'assets/media/letters/14.webp'),
(1, 'O', 'Fingerspelled letter O in the BIM manual alphabet.', 'image', 'assets/media/letters/15.webp'),
(1, 'P', 'Fingerspelled letter P in the BIM manual alphabet.', 'image', 'assets/media/letters/16.webp'),
(1, 'Q', 'Fingerspelled letter Q in the BIM manual alphabet.', 'image', 'assets/media/letters/17.webp'),
(1, 'R', 'Fingerspelled letter R in the BIM manual alphabet.', 'image', 'assets/media/letters/18.webp'),
(1, 'S', 'Fingerspelled letter S in the BIM manual alphabet.', 'image', 'assets/media/letters/19.webp'),
(1, 'T', 'Fingerspelled letter T in the BIM manual alphabet.', 'image', 'assets/media/letters/20.webp'),
(1, 'U', 'Fingerspelled letter U in the BIM manual alphabet.', 'image', 'assets/media/letters/21.webp'),
(1, 'V', 'Fingerspelled letter V in the BIM manual alphabet.', 'image', 'assets/media/letters/22.webp'),
(1, 'W', 'Fingerspelled letter W in the BIM manual alphabet.', 'image', 'assets/media/letters/23.webp'),
(1, 'X', 'Fingerspelled letter X in the BIM manual alphabet.', 'image', 'assets/media/letters/24.webp'),
(1, 'Y', 'Fingerspelled letter Y in the BIM manual alphabet.', 'image', 'assets/media/letters/25.webp'),
(1, 'Z', 'Fingerspelled letter Z in the BIM manual alphabet. Draw the letter Z in the air, following the arrows.', 'image', 'assets/media/letters/26.webp'),
(3, 'Sama-sama (You are welcome)', 'The usual reply when someone says thank you.', 'youtube', 'DBCRj6JNGgk'),
(4, 'Kawan (Friend)', 'Refers to a friend or classmate.', 'youtube', 'QmiidvjtTM0'),
(5, 'Nasi lemak', 'Malaysia\'s well-known coconut rice dish, eaten at breakfast or any time.', 'youtube', 'KhvAfNIrEs4'),
(6, 'Kecemasan (Emergency)', 'Signals an urgent situation that needs immediate attention.', 'youtube', 'NKla-3c8Yr4'),
(7, 'Universiti (University)', 'A university.', 'youtube', 'bFnPUncCkb4');

-- One quiz question for every sign
INSERT INTO quiz_questions (sign_id) SELECT id FROM signs ORDER BY id;

-- Sample activity so that the progress and admin pages are not empty
INSERT INTO progress (user_id, sign_id)
SELECT 2, id FROM signs WHERE word IN ('A', 'B', 'C', 'Hai, Hello (Hi, Hello)', 'Terima kasih (Thank you)');

INSERT INTO quiz_results (user_id, category_id, score, total) VALUES (2, 1, 4, 5), (2, 3, 3, 5);

INSERT INTO sign_requests (user_id, word, message, status, admin_reply) VALUES
(2, 'Kafeteria',  'Please add the sign for cafeteria.', 'new', NULL),
(2, 'Universiti', 'How do I sign university?', 'in_progress', 'Thank you! We plan to film this sign soon.');
