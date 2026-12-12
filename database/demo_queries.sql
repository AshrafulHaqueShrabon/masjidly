-- =============================================================
-- Masjidly: queries to run live in phpMyAdmin in the demo or viva.
-- phpMyAdmin > masjidly > SQL: paste ONE block, then press Go.
--
-- Blocks 4 to 8 are meant to FAIL. Each error proves a rule that the
-- database itself enforces, whatever the PHP code does.
-- (MariaDB in XAMPP reports a failed CHECK as 4025; MySQL 8 as 3819.)
-- =============================================================

-- 1. Ten tables and one view
SHOW FULL TABLES;

-- 2. Fund balances: calculated by the view every time, never stored
SELECT fund_name, total_in, total_out, balance
FROM fund_balances;

-- 3. Admin, Member and Staff in one table (option 8C): role is the type attribute
SELECT role, COUNT(*) AS users, COUNT(monthly_salary) AS with_a_salary
FROM users
GROUP BY role;

-- 4. FAILS with 1062: the same person paid twice for the same month.
--    The primary key of the weak entity is (staff_id, salary_month).
INSERT INTO salary_payments (staff_id, salary_month, fund_id, amount, paid_on, paid_by)
SELECT staff_id, salary_month, fund_id, amount, paid_on, paid_by
FROM salary_payments
LIMIT 1;

-- 5. FAILS with 4025: a member cannot be given a salary (only staff rows may have one)
UPDATE users SET monthly_salary = 5000 WHERE email = 'nusrat@example.com';

-- 6. FAILS with 4025: an amount must be more than zero
INSERT INTO donations (fund_id, amount, donation_date, recorded_by)
VALUES (1, 0, CURDATE(), 1);

-- 7. FAILS with 1451: a fund that has donations cannot be deleted
DELETE FROM funds WHERE fund_name = 'General Fund';

-- 8. FAILS with 4025: a pledge can be 'paid' only when it is linked to its donation
UPDATE iftar_sponsorships SET status = 'paid' WHERE status = 'pledged' LIMIT 1;

-- 9. A receipt: the derived attribute is built by the query, not stored (GIVES: donor_id, address)
SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no,
       COALESCE(u.full_name, 'Anonymous') AS donor, d.address, f.fund_name, d.amount, d.donation_date
FROM donations d
LEFT JOIN users u ON u.user_id = d.donor_id
JOIN funds f      ON f.fund_id = d.fund_id
ORDER BY d.donation_id DESC
LIMIT 5;
