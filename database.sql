-- =============================================================
-- Masjidly database schema
-- CSE370 Database Systems Lab project
-- Run in the XAMPP shell:  mysql -u root < database.sql
-- or import this file in phpMyAdmin.
-- WARNING: this drops and recreates the masjidly database.
-- =============================================================

DROP DATABASE IF EXISTS masjidly;
CREATE DATABASE masjidly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE masjidly;

-- -------------------------------------------------------------
-- Shared groundwork
-- -------------------------------------------------------------

-- Everyone who can log in. Visitors use the public pages without an account.
-- User has three disjoint subclasses: Admin, Member and Staff.
-- Mapped with Step 8C: one table, and role is the type attribute.
-- The four staff columns belong to the Staff subclass, so they are
-- required for staff and NULL for everyone else (the two last CHECKs).
CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(100) NOT NULL UNIQUE,
  phone          VARCHAR(15),
  password_hash  VARCHAR(255) NOT NULL,          -- from PHP password_hash(), never the real password
  role           ENUM('admin', 'member', 'staff') NOT NULL DEFAULT 'member',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  designation    ENUM('imam', 'muazzin', 'khadem', 'other') NULL,   -- staff only
  monthly_salary DECIMAL(10,2) NULL,                                -- staff only
  joining_date   DATE NULL,                                         -- staff only
  is_active      TINYINT(1) NULL,                                   -- staff only: 0 = left
  CHECK (monthly_salary IS NULL OR monthly_salary > 0),
  CHECK (role <> 'staff' OR (designation IS NOT NULL AND monthly_salary IS NOT NULL
                             AND joining_date IS NOT NULL AND is_active IS NOT NULL)),
  CHECK (role = 'staff' OR (designation IS NULL AND monthly_salary IS NULL
                            AND joining_date IS NULL AND is_active IS NULL))
);

-- -------------------------------------------------------------
-- Member 1: funds and donations
-- -------------------------------------------------------------

-- Each fund keeps its own money (General, Construction, Madrasa ...).
CREATE TABLE funds (
  fund_id       INT AUTO_INCREMENT PRIMARY KEY,
  fund_name     VARCHAR(50) NOT NULL UNIQUE,
  description   VARCHAR(255),
  target_amount DECIMAL(12,2) NULL,              -- NULL = no target
  is_active     TINYINT(1) NOT NULL DEFAULT 1,   -- 0 = no new donations
  CHECK (target_amount IS NULL OR target_amount > 0)
);

-- Every taka that comes in.
-- GIVES (User 1 : N Donation) is mapped with Step 4: donor_id is the
-- foreign key to the user who gave, and the relationship attribute
-- address moves here too. The derived attribute receipt is not stored:
-- queries build it from donation_id, e.g. MSJ-000102.
CREATE TABLE donations (
  donation_id   INT AUTO_INCREMENT PRIMARY KEY,
  fund_id       INT NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  method        ENUM('cash', 'bkash', 'nagad', 'bank') NOT NULL DEFAULT 'cash',
  donation_type ENUM('regular', 'jumuah_collection', 'iftar_sponsorship')
                NOT NULL DEFAULT 'regular',
  donation_date DATE NOT NULL,
  note          VARCHAR(255),
  recorded_by   INT NOT NULL,                    -- admin who entered it
  donor_id      INT NULL,                        -- GIVES: NULL = anonymous or Jumu'ah box
  address       VARCHAR(255) NULL,               -- GIVES: address written on this receipt
  CHECK (amount > 0),
  FOREIGN KEY (fund_id)     REFERENCES funds(fund_id),
  FOREIGN KEY (recorded_by) REFERENCES users(user_id),
  FOREIGN KEY (donor_id)    REFERENCES users(user_id)
);

-- -------------------------------------------------------------
-- Member 2: expenses and salaries
-- -------------------------------------------------------------

CREATE TABLE expense_categories (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(50) NOT NULL UNIQUE
);

