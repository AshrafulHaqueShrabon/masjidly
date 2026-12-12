-- =============================================================
-- Masjidly: move the sample data's dates up to today.
-- For the demo laptop only. Run it right after seed.sql:
--   reset_db (answer Y), or phpMyAdmin > masjidly > Import > demo_dates.sql
--
-- The sample data ends in early November 2026. This script moves the
-- dates forward so the newest gift falls in the last week, and "this
-- month", upcoming programs and unpaid salaries look current on demo
-- day. Ramadan days are not moved. Running it twice changes nothing.
-- =============================================================
USE masjidly;

-- The newest day in the sample data: the latest gift or expense.
SELECT GREATEST(MAX(donation_date), (SELECT MAX(expense_date) FROM expenses))
INTO @newest
FROM donations;

-- Most dates move by whole weeks, so a Friday stays a Friday (Jumu'ah collections)
-- and the newest day lands within the last 7 days.
SET @days = GREATEST(0, 7 * FLOOR(DATEDIFF(CURDATE(), @newest) / 7));

-- Salaries move by whole months instead, so salary_month stays the 1st of a month:
-- as many months as the newest day moved, but no payment may end up after today.
SET @months = PERIOD_DIFF(DATE_FORMAT(@newest + INTERVAL @days DAY, '%Y%m'),
                          DATE_FORMAT(@newest, '%Y%m'));
SELECT IF(MAX(paid_on) + INTERVAL @months MONTH > CURDATE(), GREATEST(@months - 1, 0), @months)
INTO @months
FROM salary_payments;

UPDATE donations SET donation_date = donation_date + INTERVAL @days DAY;
UPDATE expenses  SET expense_date  = expense_date  + INTERVAL @days DAY;

UPDATE programs
SET starts_at  = starts_at  + INTERVAL @days DAY,
    created_at = created_at + INTERVAL @days DAY;

-- Latest rows first, so a moved row never lands on a key that has not moved yet:
-- (prayer, effective_from) and (staff_id, salary_month) are unique.
UPDATE jamaat_times
SET effective_from = effective_from + INTERVAL @days DAY
ORDER BY effective_from DESC;

UPDATE salary_payments
SET salary_month = salary_month + INTERVAL @months MONTH,
    paid_on      = paid_on      + INTERVAL @months MONTH
ORDER BY salary_month DESC;

-- Staff joining dates move with the salaries (NULL for everyone else stays NULL).
-- created_at in users and iftar_sponsorships is when seed.sql ran, so it stays.
UPDATE users SET joining_date = joining_date + INTERVAL @months MONTH;

SELECT @days AS days_moved, @months AS salary_months_moved,
       (SELECT MAX(donation_date) FROM donations) AS newest_gift_now;
