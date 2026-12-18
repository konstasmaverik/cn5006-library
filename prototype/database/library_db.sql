-- =====================================================================
--  Municipal Library – database export (CN5006 Coursework, Part A)
--  Engine: MySQL 8 / MariaDB 10.5+   Charset: utf8mb4
--
--  The schema covers the whole application (Part A + Part B):
--    roles, users, books, reservations, loans
--  Each row of `books` is ONE physical copy. A copy that has an active
--  reservation or an open loan is not available for a new reservation;
--  the database enforces this with UNIQUE indexes on generated columns.
--
--  Demo accounts (password in brackets):
--    librarian@library.gr  (Librarian123!)  role: librarian
--    member@library.gr     (Member123!)     role: member
--    eleni@library.gr      (Member123!)     role: member
--    nikos@library.gr      (Member123!)     role: member
--
--  The end of the file creates the database account the application
--  uses (library_app), so import it as root.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `library_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `library_db`;

DROP VIEW  IF EXISTS `v_book_availability`;
DROP TABLE IF EXISTS `loans`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

-- ---------------------------------------------------------------------
-- roles: the two roles of the system (RBAC)
-- ---------------------------------------------------------------------
CREATE TABLE `roles` (
  `role_id`   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(30)      NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_roles_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- users: members and librarians; passwords stored only as hashes
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id`       INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(30)      NOT NULL,
  `email`         VARCHAR(255)     NOT NULL,
  `password_hash` VARCHAR(255)     NOT NULL,
  `role_id`       TINYINT UNSIGNED NOT NULL,
  `created_at`    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `failed_logins` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`  DATETIME         DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`role_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- books: the catalogue; one row = one physical copy
