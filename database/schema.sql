-- =============================================================
-- Masjidly database schema
-- CSE370 Database Systems Lab project
-- Run in the XAMPP shell:  mysql -u root -p < schema.sql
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
  password_hash  VARCHAR(255) NOT NULL,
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
  people_covered INT NOT NULL,
  pledged_amount DECIMAL(10,2) NOT NULL,
  status         ENUM('pledged', 'paid', 'cancelled') NOT NULL DEFAULT 'pledged',
  donation_id    INT NULL UNIQUE,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (people_covered > 0),
  CHECK (pledged_amount > 0),
  CHECK ((status = 'paid') = (donation_id IS NOT NULL)),
  FOREIGN KEY (day_id)      REFERENCES ramadan_days(day_id),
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
