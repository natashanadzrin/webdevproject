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
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(60) NOT NULL UNIQUE,
    name_ms        VARCHAR(60) NULL,             -- Malay name (empty = show English)
    description    VARCHAR(255) NOT NULL DEFAULT '',
    description_ms VARCHAR(255) NULL             -- Malay description
) ENGINE=InnoDB;

CREATE TABLE signs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    word        VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,                    -- handshape and movement
    description_ms TEXT NULL,                     -- the same in Malay (empty = show English)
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

INSERT INTO categories (id, name, name_ms, description, description_ms) VALUES
(1, 'Alphabet', 'Abjad',          'Fingerspelling letters, useful for names and new words.', 'Huruf-huruf ejaan jari, berguna untuk mengeja nama dan perkataan baharu.'),
(2, 'Numbers', 'Nombor',           'Basic counting signs.', 'Isyarat nombor asas untuk mengira.'),
(3, 'Greetings', 'Ucapan',         'Polite everyday greetings and expressions.', 'Ucapan dan ungkapan sopan untuk kegunaan harian.'),
(4, 'Family', 'Keluarga',            'Signs for the people closest to you.', 'Isyarat untuk orang yang paling rapat dengan anda.'),
(5, 'Food', 'Makanan',              'Common words for eating and drinking.', 'Perkataan biasa tentang makanan dan minuman.'),
(6, 'Emergency Phrases', 'Frasa Kecemasan', 'Important signs for urgent situations.', 'Isyarat penting untuk situasi kecemasan.'),
(7, 'Campus Words', 'Perkataan Kampus',      'Useful signs for university life.', 'Isyarat yang berguna untuk kehidupan di universiti.');