-- ---------------------------------------------------------------------
CREATE TABLE `books` (
  `book_id`          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(255)      NOT NULL,
  `author`           VARCHAR(255)      NOT NULL,
  `isbn`             VARCHAR(17)       DEFAULT NULL,
  `publisher`        VARCHAR(150)      DEFAULT NULL,
  `publication_year` SMALLINT UNSIGNED DEFAULT NULL,
  `category`         VARCHAR(100)      DEFAULT NULL,
  `description`      TEXT              DEFAULT NULL,
  `created_at`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`book_id`),
  KEY `idx_books_title` (`title`),
  KEY `idx_books_author` (`author`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- reservations: a member reserves a book copy.
--   active_book_id is book_id only while the reservation is active, so the
--   UNIQUE index allows at most ONE active reservation per copy.
-- ---------------------------------------------------------------------
CREATE TABLE `reservations` (
  `reservation_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id`        INT UNSIGNED NOT NULL,
  `member_id`      INT UNSIGNED NOT NULL,
  `reserved_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status`         ENUM('active','fulfilled','cancelled') NOT NULL DEFAULT 'active',
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `active_book_id` INT UNSIGNED GENERATED ALWAYS AS (IF(`status` = 'active', `book_id`, NULL)) STORED,
  PRIMARY KEY (`reservation_id`),
  UNIQUE KEY `uq_reservations_active_book` (`active_book_id`),
  KEY `idx_reservations_book` (`book_id`),
  KEY `idx_reservations_member` (`member_id`),
  CONSTRAINT `fk_reservations_book` FOREIGN KEY (`book_id`)
    REFERENCES `books` (`book_id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_reservations_member` FOREIGN KEY (`member_id`)
    REFERENCES `users` (`user_id`) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- loans: a librarian lends a copy to a member (usually from a reservation).
--   active_book_id is book_id only while the copy is not yet returned, so the
--   UNIQUE index allows at most ONE open loan per copy.
-- ---------------------------------------------------------------------
CREATE TABLE `loans` (
  `loan_id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id`        INT UNSIGNED NOT NULL,
  `member_id`      INT UNSIGNED NOT NULL,
  `librarian_id`   INT UNSIGNED NOT NULL,
  `reservation_id` INT UNSIGNED DEFAULT NULL,
  `loan_date`      DATE         NOT NULL,
  `due_date`       DATE         NOT NULL,
  `return_date`    DATE         DEFAULT NULL,
  `active_book_id` INT UNSIGNED GENERATED ALWAYS AS (IF(`return_date` IS NULL, `book_id`, NULL)) STORED,
  PRIMARY KEY (`loan_id`),
  UNIQUE KEY `uq_loans_active_book` (`active_book_id`),
  UNIQUE KEY `uq_loans_reservation` (`reservation_id`),
  KEY `idx_loans_book` (`book_id`),
  KEY `idx_loans_member` (`member_id`),
  KEY `idx_loans_librarian` (`librarian_id`),
  CONSTRAINT `fk_loans_book` FOREIGN KEY (`book_id`)
    REFERENCES `books` (`book_id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_loans_member` FOREIGN KEY (`member_id`)
    REFERENCES `users` (`user_id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_loans_librarian` FOREIGN KEY (`librarian_id`)
    REFERENCES `users` (`user_id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_loans_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `chk_loans_dates` CHECK (`due_date` >= `loan_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- v_book_availability: every copy with its current availability
-- ---------------------------------------------------------------------
CREATE VIEW `v_book_availability` AS
SELECT b.`book_id`,
       b.`title`,
       b.`author`,
       b.`category`,
       CASE
         WHEN l.`loan_id` IS NOT NULL        THEN 'on_loan'
         WHEN r.`reservation_id` IS NOT NULL THEN 'reserved'
         ELSE 'available'
       END AS `availability`
FROM `books` b
LEFT JOIN `loans` l        ON l.`active_book_id` = b.`book_id`
LEFT JOIN `reservations` r ON r.`active_book_id` = b.`book_id`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  Seed data
-- =====================================================================
INSERT INTO `roles` (`role_id`, `role_name`) VALUES
  (1, 'member'),
  (2, 'librarian');

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `role_id`) VALUES
  (1, 'member1',    'member@library.gr',    '$2y$10$KRKzdh6eDAyFvfYBqtWqeO/VqBxJ1OctrC8bZBCU2kVdJpChKTTba', 1),
  (2, 'librarian1', 'librarian@library.gr', '$2y$10$9LsZeLqrcEw.MEPwbu68V.I6tpx7uEWMqLgju2KCs5VjBEU.VL5Sm', 2);

INSERT INTO `books` (`title`, `author`, `isbn`, `publisher`, `publication_year`, `category`, `description`) VALUES
  ('Ζορμπάς',                 'Νίκος Καζαντζάκης',   '9789603490101', 'Εκδόσεις Καζαντζάκη', 1946, 'Λογοτεχνία', 'Βίος και πολιτεία του Αλέξη Ζορμπά.'),
  ('Ζορμπάς',                 'Νίκος Καζαντζάκης',   '9789603490101', 'Εκδόσεις Καζαντζάκη', 1946, 'Λογοτεχνία', 'Δεύτερο αντίτυπο.'),
  ('Η Φόνισσα',               'Αλέξανδρος Παπαδιαμάντης', '9789600314578', 'Εστία', 1903, 'Λογοτεχνία', 'Κοινωνικό μυθιστόρημα.'),
  ('Το Καπλάνι της Βιτρίνας', 'Άλκη Ζέη',            '9789600305408', 'Μεταίχμιο', 1963, 'Παιδικό', 'Η Μέλια και η Μυρτώ σε ένα νησί του 1936.'),
  ('1984',                    'George Orwell',       '9780451524935', 'Signet Classic', 1949, 'Fiction', 'Dystopian novel.'),
  ('Pride and Prejudice',     'Jane Austen',         '9780141439518', 'Penguin Classics', 1813, 'Fiction', 'Classic novel of manners.'),
  ('A Brief History of Time', 'Stephen Hawking',     '9780553380163', 'Bantam', 1988, 'Science', 'From the Big Bang to black holes.'),
  ('Clean Code',              'Robert C. Martin',    '9780132350884', 'Prentice Hall', 2008, 'Computing', 'A handbook of agile software craftsmanship.'),
  ('Ιστορία του Νέου Ελληνισμού', 'Απόστολος Βακαλόπουλος', '9789600205005', 'Ηρόδοτος', 1961, 'Ιστορία', 'Ιστορική μελέτη.'),
  ('The Little Prince',       'Antoine de Saint-Exupéry', '9780156012195', 'Harcourt', 1943, 'Children', 'A pilot meets a little prince.');

-- demo-data:begin
-- A fuller library for the demonstration: more books, two more members
-- (password Member123!), open loans (one overdue), history and reservations.
-- Dates are relative to the day of the import.
INSERT INTO `users` (`username`, `email`, `password_hash`, `role_id`) VALUES
  ('eleni_p', 'eleni@library.gr', '$2y$10$KRKzdh6eDAyFvfYBqtWqeO/VqBxJ1OctrC8bZBCU2kVdJpChKTTba', 1),
  ('nikos_k', 'nikos@library.gr', '$2y$10$KRKzdh6eDAyFvfYBqtWqeO/VqBxJ1OctrC8bZBCU2kVdJpChKTTba', 1);
INSERT INTO `books` (`book_id`, `title`, `author`, `publication_year`, `category`) VALUES
  (11, 'Η Μητέρα του Σκύλου', 'Παύλος Μάτεσις', 1990, 'Λογοτεχνία'),
  (12, 'Το Τρίτο Στεφάνι', 'Κώστας Ταχτσής', 1962, 'Λογοτεχνία'),
  (13, 'Λωξάντρα', 'Μαρία Ιορδανίδου', 1963, 'Λογοτεχνία'),
  (14, 'Ματωμένα Χώματα', 'Διδώ Σωτηρίου', 1962, 'Λογοτεχνία'),
  (15, 'Ο Μεγάλος Περίπατος του Πέτρου', 'Άλκη Ζέη', 1971, 'Παιδικό'),
  (16, 'Ψηλά Βουνά', 'Ζαχαρίας Παπαντωνίου', 1918, 'Παιδικό'),
  (17, 'Στα Μυστικά του Βάλτου', 'Πηνελόπη Δέλτα', 1937, 'Παιδικό'),
  (18, 'Ασκητική', 'Νίκος Καζαντζάκης', 1927, 'Φιλοσοφία'),
  (19, 'To Kill a Mockingbird', 'Harper Lee', 1960, 'Fiction'),
  (20, 'The Great Gatsby', 'F. Scott Fitzgerald', 1925, 'Fiction'),
  (21, 'Brave New World', 'Aldous Huxley', 1932, 'Fiction'),
  (22, 'The Hobbit', 'J. R. R. Tolkien', 1937, 'Fiction'),
  (23, 'Cosmos', 'Carl Sagan', 1980, 'Science'),
  (24, 'The Selfish Gene', 'Richard Dawkins', 1976, 'Science'),
  (25, 'Sapiens', 'Yuval Noah Harari', 2011, 'History'),
  (26, 'The Pragmatic Programmer', 'Andrew Hunt, David Thomas', 1999, 'Computing'),
  (27, 'Design Patterns', 'Erich Gamma et al.', 1994, 'Computing'),
  (28, 'Don''t Make Me Think', 'Steve Krug', 2000, 'Computing'),
  (29, 'Charlotte''s Web', 'E. B. White', 1952, 'Children'),
  (30, 'Matilda', 'Roald Dahl', 1988, 'Children');
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (11, (SELECT `user_id` FROM `users` WHERE `email` = 'member@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 10 DAY, NULL);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (12, (SELECT `user_id` FROM `users` WHERE `email` = 'eleni@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 19 DAY, CURDATE() - INTERVAL 4 DAY, NULL);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (13, (SELECT `user_id` FROM `users` WHERE `email` = 'eleni@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 13 DAY, NULL);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (14, (SELECT `user_id` FROM `users` WHERE `email` = 'nikos@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 9 DAY, CURDATE() + INTERVAL 6 DAY, NULL);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (15, (SELECT `user_id` FROM `users` WHERE `email` = 'nikos@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 14 DAY, NULL);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (16, (SELECT `user_id` FROM `users` WHERE `email` = 'member@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 48 DAY);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (17, (SELECT `user_id` FROM `users` WHERE `email` = 'member@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 27 DAY);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (18, (SELECT `user_id` FROM `users` WHERE `email` = 'eleni@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 33 DAY, CURDATE() - INTERVAL 18 DAY, CURDATE() - INTERVAL 20 DAY);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (19, (SELECT `user_id` FROM `users` WHERE `email` = 'nikos@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 12 DAY);
INSERT INTO `loans` (`book_id`, `member_id`, `librarian_id`, `loan_date`, `due_date`, `return_date`)
  VALUES (20, (SELECT `user_id` FROM `users` WHERE `email` = 'member@library.gr'), (SELECT `user_id` FROM `users` WHERE `email` = 'librarian@library.gr'), CURDATE() - INTERVAL 22 DAY, CURDATE() - INTERVAL 7 DAY, CURDATE() - INTERVAL 9 DAY);
INSERT INTO `reservations` (`book_id`, `member_id`) VALUES
  (21, (SELECT `user_id` FROM `users` WHERE `email` = 'member@library.gr')),
  (22, (SELECT `user_id` FROM `users` WHERE `email` = 'eleni@library.gr')),
  (23, (SELECT `user_id` FROM `users` WHERE `email` = 'nikos@library.gr'));
-- demo-data:end

-- ---------------------------------------------------------------------
--  Database account used by the application (includes/config.php).
--  Run this file as root (e.g. phpMyAdmin) so the account is created.
--  The account can only read and change the library_db tables.
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'library_app'@'localhost' IDENTIFIED BY '6611c9b8909d857d159076eb';
CREATE USER IF NOT EXISTS 'library_app'@'127.0.0.1' IDENTIFIED BY '6611c9b8909d857d159076eb';
GRANT SELECT, INSERT, UPDATE, DELETE ON `library_db`.* TO 'library_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `library_db`.* TO 'library_app'@'127.0.0.1';