-- Every taka that goes out, except salaries.
CREATE TABLE expenses (
  expense_id   INT AUTO_INCREMENT PRIMARY KEY,
  fund_id      INT NOT NULL,                     -- which fund pays
  category_id  INT NOT NULL,
  amount       DECIMAL(10,2) NOT NULL,
  expense_date DATE NOT NULL,
  voucher_no   VARCHAR(30) UNIQUE,
  description  VARCHAR(255),
  recorded_by  INT NOT NULL,
  CHECK (amount > 0),
  FOREIGN KEY (fund_id)     REFERENCES funds(fund_id),
  FOREIGN KEY (category_id) REFERENCES expense_categories(category_id),
  FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

-- Weak entity: a payment is identified by its staff member plus the month.
-- The owner is the Staff subclass, which lives in users (Step 8C),
-- so staff_id refers to users. fund_id comes from PAID_FROM.
-- salary_month is always the first day of the month, e.g. 2026-10-01.
CREATE TABLE salary_payments (
  staff_id     INT NOT NULL,                     -- owner's key (a user with role 'staff')
  salary_month DATE NOT NULL,                    -- partial key
  fund_id      INT NOT NULL,
  amount       DECIMAL(10,2) NOT NULL,
  paid_on      DATE NOT NULL,
  paid_by      INT NOT NULL,
  PRIMARY KEY (staff_id, salary_month),          -- no double payment
  CHECK (amount > 0),
  CHECK (DAY(salary_month) = 1),
  FOREIGN KEY (staff_id) REFERENCES users(user_id),
  FOREIGN KEY (fund_id)  REFERENCES funds(fund_id),
  FOREIGN KEY (paid_by)  REFERENCES users(user_id)
);

-- -------------------------------------------------------------
-- Member 3: notices, programs and reports
-- -------------------------------------------------------------

-- A time is valid from effective_from until the next row for that prayer.
CREATE TABLE jamaat_times (
  jamaat_id      INT AUTO_INCREMENT PRIMARY KEY,
  prayer         ENUM('fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'jumuah') NOT NULL,
  jamaat_time    TIME NOT NULL,
  effective_from DATE NOT NULL,
  note           VARCHAR(100),
  set_by         INT NOT NULL,                   -- admin who entered or last changed it
  UNIQUE (prayer, effective_from),
  FOREIGN KEY (set_by) REFERENCES users(user_id)
);

-- Programs (taleem, waz, classes, meetings) and short notices.
CREATE TABLE programs (
  program_id   INT AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(100) NOT NULL,
  program_type ENUM('taleem', 'waz', 'quran_class', 'meeting', 'notice') NOT NULL,
  description  TEXT,
  speaker      VARCHAR(100),
  starts_at    DATETIME NULL,                    -- NULL for plain notices
  location     VARCHAR(100),
  posted_by    INT NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (posted_by) REFERENCES users(user_id)
);

-- One row per day of Ramadan, with how many people need iftar.
CREATE TABLE ramadan_days (
  day_id          INT AUTO_INCREMENT PRIMARY KEY,
  hijri_year      SMALLINT NOT NULL,             -- e.g. 1448
  day_number      TINYINT NOT NULL,              -- 1 to 30
  greg_date       DATE NOT NULL UNIQUE,
  expected_people INT NOT NULL,
  UNIQUE (hijri_year, day_number),
  CHECK (day_number BETWEEN 1 AND 30),
  CHECK (expected_people > 0)
);

-- A promise to pay for iftar on one day.
-- When paid, a donation row is created and linked here (PAID_AS);
-- that donation's donor_id shows who paid.
CREATE TABLE iftar_sponsorships (
  sponsorship_id INT AUTO_INCREMENT PRIMARY KEY,
  day_id         INT NOT NULL,
  pledged_by     INT NULL,                       -- the account that made the pledge
  people_covered INT NOT NULL,
  pledged_amount DECIMAL(10,2) NOT NULL,
  status         ENUM('pledged', 'paid', 'cancelled') NOT NULL DEFAULT 'pledged',
  donation_id    INT NULL UNIQUE,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (people_covered > 0),
  CHECK (pledged_amount > 0),
  CHECK ((status = 'paid') = (donation_id IS NOT NULL)),
  FOREIGN KEY (day_id)      REFERENCES ramadan_days(day_id),
  FOREIGN KEY (pledged_by)  REFERENCES users(user_id),
  FOREIGN KEY (donation_id) REFERENCES donations(donation_id)
);

-- -------------------------------------------------------------
-- View used by the transparency report (Member 3).
-- Each total is a separate subquery. Joining donations, expenses and
-- salary_payments in one query would repeat rows and inflate the sums.
-- -------------------------------------------------------------
CREATE VIEW fund_balances AS
SELECT f.fund_id,
       f.fund_name,
       f.target_amount,
       f.is_active,
       COALESCE((SELECT SUM(d.amount) FROM donations d
                 WHERE d.fund_id = f.fund_id), 0) AS total_in,
       COALESCE((SELECT SUM(e.amount) FROM expenses e
                 WHERE e.fund_id = f.fund_id), 0)
     + COALESCE((SELECT SUM(s.amount) FROM salary_payments s
                 WHERE s.fund_id = f.fund_id), 0) AS total_out,
       COALESCE((SELECT SUM(d.amount) FROM donations d
                 WHERE d.fund_id = f.fund_id), 0)
     - COALESCE((SELECT SUM(e.amount) FROM expenses e
                 WHERE e.fund_id = f.fund_id), 0)
     - COALESCE((SELECT SUM(s.amount) FROM salary_payments s
                 WHERE s.fund_id = f.fund_id), 0) AS balance
FROM funds f;
-- =============================================================
-- Masjidly sample data.
-- The three admins log in with the password: 1234
-- All other sample users log in with the password: masjid123
-- Only the hashes of these passwords are stored below.
-- Ramadan 1448 dates are sample dates only.
-- =============================================================

USE masjidly;

INSERT INTO users (user_id, full_name, email, phone, password_hash, role, designation, monthly_salary, joining_date, is_active) VALUES
  (1, 'Ashraful', 'ashraful@gmail.com', '01700000001', '$2y$10$cYWo6lhqcqGFBSLpwG8g/.DZfPLvQUvAUEpS1NkpVvpkcvZGIxFKy', 'admin', NULL, NULL, NULL, NULL),
  (2, 'Raiyan', 'raiyan@gmail.com', '01700000002', '$2y$10$xRwmfsqZfrMQeSrCp..9Pehz4PSv5QYJJkgbINxxQhwEDsuOwLfGu', 'admin', NULL, NULL, NULL, NULL),
  (3, 'Moshiur', 'moshiur@gmail.com', '01700000003', '$2y$10$UiaEUZRAhnFRvgh28X/RXehcYgeEGJsijVt7lOr6p4L87aUoZvlGW', 'admin', NULL, NULL, NULL, NULL),
  (4, 'Nusrat Jahan', 'nusrat@example.com', '01700000004', '$2y$10$VtgSiwQD3hR2g1gKRgl1iekXI0pDksjvZDIKNViT6rmvxFb6icfum', 'member', NULL, NULL, NULL, NULL),
  (5, 'Imran Hossain', 'imran@example.com', '01700000005', '$2y$10$y/.gNht9HPMh7U8T/UrB8.zvCwyHKKCjWgsogPAxh6v4GGLCBbP9u', 'member', NULL, NULL, NULL, NULL),
  (6, 'Alhaj Mosharraf Hossain', 'mosharraf@example.com', '01700000011', '$2y$10$3lqoGn/xP8fv/4RDUduM7.sT/67rrseUFD2WSpqV0tGUNP.9FAazm', 'member', NULL, NULL, NULL, NULL),
  (7, 'Shahana Begum', 'shahana@example.com', '01700000012', '$2y$10$2fUo/30mG1USGCySUW6BfuaiCCEFuXEadfx9Sj6T5XnpU2/4UYVzC', 'member', NULL, NULL, NULL, NULL),
  (8, 'Md. Jahangir Alam', 'jahangir@example.com', '01700000013', '$2y$10$o7GnxohHYcs4BLmpfjciHuq.sIM./UjJRypl3A22mAcSbKQ3ss74u', 'member', NULL, NULL, NULL, NULL),
  (9, 'Farhana Akter', 'farhana@example.com', '01700000014', '$2y$10$tYYN9tg03l0r.SfPedDlhOxkfaOpuwdLDM.8xTM2t3SKosjn2cVXa', 'member', NULL, NULL, NULL, NULL),
  (10, 'Kazi Rezaul Karim', 'rezaul@example.com', '01700000015', '$2y$10$VhWbKcyVkhDMwqfLXhotQu1q33DJIH81xIar/Wc11LhuYCxxj63JS', 'member', NULL, NULL, NULL, NULL),
  (11, 'Abu Bakar Siddique', 'abubakar@example.com', '01700000016', '$2y$10$.ySMlf2R8Ig46bpg0HqdueNN6TZIkdTdYILyQ2hXEtnedIDubjV2m', 'member', NULL, NULL, NULL, NULL),
  (12, 'Rokeya Sultana', 'rokeya@example.com', '01700000017', '$2y$10$r7QVG0ev5ad8xpPKWRQFA.7xR3/WdprJmvPnVIQfK0/9z.T5fyetW', 'member', NULL, NULL, NULL, NULL),
  (13, 'Mahbubur Rahman', 'mahbub@example.com', '01700000018', '$2y$10$DGaIapFg3GjjKkvF2qVcgO58yCnnRoAsiDJ3bGTaLM5ZU7aSWe.mi', 'member', NULL, NULL, NULL, NULL),
  (14, 'Selina Parvin', 'selina@example.com', '01700000019', '$2y$10$ghiEyrkFJneMcOm6iHQ8AOh0sF20PXtL950R49ME3pG9Kw55EbxN6', 'member', NULL, NULL, NULL, NULL),
  (15, 'Maulana Abdur Rahman', 'imam@example.com', '01700000021', '$2y$10$9VX5g1FSCQkDnSphgwberuQCIEvQ52TKrEjOFourzEOPDg7SzJkM2', 'staff', 'imam', 18000, '2019-03-01', 1),
  (16, 'Hafez Mizanur Rahman', 'mizan@example.com', '01700000022', '$2y$10$uqDZGeANRkyHN2uwuqEpJ.G/kjy/TBDzU3HoPRKISOU.tcPqvNZwa', 'staff', 'muazzin', 12000, '2020-07-01', 1),
  (17, 'Jamal Uddin', 'jamal@example.com', '01700000023', '$2y$10$4XFASNgMhXWZUMv2olX23.4DSBcA/OhfBiiDvGnIcunr2E0YayYyS', 'staff', 'khadem', 8000, '2021-01-15', 1),
  (18, 'Hafez Saiful Islam', 'saiful@example.com', '01700000024', '$2y$10$464xdI1Uskp68BdTHC3dX.A.xYnDmBjbhEp.QQZiVPQ1hv3nTCRwe', 'staff', 'other', 10000, '2026-06-01', 1),
  (19, 'Kamal Hossain', 'kamal@example.com', '01700000025', '$2y$10$lqrHlI3wYNngNPaVEa3PHeeFYTsa5yVYfEgP3m.5KNfqjB0oeuQ3O', 'staff', 'khadem', 7000, '2022-03-01', 0);

INSERT INTO funds (fund_id, fund_name, description, target_amount, is_active) VALUES
  (1, 'General Fund', 'Daily running costs: utilities, cleaning and staff salaries', NULL, 1),
  (2, 'Construction Fund', 'Second floor and new ablution area', 1500000, 1),
  (3, 'Madrasa Fund', 'Evening Quran madrasa: teacher and books', 300000, 1),
  (4, 'Ramadan Iftar', 'Daily iftar for worshippers during Ramadan', NULL, 1),
  (5, 'Flood Relief 2026', 'Relief packs for flood-affected families', 100000, 0),
  (6, 'Winter Blanket Drive', 'Blankets for poor families this winter', 60000, 1);

INSERT INTO donations (donation_id, donor_id, fund_id, amount, method, donation_type, donation_date, note, recorded_by, address) VALUES
  (1, NULL, 1, 21150, 'cash', 'jumuah_collection', '2026-01-02', 'Jumu''ah box collection', 1, NULL),
  (2, 3, 1, 1000, 'bkash', 'regular', '2026-01-03', 'Monthly contribution', 1, NULL),
  (3, 5, 1, 2000, 'cash', 'regular', '2026-01-08', NULL, 2, NULL),
  (4, NULL, 1, 25350, 'cash', 'jumuah_collection', '2026-01-09', 'Jumu''ah box collection', 1, NULL),
  (5, 6, 2, 300000, 'bank', 'regular', '2026-01-15', 'Second floor pledge, part 1', 1, 'Mohammadpur, Dhaka'),
  (6, NULL, 1, 31400, 'cash', 'jumuah_collection', '2026-01-16', 'Jumu''ah box collection', 1, NULL),
  (7, 7, 3, 20000, 'cash', 'regular', '2026-01-20', NULL, 2, 'Adabor, Dhaka'),
  (8, NULL, 1, 25150, 'cash', 'jumuah_collection', '2026-01-23', 'Jumu''ah box collection', 1, NULL),
  (9, NULL, 1, 20150, 'cash', 'jumuah_collection', '2026-01-30', 'Jumu''ah box collection', 1, NULL),
  (10, 3, 1, 1000, 'bkash', 'regular', '2026-02-03', 'Monthly contribution', 1, NULL),
  (11, 12, 3, 15000, 'bkash', 'regular', '2026-02-04', NULL, 2, 'Adabor, Dhaka'),
  (12, NULL, 1, 25250, 'cash', 'jumuah_collection', '2026-02-06', 'Jumu''ah box collection', 1, NULL),
  (13, 8, 2, 50000, 'bank', 'regular', '2026-02-06', NULL, 1, 'Mohammadpur, Dhaka'),
  (14, 6, 4, 50000, 'bank', 'regular', '2026-02-10', 'Ramadan 1447', 1, 'Mohammadpur, Dhaka'),
  (15, 8, 4, 20000, 'bkash', 'regular', '2026-02-12', 'Ramadan 1447', 1, 'Mohammadpur, Dhaka'),
  (16, NULL, 1, 21650, 'cash', 'jumuah_collection', '2026-02-13', 'Jumu''ah box collection', 1, NULL),
  (17, 4, 1, 500, 'nagad', 'regular', '2026-02-14', NULL, 2, NULL),
  (18, NULL, 4, 25000, 'cash', 'regular', '2026-02-15', 'Ramadan 1447, anonymous', 1, NULL),
  (19, NULL, 1, 18250, 'cash', 'jumuah_collection', '2026-02-20', 'Jumu''ah box collection', 1, NULL),
  (20, 12, 4, 15000, 'cash', 'regular', '2026-02-20', 'Ramadan 1447', 2, 'Adabor, Dhaka'),
  (21, 3, 4, 6000, 'bkash', 'regular', '2026-02-22', 'Ramadan 1447', 1, NULL),
  (22, NULL, 1, 30300, 'cash', 'jumuah_collection', '2026-02-27', 'Jumu''ah box collection', 1, NULL),
  (23, 5, 4, 9000, 'cash', 'regular', '2026-02-27', 'Ramadan 1447', 2, NULL),
  (24, 11, 4, 12000, 'cash', 'regular', '2026-03-01', 'Ramadan 1447', 1, 'Mohammadpur, Dhaka'),
  (25, 10, 4, 20000, 'bank', 'regular', '2026-03-02', 'Ramadan 1447', 1, 'Lalmatia, Dhaka'),
  (26, 3, 1, 1000, 'bkash', 'regular', '2026-03-03', 'Monthly contribution', 1, NULL),
  (27, 10, 2, 100000, 'bank', 'regular', '2026-03-05', NULL, 1, 'Lalmatia, Dhaka'),
  (28, NULL, 1, 19250, 'cash', 'jumuah_collection', '2026-03-06', 'Jumu''ah box collection', 1, NULL),
  (29, 13, 4, 18000, 'bkash', 'regular', '2026-03-06', 'Ramadan 1447', 1, 'Mohammadpur, Dhaka'),
  (30, 5, 1, 2000, 'cash', 'regular', '2026-03-08', NULL, 2, NULL),
  (31, 9, 4, 8000, 'cash', 'regular', '2026-03-08', 'Ramadan 1447', 2, NULL),
  (32, 4, 4, 3000, 'nagad', 'regular', '2026-03-09', 'Ramadan 1447', 2, NULL),
  (33, NULL, 1, 26250, 'cash', 'jumuah_collection', '2026-03-13', 'Jumu''ah box collection', 1, NULL),
  (34, NULL, 1, 25550, 'cash', 'jumuah_collection', '2026-03-20', 'Jumu''ah box collection', 1, NULL),
  (35, NULL, 1, 32000, 'cash', 'jumuah_collection', '2026-03-27', 'Jumu''ah box collection', 1, NULL),
  (36, 3, 2, 10000, 'bkash', 'regular', '2026-04-02', NULL, 1, 'Mohammadpur, Dhaka'),
  (37, 3, 1, 1000, 'bkash', 'regular', '2026-04-03', 'Monthly contribution', 1, NULL),
  (38, NULL, 1, 24000, 'cash', 'jumuah_collection', '2026-04-03', 'Jumu''ah box collection', 1, NULL),
  (39, NULL, 1, 26250, 'cash', 'jumuah_collection', '2026-04-10', 'Jumu''ah box collection', 1, NULL),
  (40, 9, 3, 10000, 'cash', 'regular', '2026-04-16', NULL, 2, 'Shyamoli, Dhaka'),
  (41, NULL, 1, 26950, 'cash', 'jumuah_collection', '2026-04-17', 'Jumu''ah box collection', 1, NULL),
  (42, NULL, 1, 19700, 'cash', 'jumuah_collection', '2026-04-24', 'Jumu''ah box collection', 1, NULL),
  (43, NULL, 1, 30550, 'cash', 'jumuah_collection', '2026-05-01', 'Jumu''ah box collection', 1, NULL),
  (44, 3, 1, 1000, 'bkash', 'regular', '2026-05-03', 'Monthly contribution', 1, NULL),
  (45, 5, 1, 2000, 'cash', 'regular', '2026-05-08', NULL, 2, NULL),
  (46, NULL, 1, 27750, 'cash', 'jumuah_collection', '2026-05-08', 'Jumu''ah box collection', 1, NULL),
  (47, 13, 2, 75000, 'bank', 'regular', '2026-05-11', NULL, 1, 'Mohammadpur, Dhaka'),
  (48, NULL, 1, 25950, 'cash', 'jumuah_collection', '2026-05-15', 'Jumu''ah box collection', 1, NULL),
  (49, 5, 3, 12000, 'cash', 'regular', '2026-05-21', NULL, 2, 'Shyamoli, Dhaka'),
  (50, NULL, 1, 23750, 'cash', 'jumuah_collection', '2026-05-22', 'Jumu''ah box collection', 1, NULL),
  (51, NULL, 1, 21150, 'cash', 'jumuah_collection', '2026-05-29', 'Jumu''ah box collection', 1, NULL),
  (52, 3, 1, 1000, 'bkash', 'regular', '2026-06-03', 'Monthly contribution', 1, NULL),
  (53, 6, 2, 200000, 'bank', 'regular', '2026-06-03', 'Second floor pledge, part 2', 1, 'Hossain Traders, Asad Gate, Dhaka'),
  (54, NULL, 1, 24700, 'cash', 'jumuah_collection', '2026-06-05', 'Jumu''ah box collection', 1, NULL),
  (55, 8, 3, 25000, 'bank', 'regular', '2026-06-05', NULL, 1, 'Mohammadpur, Dhaka'),
  (56, NULL, 1, 21850, 'cash', 'jumuah_collection', '2026-06-12', 'Jumu''ah box collection', 1, NULL),
  (57, 4, 1, 500, 'nagad', 'regular', '2026-06-14', NULL, 2, NULL),
  (58, NULL, 1, 27200, 'cash', 'jumuah_collection', '2026-06-19', 'Jumu''ah box collection', 1, NULL),
  (59, NULL, 1, 27550, 'cash', 'jumuah_collection', '2026-06-26', 'Jumu''ah box collection', 1, NULL),
  (60, 4, 3, 5000, 'nagad', 'regular', '2026-07-02', NULL, 2, NULL),
  (61, 3, 1, 1000, 'bkash', 'regular', '2026-07-03', 'Monthly contribution', 1, NULL),
  (62, NULL, 1, 22100, 'cash', 'jumuah_collection', '2026-07-03', 'Jumu''ah box collection', 1, NULL),
  (63, 5, 1, 2000, 'cash', 'regular', '2026-07-08', NULL, 2, NULL),
  (64, 14, 2, 25000, 'cash', 'regular', '2026-07-09', NULL, 2, 'Shyamoli, Dhaka'),
  (65, NULL, 1, 31600, 'cash', 'jumuah_collection', '2026-07-10', 'Jumu''ah box collection', 1, NULL),
  (66, 8, 5, 20000, 'bkash', 'regular', '2026-07-10', NULL, 1, 'Mohammadpur, Dhaka'),
  (67, 7, 5, 10000, 'cash', 'regular', '2026-07-12', NULL, 2, 'Adabor, Dhaka'),
  (68, NULL, 1, 23800, 'cash', 'jumuah_collection', '2026-07-17', 'Jumu''ah box collection', 1, NULL),
  (69, NULL, 5, 42000, 'cash', 'jumuah_collection', '2026-07-17', 'Special collection after Jumu''ah', 1, NULL),
  (70, 10, 5, 15000, 'bank', 'regular', '2026-07-20', NULL, 1, 'Lalmatia, Dhaka'),
  (71, NULL, 1, 21800, 'cash', 'jumuah_collection', '2026-07-24', 'Jumu''ah box collection', 1, NULL),
  (72, NULL, 1, 19100, 'cash', 'jumuah_collection', '2026-07-31', 'Jumu''ah box collection', 1, NULL),
  (73, 3, 1, 1000, 'bkash', 'regular', '2026-08-03', 'Monthly contribution', 1, NULL),
  (74, NULL, 1, 27250, 'cash', 'jumuah_collection', '2026-08-07', 'Jumu''ah box collection', 1, NULL),
  (75, NULL, 2, 40000, 'cash', 'regular', '2026-08-07', 'Anonymous', 1, NULL),
  (76, 3, 5, 5000, 'bkash', 'regular', '2026-08-08', NULL, 1, NULL),
  (77, 13, 5, 10000, 'bkash', 'regular', '2026-08-10', NULL, 1, 'Mohammadpur, Dhaka'),
  (78, NULL, 3, 18000, 'cash', 'regular', '2026-08-13', 'Anonymous', 2, NULL),
  (79, NULL, 1, 30750, 'cash', 'jumuah_collection', '2026-08-14', 'Jumu''ah box collection', 1, NULL),
  (80, 12, 5, 10000, 'cash', 'regular', '2026-08-15', NULL, 2, 'Adabor, Dhaka'),
  (81, NULL, 1, 29200, 'cash', 'jumuah_collection', '2026-08-21', 'Jumu''ah box collection', 1, NULL),
  (82, NULL, 1, 20900, 'cash', 'jumuah_collection', '2026-08-28', 'Jumu''ah box collection', 1, NULL),
  (83, 3, 1, 1000, 'bkash', 'regular', '2026-09-03', 'Monthly contribution', 1, NULL),
  (84, 10, 3, 30000, 'bank', 'regular', '2026-09-03', NULL, 1, 'Lalmatia, Dhaka'),
  (85, NULL, 1, 20350, 'cash', 'jumuah_collection', '2026-09-04', 'Jumu''ah box collection', 1, NULL),
  (86, 5, 1, 2000, 'cash', 'regular', '2026-09-08', NULL, 2, NULL),
  (87, 11, 2, 30000, 'bkash', 'regular', '2026-09-10', NULL, 1, 'Mohammadpur, Dhaka'),
  (88, NULL, 1, 25200, 'cash', 'jumuah_collection', '2026-09-11', 'Jumu''ah box collection', 1, NULL),
  (89, NULL, 1, 25550, 'cash', 'jumuah_collection', '2026-09-18', 'Jumu''ah box collection', 1, NULL),
  (90, NULL, 1, 29050, 'cash', 'jumuah_collection', '2026-09-25', 'Jumu''ah box collection', 1, NULL),
  (91, NULL, 1, 31450, 'cash', 'jumuah_collection', '2026-10-02', 'Jumu''ah box collection', 1, NULL),
  (92, 3, 1, 1000, 'bkash', 'regular', '2026-10-03', 'Monthly contribution', 1, NULL),
  (93, 14, 3, 10000, 'cash', 'regular', '2026-10-08', NULL, 2, 'Shyamoli, Dhaka'),
  (94, NULL, 1, 31800, 'cash', 'jumuah_collection', '2026-10-09', 'Jumu''ah box collection', 1, NULL),
  (95, 4, 1, 500, 'nagad', 'regular', '2026-10-14', NULL, 2, NULL),
  (96, NULL, 1, 22000, 'cash', 'jumuah_collection', '2026-10-16', 'Jumu''ah box collection', 1, NULL),
  (97, 6, 4, 12000, 'bank', 'iftar_sponsorship', '2026-10-20', 'Iftar sponsorship, Ramadan 1448 day 1', 1, 'Hossain Traders, Asad Gate, Dhaka'),
  (98, NULL, 1, 18300, 'cash', 'jumuah_collection', '2026-10-23', 'Jumu''ah box collection', 1, NULL),
  (99, 8, 4, 8000, 'bkash', 'iftar_sponsorship', '2026-10-28', 'Iftar sponsorship, Ramadan 1448 day 5', 1, NULL),
  (100, NULL, 1, 30000, 'cash', 'jumuah_collection', '2026-10-30', 'Jumu''ah box collection', 1, NULL),
  (101, 5, 4, 4800, 'cash', 'iftar_sponsorship', '2026-11-02', 'Iftar sponsorship, Ramadan 1448 day 10', 1, NULL),
  (102, 3, 1, 1000, 'bkash', 'regular', '2026-11-03', 'Monthly contribution', 1, NULL),
  (103, 14, 6, 3000, 'cash', 'regular', '2026-11-05', NULL, 2, 'Shyamoli, Dhaka'),
  (104, NULL, 1, 27400, 'cash', 'jumuah_collection', '2026-11-06', 'Jumu''ah box collection', 1, NULL),
  (105, 5, 1, 2000, 'cash', 'regular', '2026-11-08', NULL, 2, NULL),
  (106, 8, 6, 10000, 'bkash', 'regular', '2026-11-10', NULL, 1, 'Mohammadpur, Dhaka'),
  (107, NULL, 1, 24650, 'cash', 'jumuah_collection', '2026-11-13', 'Jumu''ah box collection', 1, NULL),
  (108, NULL, 6, 14500, 'cash', 'jumuah_collection', '2026-11-13', 'Special collection after Jumu''ah', 1, NULL),
  (109, 12, 3, 12000, 'bkash', 'regular', '2026-11-17', NULL, 2, 'Adabor, Dhaka'),
  (110, NULL, 1, 29800, 'cash', 'jumuah_collection', '2026-11-20', 'Jumu''ah box collection', 1, NULL),
  (111, 9, 6, 4000, 'cash', 'regular', '2026-11-22', NULL, 2, 'Shyamoli, Dhaka'),
  (112, 10, 2, 60000, 'bank', 'regular', '2026-11-26', NULL, 1, 'Lalmatia, Dhaka'),
  (113, NULL, 1, 22350, 'cash', 'jumuah_collection', '2026-11-27', 'Jumu''ah box collection', 1, NULL),
  (114, 4, 6, 1500, 'nagad', 'regular', '2026-12-02', NULL, 2, NULL),
  (115, 3, 1, 1000, 'bkash', 'regular', '2026-12-03', 'Monthly contribution', 1, NULL),
  (116, 6, 2, 150000, 'bank', 'regular', '2026-12-03', 'Second floor pledge, part 3', 1, 'Hossain Traders, Asad Gate, Dhaka'),
  (117, NULL, 1, 26150, 'cash', 'jumuah_collection', '2026-12-04', 'Jumu''ah box collection', 1, NULL),
  (118, 7, 3, 10000, 'cash', 'regular', '2026-12-08', NULL, 2, 'Adabor, Dhaka'),
  (119, NULL, 1, 23900, 'cash', 'jumuah_collection', '2026-12-11', 'Jumu''ah box collection', 1, NULL),
  (120, NULL, 6, 5000, 'cash', 'regular', '2026-12-13', 'Anonymous', 2, NULL),
  (121, 13, 2, 40000, 'bank', 'regular', '2026-12-15', NULL, 1, 'Mohammadpur, Dhaka'),
  (122, NULL, 1, 28700, 'cash', 'jumuah_collection', '2026-12-18', 'Jumu''ah box collection', 1, NULL),
  (123, 10, 4, 12000, 'bank', 'iftar_sponsorship', '2026-12-20', 'Iftar sponsorship, Ramadan 1448 day 2', 1, NULL),
  (124, 11, 4, 12000, 'cash', 'iftar_sponsorship', '2026-12-24', 'Iftar sponsorship, Ramadan 1448 day 3', 1, NULL),
  (125, NULL, 1, 21550, 'cash', 'jumuah_collection', '2026-12-25', 'Jumu''ah box collection', 1, NULL),
  (126, 5, 6, 3000, 'cash', 'regular', '2026-12-27', NULL, 2, NULL),
  (127, 13, 4, 12000, 'bkash', 'iftar_sponsorship', '2026-12-28', 'Iftar sponsorship, Ramadan 1448 day 15', 1, NULL),
  (128, 8, 3, 15000, 'bank', 'regular', '2026-12-30', NULL, 1, 'Mohammadpur, Dhaka'),
  (129, 7, 6, 5000, 'cash', 'regular', '2027-01-01', NULL, 2, 'Adabor, Dhaka'),
  (130, 12, 1, 5000, 'bkash', 'regular', '2027-01-01', NULL, 1, 'Adabor, Dhaka'),
  (131, NULL, 1, 30250, 'cash', 'jumuah_collection', '2027-01-01', 'Jumu''ah box collection', 1, NULL);

INSERT INTO expense_categories (category_id, category_name) VALUES
  (1, 'Electricity'),
  (2, 'Water'),
  (3, 'Repairs and Maintenance'),
  (4, 'Cleaning Supplies'),
  (5, 'Events and Programs'),
  (6, 'Construction Materials'),
  (7, 'Construction Labour'),
  (8, 'Teaching Materials'),
  (9, 'Iftar Food'),
  (10, 'Relief Goods'),
  (11, 'Salary');

INSERT INTO expenses (expense_id, fund_id, category_id, amount, expense_date, voucher_no, description, recorded_by) VALUES
  (1, 1, 1, 7200, '2026-01-12', 'EL-2601', 'Monthly electricity bill', 1),
  (2, 1, 2, 1500, '2026-01-14', 'WA-2601', 'WASA water bill', 1),
  (3, 1, 4, 2500, '2026-01-20', 'CL-2601', 'Brooms, phenyl, soap and tissues', 2),
  (4, 1, 5, 25000, '2026-01-28', 'EV-2601', 'Annual waz mahfil: stage and sound', 2),
  (5, 1, 1, 6900, '2026-02-12', 'EL-2602', 'Monthly electricity bill', 1),
  (6, 1, 2, 1500, '2026-02-14', 'WA-2602', 'WASA water bill', 1),
  (7, 3, 8, 6000, '2026-02-16', 'MD-2601', 'Qaida and Amma para books', 2),
  (8, 4, 9, 35000, '2026-02-18', 'IF-2601', 'Iftar items, week 1', 1),
  (9, 2, 6, 150000, '2026-02-20', 'CN-2601', 'Cement and rods, first lot', 1),
  (10, 4, 9, 36000, '2026-02-25', 'IF-2602', 'Iftar items, week 2', 1),
  (11, 4, 9, 37000, '2026-03-04', 'IF-2603', 'Iftar items, week 3', 1),
  (12, 4, 9, 38000, '2026-03-11', 'IF-2604', 'Iftar items, week 4', 1),
  (13, 1, 1, 8800, '2026-03-12', 'EL-2603', 'Monthly electricity bill', 1),
  (14, 1, 2, 1650, '2026-03-14', 'WA-2603', 'WASA water bill', 1),
  (15, 1, 3, 9500, '2026-03-18', 'RP-2601', 'Replaced four ceiling fans', 1),
  (16, 4, 9, 30000, '2026-03-18', 'IF-2605', 'Iftar items, last days', 1),
  (17, 1, 4, 2500, '2026-03-20', 'CL-2603', 'Brooms, phenyl, soap and tissues', 2),
  (18, 2, 7, 80000, '2026-03-25', 'CN-2602', 'Masons and labour for the second floor', 1),
  (19, 1, 1, 11200, '2026-04-12', 'EL-2604', 'Monthly electricity bill', 1),
  (20, 1, 2, 1800, '2026-04-14', 'WA-2604', 'WASA water bill', 1),
  (21, 2, 6, 120000, '2026-04-18', 'CN-2603', 'Bricks and sand', 1),
  (22, 1, 1, 12800, '2026-05-12', 'EL-2605', 'Monthly electricity bill', 1),
  (23, 1, 2, 1800, '2026-05-14', 'WA-2605', 'WASA water bill', 1),
  (24, 1, 4, 2500, '2026-05-20', 'CL-2605', 'Brooms, phenyl, soap and tissues', 2),
  (25, 3, 8, 8500, '2026-06-10', 'MD-2602', 'New Qurans and rehal stands', 2),
  (26, 1, 1, 13100, '2026-06-12', 'EL-2606', 'Monthly electricity bill', 1),
  (27, 1, 2, 1800, '2026-06-14', 'WA-2606', 'WASA water bill', 1),
  (28, 2, 7, 70000, '2026-06-22', 'CN-2604', 'Masons and labour for the second floor', 1),
  (29, 1, 1, 12600, '2026-07-12', 'EL-2607', 'Monthly electricity bill', 1),
  (30, 1, 2, 1750, '2026-07-14', 'WA-2607', 'WASA water bill', 1),
  (31, 2, 6, 95000, '2026-07-15', 'CN-2605', 'Ablution area tiles and fittings', 1),
  (32, 1, 4, 2500, '2026-07-20', 'CL-2607', 'Brooms, phenyl, soap and tissues', 2),
  (33, 1, 3, 18000, '2026-07-22', 'RP-2602', 'Roof leak repair before monsoon', 1),
  (34, 5, 10, 60000, '2026-08-05', 'RL-2601', 'Rice, lentils and oil for 200 families', 1),
  (35, 1, 1, 12900, '2026-08-12', 'EL-2608', 'Monthly electricity bill', 1),
  (36, 1, 2, 1750, '2026-08-14', 'WA-2608', 'WASA water bill', 1),
  (37, 2, 7, 65000, '2026-08-20', 'CN-2606', 'Masons and labour for the second floor', 1),
  (38, 5, 10, 50000, '2026-08-25', 'RL-2602', 'Second round of relief packs', 1),
  (39, 1, 1, 11800, '2026-09-12', 'EL-2609', 'Monthly electricity bill', 1),
  (40, 3, 8, 4000, '2026-09-12', 'MD-2603', 'Whiteboard and markers', 2),
  (41, 1, 2, 1700, '2026-09-14', 'WA-2609', 'WASA water bill', 1),
  (42, 2, 6, 60000, '2026-09-18', 'CN-2607', 'Doors and windows', 1),
  (43, 1, 4, 2500, '2026-09-20', 'CL-2609', 'Brooms, phenyl, soap and tissues', 2),
  (44, 1, 5, 12000, '2026-09-26', 'EV-2602', 'Seerat program: refreshments', 2),
  (45, 1, 1, 9600, '2026-10-12', 'EL-2610', 'Monthly electricity bill', 1),
  (46, 1, 2, 1600, '2026-10-14', 'WA-2610', 'WASA water bill', 1),
  (47, 1, 3, 7500, '2026-10-19', 'RP-2603', 'Sound system amplifier repair', 1),
  (48, 1, 1, 8100, '2026-11-12', 'EL-2611', 'Monthly electricity bill', 1),
  (49, 1, 2, 1550, '2026-11-14', 'WA-2611', 'WASA water bill', 1),
  (50, 2, 7, 70000, '2026-11-16', 'CN-2608', 'Masons and labour for the second floor', 1),
  (51, 1, 4, 2500, '2026-11-20', 'CL-2611', 'Brooms, phenyl, soap and tissues', 2),
  (52, 1, 5, 15000, '2026-11-20', 'EV-2603', 'Monthly waz mahfil: sound and refreshments', 2),
  (53, 2, 6, 85000, '2026-12-10', 'CN-2609', 'Electrical wiring and lights for the second floor', 1),
  (54, 1, 1, 7000, '2026-12-12', 'EL-2612', 'Monthly electricity bill', 1),
  (55, 6, 10, 30000, '2026-12-12', 'RL-2603', '100 blankets for poor families, first lot', 1),
  (56, 1, 2, 1500, '2026-12-14', 'WA-2612', 'WASA water bill', 1),
  (57, 3, 8, 6500, '2026-12-14', 'MD-2604', 'Books for the new Quran class', 2),
  (58, 1, 3, 5500, '2026-12-17', 'RP-2604', 'Water pump repair', 1),
  (59, 2, 7, 60000, '2026-12-22', 'CN-2610', 'Masons and labour for the second floor', 1),
  (60, 6, 10, 12000, '2027-01-01', 'RL-2701', '40 blankets for poor families, second lot', 1);

INSERT INTO salary_payments (staff_id, fund_id, salary_month, amount, paid_on, paid_by) VALUES
  (19, 1, '2025-12-01', 7000, '2026-01-05', 1),
  (15, 1, '2026-01-01', 18000, '2026-02-05', 1),
  (16, 1, '2026-01-01', 12000, '2026-02-05', 1),
  (17, 1, '2026-01-01', 8000, '2026-02-05', 1),
  (15, 1, '2026-02-01', 18000, '2026-03-05', 1),
  (16, 1, '2026-02-01', 12000, '2026-03-05', 1),
  (17, 1, '2026-02-01', 8000, '2026-03-05', 1),
  (15, 1, '2026-03-01', 18000, '2026-04-05', 1),
  (16, 1, '2026-03-01', 12000, '2026-04-05', 1),
  (17, 1, '2026-03-01', 8000, '2026-04-05', 1),
  (15, 1, '2026-04-01', 18000, '2026-05-05', 1),
  (16, 1, '2026-04-01', 12000, '2026-05-05', 1),
  (17, 1, '2026-04-01', 8000, '2026-05-05', 1),
  (15, 1, '2026-05-01', 18000, '2026-06-05', 1),
  (16, 1, '2026-05-01', 12000, '2026-06-05', 1),
  (17, 1, '2026-05-01', 8000, '2026-06-05', 1),
  (15, 1, '2026-06-01', 18000, '2026-07-05', 1),
  (16, 1, '2026-06-01', 12000, '2026-07-05', 1),
  (17, 1, '2026-06-01', 8000, '2026-07-05', 1),
  (18, 3, '2026-06-01', 10000, '2026-07-05', 1),
  (15, 1, '2026-07-01', 18000, '2026-08-05', 1),
  (16, 1, '2026-07-01', 12000, '2026-08-05', 1),
  (17, 1, '2026-07-01', 8000, '2026-08-05', 1),
  (18, 3, '2026-07-01', 10000, '2026-08-05', 1),
  (15, 1, '2026-08-01', 18000, '2026-09-05', 1),
  (16, 1, '2026-08-01', 12000, '2026-09-05', 1),
  (17, 1, '2026-08-01', 8000, '2026-09-05', 1),
  (18, 3, '2026-08-01', 10000, '2026-09-05', 1),
  (15, 1, '2026-09-01', 18000, '2026-10-05', 1),
  (16, 1, '2026-09-01', 12000, '2026-10-05', 1),
  (17, 1, '2026-09-01', 8000, '2026-10-05', 1),
  (18, 3, '2026-09-01', 10000, '2026-10-05', 1),
  (15, 1, '2026-10-01', 18000, '2026-11-03', 1),
  (16, 1, '2026-10-01', 12000, '2026-11-03', 1),
  (17, 1, '2026-10-01', 8000, '2026-11-05', 1),
  (18, 3, '2026-10-01', 10000, '2026-11-05', 1),
  (15, 1, '2026-11-01', 18000, '2026-12-05', 1),
  (16, 1, '2026-11-01', 12000, '2026-12-05', 1),
  (17, 1, '2026-11-01', 8000, '2026-12-05', 1),
  (18, 3, '2026-11-01', 10000, '2026-12-05', 1);

INSERT INTO jamaat_times (jamaat_id, prayer, jamaat_time, effective_from, note, set_by) VALUES
  (1, 'fajr', '05:45:00', '2026-01-01', NULL, 2),
  (2, 'dhuhr', '13:15:00', '2026-01-01', NULL, 2),
  (3, 'asr', '16:00:00', '2026-01-01', NULL, 2),
  (4, 'maghrib', '17:30:00', '2026-01-01', '5 minutes after azan', 2),
  (5, 'isha', '19:30:00', '2026-01-01', NULL, 2),
  (6, 'jumuah', '13:15:00', '2026-01-01', 'Khutbah starts 15 minutes earlier', 2),
  (7, 'fajr', '04:45:00', '2026-04-01', NULL, 2),
  (8, 'dhuhr', '13:30:00', '2026-04-01', NULL, 2),
  (9, 'asr', '16:45:00', '2026-04-01', NULL, 2),
  (10, 'maghrib', '18:30:00', '2026-04-01', '5 minutes after azan', 2),
  (11, 'isha', '20:15:00', '2026-04-01', NULL, 2),
  (12, 'jumuah', '13:30:00', '2026-04-01', 'Khutbah starts 15 minutes earlier', 2),
  (13, 'fajr', '05:15:00', '2026-10-15', NULL, 2),
  (14, 'dhuhr', '13:15:00', '2026-10-15', NULL, 2),
  (15, 'asr', '16:15:00', '2026-10-15', NULL, 2),
  (16, 'maghrib', '17:40:00', '2026-10-15', '5 minutes after azan', 2),
  (17, 'isha', '19:30:00', '2026-10-15', NULL, 2),
  (18, 'fajr', '05:30:00', '2026-11-15', NULL, 2),
  (19, 'asr', '15:55:00', '2026-11-15', NULL, 2),
  (20, 'maghrib', '17:20:00', '2026-11-15', '5 minutes after azan', 2),
  (21, 'isha', '19:15:00', '2026-11-15', NULL, 2),
  (22, 'fajr', '05:45:00', '2026-12-15', NULL, 2),
  (23, 'maghrib', '17:25:00', '2026-12-25', '5 minutes after azan', 2),
  (24, 'asr', '16:10:00', '2027-01-15', NULL, 2),
  (25, 'maghrib', '17:40:00', '2027-01-15', '5 minutes after azan', 2),
  (26, 'asr', '16:20:00', '2027-02-01', NULL, 2),
  (27, 'maghrib', '17:50:00', '2027-02-01', '5 minutes after azan', 2),
  (28, 'isha', '19:30:00', '2027-02-01', NULL, 2);

INSERT INTO programs (program_id, title, program_type, description, speaker, starts_at, location, posted_by, created_at) VALUES
  (1, 'Seerat program', 'waz', 'Lives of the Prophet''s companions', 'Maulana Abdur Rahman', '2026-09-25 19:45:00', 'Mosque courtyard', 2, '2026-09-15 10:00:00'),
  (2, 'Weekly taleem', 'taleem', 'Reading and discussion from Riyad as-Salihin', 'Maulana Abdur Rahman', '2026-11-05 16:30:00', 'Main prayer hall', 2, '2026-10-25 10:00:00'),
  (3, 'Children''s Quran class: new batch', 'quran_class', 'Ages 6 to 12, Qaida and Nazira', 'Hafez Saiful Islam', '2026-11-08 17:30:00', 'Madrasa room', 2, '2026-10-28 10:00:00'),
  (4, 'Committee meeting: budget review', 'meeting', 'Review of last month''s accounts', NULL, '2026-11-14 20:30:00', 'Office room', 1, '2026-10-30 10:00:00'),
  (5, 'Monthly waz mahfil', 'waz', 'Topic: preparing for winter, helping neighbours', 'Guest speaker (to be announced)', '2026-11-20 19:45:00', 'Mosque courtyard', 2, '2026-11-01 09:00:00'),
  (6, 'Winter jamaat times start soon', 'notice', 'Fajr, Asr, Maghrib and Isha move earlier. See the times on the home page.', NULL, NULL, NULL, 2, '2026-11-01 12:00:00'),
  (7, 'Water supply off on Saturday', 'notice', 'The water tank will be cleaned on Saturday, 10 AM to 2 PM. Please make wudu at home.', NULL, NULL, NULL, 2, '2026-11-02 12:00:00'),
  (8, 'Winter Blanket Drive has started', 'notice', 'Donate to the Winter Blanket Drive fund at the office or by bKash.', NULL, NULL, NULL, 1, '2026-11-03 12:00:00'),
  (9, 'Blankets given to 100 families', 'notice', 'Thank you to everyone who donated. A second lot will be given in January.', NULL, NULL, NULL, 1, '2026-12-13 12:00:00'),
  (10, 'Sponsor iftar this Ramadan', 'notice', 'Choose a day on the Iftar calendar page. Many days still need a sponsor.', NULL, NULL, NULL, 2, '2026-12-18 12:00:00'),
  (11, 'Second floor wiring is finished', 'notice', 'Plaster and paint work comes next. Please keep children away from the stairs.', NULL, NULL, NULL, 1, '2026-12-24 12:00:00'),
  (12, 'December accounts are ready', 'notice', 'See the income and spending of every fund on the Report page.', NULL, NULL, NULL, 1, '2027-01-01 10:00:00'),
  (13, 'Weekly taleem', 'taleem', 'Reading and discussion from Riyad as-Salihin', 'Maulana Abdur Rahman', '2027-01-07 16:30:00', 'Main prayer hall', 2, '2026-12-28 10:00:00'),
  (14, 'Committee meeting: Ramadan planning', 'meeting', 'Iftar sponsors, tarawih and volunteers', NULL, '2027-01-16 20:30:00', 'Office room', 1, '2026-12-29 10:00:00'),
  (15, 'Annual waz mahfil', 'waz', 'Topic: preparing for Ramadan', 'Guest speaker (to be announced)', '2027-01-29 19:45:00', 'Mosque courtyard', 2, '2026-12-30 10:00:00'),
  (16, 'Quran recitation class for adults', 'quran_class', 'Tajweed practice before Ramadan', 'Hafez Saiful Islam', '2027-02-02 20:00:00', 'Madrasa room', 2, '2026-12-30 11:00:00');

INSERT INTO ramadan_days (day_id, hijri_year, day_number, greg_date, expected_people) VALUES
  (1, 1448, 1, '2027-02-08', 150),
  (2, 1448, 2, '2027-02-09', 150),
  (3, 1448, 3, '2027-02-10', 150),
  (4, 1448, 4, '2027-02-11', 150),
  (5, 1448, 5, '2027-02-12', 200),
  (6, 1448, 6, '2027-02-13', 150),
  (7, 1448, 7, '2027-02-14', 150),
  (8, 1448, 8, '2027-02-15', 150),
  (9, 1448, 9, '2027-02-16', 150),
  (10, 1448, 10, '2027-02-17', 150),
  (11, 1448, 11, '2027-02-18', 150),
  (12, 1448, 12, '2027-02-19', 200),
  (13, 1448, 13, '2027-02-20', 150),
  (14, 1448, 14, '2027-02-21', 150),
  (15, 1448, 15, '2027-02-22', 150),
  (16, 1448, 16, '2027-02-23', 150),
  (17, 1448, 17, '2027-02-24', 150),
  (18, 1448, 18, '2027-02-25', 150),
  (19, 1448, 19, '2027-02-26', 200),
  (20, 1448, 20, '2027-02-27', 150),
  (21, 1448, 21, '2027-02-28', 150),
  (22, 1448, 22, '2027-03-01', 150),
  (23, 1448, 23, '2027-03-02', 150),
  (24, 1448, 24, '2027-03-03', 150),
  (25, 1448, 25, '2027-03-04', 150),
  (26, 1448, 26, '2027-03-05', 200),
  (27, 1448, 27, '2027-03-06', 250),
  (28, 1448, 28, '2027-03-07', 150),
  (29, 1448, 29, '2027-03-08', 150),
  (30, 1448, 30, '2027-03-09', 150);

INSERT INTO iftar_sponsorships (sponsorship_id, day_id, pledged_by, people_covered, pledged_amount, status, donation_id) VALUES
  (1, 1, 6, 150, 12000, 'paid', 97),
  (2, 5, 8, 100, 8000, 'paid', 99),
  (3, 5, 7, 50, 4000, 'pledged', NULL),
  (4, 10, 4, 30, 2400, 'pledged', NULL),
  (5, 10, 5, 60, 4800, 'paid', 101),
  (6, 15, 13, 150, 12000, 'paid', 127),
  (7, 27, 6, 150, 12000, 'pledged', NULL),
  (8, 27, 13, 100, 8000, 'pledged', NULL),
  (9, 20, 14, 75, 6000, 'cancelled', NULL),
  (10, 2, 10, 150, 12000, 'paid', 123),
  (11, 3, 11, 150, 12000, 'paid', 124),
  (12, 12, 9, 120, 9600, 'pledged', NULL),
  (13, 19, 12, 100, 8000, 'pledged', NULL),
  (14, 21, 4, 75, 6000, 'pledged', NULL);