-- YouTube videos: Bahasa Isyarat Malaysia by MFD (Malaysian Federation of the Deaf).
-- Descriptions that start with [TO DO] still have to be written.
INSERT INTO signs (category_id, word, description, description_ms, media_type, media_url) VALUES
(1, 'A', 'Fingerspelled letter A in the BIM manual alphabet. Used to spell names and words that have no sign of their own.', 'Huruf A dalam ejaan jari BIM. Digunakan untuk mengeja nama dan perkataan yang tidak mempunyai isyarat khusus.', 'youtube', 'mrtQKEIWYqc'),
(1, 'B', 'Fingerspelled letter B in the BIM manual alphabet.', 'Huruf B dalam ejaan jari BIM.', 'youtube', 'LdM4S6BST0g'),
(1, 'C', 'Fingerspelled letter C in the BIM manual alphabet.', 'Huruf C dalam ejaan jari BIM.', 'youtube', 'Fbv-7HAS5wU'),
(1, 'D', 'Fingerspelled letter D in the BIM manual alphabet.', 'Huruf D dalam ejaan jari BIM.', 'youtube', 'XKbgTKnANcY'),
(1, 'I', 'Fingerspelled letter I in the BIM manual alphabet.', 'Huruf I dalam ejaan jari BIM.', 'youtube', 'xGonomZ36bw'),
(2, '1, Satu (One)', 'The number one.', 'Nombor satu.', 'youtube', 'vOyAXUVWJL4'),
(2, '2, Dua (Two)', 'The number two.', 'Nombor dua.', 'youtube', 'CT5FP-m9Rxk'),
(2, '3, Tiga (Three)', 'The number three.', 'Nombor tiga.', 'youtube', 'QvoSdxYjJQs'),
(2, '4, Empat (Four)', 'The number four.', 'Nombor empat.', 'youtube', 'fTG6rB5aWxI'),
(2, '5, Lima (Five)', 'The number five.', 'Nombor lima.', 'youtube', 'j1aq6NX9szI'),
(3, 'Hai, Hello (Hi, Hello)', 'A casual greeting for friends and classmates when you meet them.', 'Ucapan mesra kepada kawan dan rakan sekelas apabila anda bertemu dengan mereka.', 'youtube', 'J3Yts6SKxOQ'),
(3, 'Terima kasih (Thank you)', 'Shows thanks after someone helps you or gives you something.', 'Tanda penghargaan apabila seseorang membantu anda atau memberikan sesuatu kepada anda.', 'youtube', 'uQiZ5mBhers'),
(3, 'Maaf (Sorry)', 'Apologises for a mistake. (BIM SignBank lists this as Maaf (II); Maaf (I) means \'excuse me\'.)', 'Untuk meminta maaf atas sesuatu kesilapan. (BIM SignBank menyenaraikannya sebagai Maaf (II); Maaf (I) bermaksud \'tumpang tanya\'.)', 'youtube', 'WzP6REJMWwg'),
(3, 'Apa khabar (How are you)', 'Asks how someone is doing. Usually follows a greeting.', 'Untuk bertanya khabar seseorang. Biasanya digunakan selepas memberi salam.', 'youtube', 'pIH-Ma-NyXw'),
(4, 'Emak, Ibu (Mother, Mom)', 'Refers to your mother.', 'Merujuk kepada ibu anda.', 'youtube', 'xqtJtDP7zBE'),
(4, 'Bapa, Ayah (Father, Dad)', 'Refers to your father.', 'Merujuk kepada bapa anda.', 'youtube', '387R2ObhNFk'),
(4, 'Abang (Elder brother)', 'Refers to an older brother. Also used to address an older man politely.', 'Merujuk kepada abang. Juga digunakan sebagai panggilan sopan kepada lelaki yang lebih tua.', 'youtube', 'LoGOEPehHa4'),
(4, 'Kakak (Elder sister)', 'Refers to an older sister. Also used to address an older woman politely.', 'Merujuk kepada kakak. Juga digunakan sebagai panggilan sopan kepada wanita yang lebih tua.', 'youtube', 'U4Mf_p9DM0E'),
(5, 'Makan, Makanan (Eat, Food)', 'Means to eat, or food in general. Useful for asking someone to join a meal.', 'Bermaksud makan, atau makanan secara umum. Berguna untuk mengajak seseorang makan bersama.', 'youtube', 'TjRPpGqBfDM'),
(5, 'Minum, Minuman (Drink, Drinks)', 'Means to drink, or a drink. Useful when ordering at a stall.', 'Bermaksud minum, atau minuman. Berguna semasa memesan minuman di gerai.', 'youtube', '_3VQDFUTPgU'),
(5, 'Nasi (Rice)', 'Cooked rice, the base of most Malaysian meals.', 'Nasi, makanan ruji bagi kebanyakan hidangan di Malaysia.', 'youtube', 'x3MUXiqqXIk'),
(5, 'Air (Water)', 'Water, for drinking or in general.', 'Air, sama ada untuk diminum atau kegunaan lain.', 'youtube', '6OcFfrXHt6Y'),
(6, 'Tolong / Bantu (Help, Assist)', 'Asks for help or offers help. Different from \'Tolong(lah)\', which means \'please\'.', 'Meminta atau menawarkan bantuan. Berbeza daripada \'Tolong(lah)\', yang bermaksud \'sila\'.', 'youtube', 'NV1FIqb3k-0'),
(6, 'Sakit, Penyakit (Sick, Disease)', 'Says that someone is ill or in pain.', 'Untuk menyatakan bahawa seseorang sedang sakit atau berasa tidak sihat.', 'youtube', 'Bt95tREA6cw'),
(6, 'Polis (Police)', 'The police. Useful when reporting a crime or asking for help.', 'Polis. Berguna semasa melaporkan jenayah atau meminta bantuan.', 'youtube', 'xCWQ58uHY40'),
(6, 'Hospital', 'The hospital. Useful for giving or asking directions in an emergency.', 'Hospital. Berguna untuk bertanya atau menunjukkan arah semasa kecemasan.', 'youtube', 'C4iZeB0Hw1c'),
(7, 'Pelajar (Student)', 'A student at a school, college or university.', 'Pelajar di sekolah, kolej atau universiti.', 'youtube', 'v6XUWKmZ8HI'),
(7, 'Pensyarah (Lecturer)', 'A university or college lecturer.', 'Pensyarah di universiti atau kolej.', 'youtube', 'fMYSYS7zuZQ'),
(7, 'Perpustakaan (Library)', 'The library.', 'Perpustakaan.', 'youtube', 'yG12wX1g4Fk'),
(7, 'Kelas (Class)', 'A class or classroom.', 'Kelas atau bilik darjah.', 'youtube', 'Dtpt1rppR4s'),
(1, 'E', 'Fingerspelled letter E in the BIM manual alphabet.', 'Huruf E dalam ejaan jari BIM.', 'youtube', 'Sxv8yrdfT9Q'),
(1, 'F', 'Fingerspelled letter F in the BIM manual alphabet.', 'Huruf F dalam ejaan jari BIM.', 'youtube', 'AcSxG1__wxs'),
(1, 'G', 'Fingerspelled letter G in the BIM manual alphabet.', 'Huruf G dalam ejaan jari BIM.', 'youtube', 'l-MF20_qOWs'),
(1, 'H', 'Fingerspelled letter H in the BIM manual alphabet.', 'Huruf H dalam ejaan jari BIM.', 'youtube', 'UujVOdmfQNI'),
(1, 'J', 'Fingerspelled letter J in the BIM manual alphabet.', 'Huruf J dalam ejaan jari BIM.', 'youtube', 'HeGhbHKOK9k'),
(1, 'K', 'Fingerspelled letter K in the BIM manual alphabet.', 'Huruf K dalam ejaan jari BIM.', 'youtube', 'r6Ywn32kki8'),
(1, 'L', 'Fingerspelled letter L in the BIM manual alphabet.', 'Huruf L dalam ejaan jari BIM.', 'youtube', 'Xn_VXjLL6Cc'),
(1, 'M', 'Fingerspelled letter M in the BIM manual alphabet.', 'Huruf M dalam ejaan jari BIM.', 'youtube', '-udLp7Vs_D8'),
(1, 'N', 'Fingerspelled letter N in the BIM manual alphabet.', 'Huruf N dalam ejaan jari BIM.', 'youtube', '2WugHgFRE9k'),
(1, 'O', 'Fingerspelled letter O in the BIM manual alphabet.', 'Huruf O dalam ejaan jari BIM.', 'youtube', '8SrQFU-OSC0'),
(1, 'P', 'Fingerspelled letter P in the BIM manual alphabet.', 'Huruf P dalam ejaan jari BIM.', 'youtube', 'Zry4ncgRz7s'),
(1, 'Q', 'Fingerspelled letter Q in the BIM manual alphabet.', 'Huruf Q dalam ejaan jari BIM.', 'youtube', '4UDPiFs3nys'),
(1, 'R', 'Fingerspelled letter R in the BIM manual alphabet.', 'Huruf R dalam ejaan jari BIM.', 'youtube', 'HFNc88dL6wQ'),
(1, 'S', 'Fingerspelled letter S in the BIM manual alphabet.', 'Huruf S dalam ejaan jari BIM.', 'youtube', 'jc58PaoNuiA'),
(1, 'T', 'Fingerspelled letter T in the BIM manual alphabet.', 'Huruf T dalam ejaan jari BIM.', 'youtube', 'qoB09rjAo88'),
(1, 'U', 'Fingerspelled letter U in the BIM manual alphabet.', 'Huruf U dalam ejaan jari BIM.', 'youtube', 'n861kdyURPQ'),
(1, 'V', 'Fingerspelled letter V in the BIM manual alphabet.', 'Huruf V dalam ejaan jari BIM.', 'youtube', 'aQ94CfBI-oc'),
(1, 'W', 'Fingerspelled letter W in the BIM manual alphabet.', 'Huruf W dalam ejaan jari BIM.', 'youtube', '-P2m7bKLOgg'),
(1, 'X', 'Fingerspelled letter X in the BIM manual alphabet.', 'Huruf X dalam ejaan jari BIM.', 'youtube', 'S_EV2-nJYPY'),
(1, 'Y', 'Fingerspelled letter Y in the BIM manual alphabet.', 'Huruf Y dalam ejaan jari BIM.', 'youtube', '0Ii73lt0pmk'),
(1, 'Z', 'Fingerspelled letter Z in the BIM manual alphabet.', 'Huruf Z dalam ejaan jari BIM.', 'youtube', 'pnS4sNqK0yE'),
(3, 'Sama-sama (You are welcome)', 'The usual reply when someone says thank you.', 'Balasan biasa apabila seseorang mengucapkan terima kasih.', 'youtube', 'DBCRj6JNGgk'),
(4, 'Kawan (Friend)', 'Refers to a friend or classmate.', 'Merujuk kepada kawan atau rakan sekelas.', 'youtube', 'QmiidvjtTM0'),
(5, 'Nasi lemak', 'Malaysia\'s well-known coconut rice dish, eaten at breakfast or any time.', 'Hidangan nasi bersantan yang terkenal di Malaysia, dimakan ketika sarapan atau pada bila-bila masa sahaja.', 'youtube', 'KhvAfNIrEs4'),
(6, 'Kecemasan (Emergency)', 'Signals an urgent situation that needs immediate attention.', 'Menandakan situasi mendesak yang memerlukan perhatian segera.', 'youtube', 'NKla-3c8Yr4'),
(7, 'Universiti (University)', 'A university.', 'Universiti.', 'youtube', 'bFnPUncCkb4');

-- One quiz question for every sign
INSERT INTO quiz_questions (sign_id) SELECT id FROM signs ORDER BY id;

-- Sample activity so that the progress and admin pages are not empty
INSERT INTO progress (user_id, sign_id)
SELECT 2, id FROM signs WHERE word IN ('A', 'B', 'C', 'Hai, Hello (Hi, Hello)', 'Terima kasih (Thank you)');

INSERT INTO quiz_results (user_id, category_id, score, total) VALUES (2, 1, 4, 5), (2, 3, 3, 5);

INSERT INTO sign_requests (user_id, word, message, status, admin_reply) VALUES
(2, 'Kafeteria',  'Please add the sign for cafeteria.', 'new', NULL),
(2, 'Universiti', 'How do I sign university?', 'in_progress', 'Thank you! We plan to film this sign soon.');
