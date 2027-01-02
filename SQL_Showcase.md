# Masjidly: SQL showcase for all 12 features

Use this file to present the project with **phpMyAdmin** or the **XAMPP Shell**.
The website demo and the setup steps are in [README.md](README.md).

## How to run the queries

**In phpMyAdmin:** open http://localhost/phpmyadmin, click `masjidly` on the left, open the **SQL** tab,
paste one block and press **Go**.

**In the XAMPP Shell:** start MySQL in the XAMPP Control Panel, click **Shell**, then type:

```
mysql -u root
USE masjidly;
```

Paste one block at a time and press Enter. If a result is too wide to read, end the query with `\G` instead of `;`.

**Good to know**

- Paste a whole block at once. The blocks that change data clean up after themselves.
- Blocks marked **must fail** are there on purpose: the red error is the database protecting a rule.
- Run a feature's blocks in order.
- To get the original data back at any time, import `database.sql` again.

---

## Start here: the whole database

**0.1 All the tables (10 tables and 1 view)**
```sql
SHOW FULL TABLES;
```

**0.2 The users table: one table for admins, members and staff**
```sql
DESCRIBE users;
```

**0.3 Every foreign key in the database (14 rows)**
```sql
SELECT table_name, column_name, referenced_table_name, referenced_column_name
FROM information_schema.key_column_usage
WHERE table_schema = 'masjidly' AND referenced_table_name IS NOT NULL
ORDER BY table_name, column_name;
```

---

# Member 1

## Feature 1: Fund management

**1.1 Show every fund**
```sql
SELECT fund_id, fund_name, description, target_amount, is_active
FROM funds;
```

**1.2 Show only the funds that accept donations (active)**
```sql
SELECT fund_name, target_amount
FROM funds
WHERE is_active = 1
ORDER BY fund_name;
```

**1.3 Total raised by each fund (joins funds and donations)**
```sql
SELECT f.fund_name, COUNT(d.donation_id) AS donations, SUM(d.amount) AS raised
FROM funds f
JOIN donations d ON d.fund_id = f.fund_id
GROUP BY f.fund_id, f.fund_name
ORDER BY raised DESC;
```

**1.4 Money in, money out and balance of each fund (uses the `fund_balances` view)**
```sql
SELECT fund_name, total_in, total_out, balance
FROM fund_balances;
```

**1.5 Add a new fund**
```sql
INSERT INTO funds (fund_name, description, target_amount)
VALUES ('Demo Fund', 'Created to show INSERT', 50000);

SELECT * FROM funds WHERE fund_name = 'Demo Fund';
```

**1.6 Delete the demo fund (works because it has no donations or expenses yet)**
```sql
DELETE FROM funds WHERE fund_name = 'Demo Fund';

SELECT * FROM funds WHERE fund_name = 'Demo Fund';   -- Empty set
```

**1.7 Must fail: a fund that has transactions cannot be deleted (foreign key)**
```sql
DELETE FROM funds WHERE fund_id = 1;
```

**1.8 Must fail: a target must be above zero (CHECK)**
```sql
INSERT INTO funds (fund_name, target_amount) VALUES ('Zero Fund', 0);
```

## Feature 2: Donation recording and receipts

**2.1 The 10 newest donations. LEFT JOIN keeps the anonymous ones, and the receipt number is built from the ID**
```sql
SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no, d.donation_date,
       COALESCE(u.full_name, 'Anonymous') AS donor, f.fund_name, d.donation_type, d.amount
FROM donations d
JOIN funds f      ON f.fund_id = d.fund_id
LEFT JOIN users u ON u.user_id = d.donor_id
ORDER BY d.donation_id DESC
LIMIT 10;
```

**2.2 One receipt (users is joined twice: the donor, and the admin who recorded it)**
```sql
SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no, donor.full_name AS received_from,
       d.address, f.fund_name, d.amount, d.method, admin.full_name AS received_by
FROM donations d
LEFT JOIN users donor ON donor.user_id = d.donor_id
JOIN users admin      ON admin.user_id = d.recorded_by
JOIN funds f          ON f.fund_id = d.fund_id
WHERE d.donation_id = 5;
```

**2.3 Record a donation (donor 4 gives Tk 500 to the General Fund)**
```sql
INSERT INTO donations (donor_id, fund_id, amount, method, donation_type, donation_date, note, recorded_by)
VALUES (4, 1, 500, 'cash', 'regular', CURDATE(), 'Demo donation', 1);

SELECT CONCAT('MSJ-', LPAD(donation_id, 6, '0')) AS receipt_no, amount, donation_date
FROM donations
WHERE note = 'Demo donation';
```

**2.4 Delete the demo donation**
```sql
DELETE FROM donations WHERE note = 'Demo donation';

SELECT * FROM donations WHERE note = 'Demo donation';   -- Empty set
```

**2.5 Total collected by donation type**
```sql
SELECT donation_type, COUNT(*) AS donations, SUM(amount) AS total
FROM donations
GROUP BY donation_type
ORDER BY total DESC;
```

**2.6 Must fail: an amount must be above zero (CHECK)**
```sql
INSERT INTO donations (fund_id, amount, donation_date, recorded_by)
VALUES (1, 0, CURDATE(), 1);
```

## Feature 3: Donor history and fund progress

**3.1 Every gift of one donor**
```sql
SELECT d.donation_date, f.fund_name, d.method, d.amount
FROM donations d
JOIN funds f ON f.fund_id = d.fund_id
WHERE d.donor_id = 4
ORDER BY d.donation_date DESC;
```

**3.2 That donor's totals per year and fund**
```sql
SELECT YEAR(d.donation_date) AS year, f.fund_name, COUNT(*) AS gifts, SUM(d.amount) AS total
FROM donations d
JOIN funds f ON f.fund_id = d.fund_id
WHERE d.donor_id = 4
GROUP BY YEAR(d.donation_date), f.fund_id, f.fund_name
ORDER BY year DESC, total DESC;
```

**3.3 All donors and how much they gave**
```sql
SELECT u.full_name, COUNT(*) AS gifts, SUM(d.amount) AS total
FROM users u
JOIN donations d ON d.donor_id = u.user_id
GROUP BY u.user_id, u.full_name
ORDER BY u.full_name;
```

**3.4 Donors who gave more than the average donor (HAVING with a nested query)**
```sql
SELECT u.full_name, COUNT(*) AS gifts, SUM(d.amount) AS total
FROM users u
JOIN donations d ON d.donor_id = u.user_id
GROUP BY u.user_id, u.full_name
HAVING SUM(d.amount) > (SELECT AVG(donor_total)
                        FROM (SELECT SUM(amount) AS donor_total
                              FROM donations
                              WHERE donor_id IS NOT NULL
                              GROUP BY donor_id) AS totals)
ORDER BY total DESC;
```

**3.5 How close each fund is to its target (percent)**
```sql
SELECT f.fund_name, f.target_amount, COALESCE(SUM(d.amount), 0) AS raised,
       ROUND(COALESCE(SUM(d.amount), 0) * 100 / f.target_amount, 1) AS percent_of_target
FROM funds f
LEFT JOIN donations d ON d.fund_id = f.fund_id
WHERE f.target_amount IS NOT NULL
GROUP BY f.fund_id, f.fund_name, f.target_amount
ORDER BY percent_of_target DESC;
```

## Feature 10: Yearly donation statement

**10.1 One donor, one year: the total given to each fund**
```sql
SELECT f.fund_name, COUNT(*) AS gifts, SUM(d.amount) AS total
FROM donations d
JOIN funds f ON f.fund_id = d.fund_id
WHERE d.donor_id = 6 AND YEAR(d.donation_date) = 2026
GROUP BY f.fund_id, f.fund_name
ORDER BY total DESC;
```

**10.2 The same donor and year: every gift with its receipt number**
```sql
SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no, d.donation_date, f.fund_name, d.method, d.amount
FROM donations d
JOIN funds f ON f.fund_id = d.fund_id
WHERE d.donor_id = 6 AND YEAR(d.donation_date) = 2026
ORDER BY d.donation_date;
```

---

# Member 2

## Feature 4: Expense management

**4.1 The 10 newest expenses, with fund and category names (joins three tables)**
```sql
SELECT e.expense_date, f.fund_name, c.category_name, e.amount, e.description
FROM expenses e
JOIN funds f              ON f.fund_id = e.fund_id
JOIN expense_categories c ON c.category_id = e.category_id
ORDER BY e.expense_date DESC
LIMIT 10;
```

**4.2 Total spent from each fund**
```sql
SELECT f.fund_name, SUM(e.amount) AS total_spent
FROM expenses e
JOIN funds f ON f.fund_id = e.fund_id
GROUP BY f.fund_id, f.fund_name
ORDER BY total_spent DESC;
```

**4.3 Total per category (LEFT JOIN keeps categories that were never used)**
```sql
SELECT c.category_name, COUNT(e.expense_id) AS times_used,
       COALESCE(SUM(e.amount), 0) AS total
FROM expense_categories c
LEFT JOIN expenses e ON e.category_id = c.category_id
GROUP BY c.category_id, c.category_name
ORDER BY total DESC;
```

**4.4 Expenses inside a date range (January 2026)**
```sql
SELECT expense_date, voucher_no, amount, description
FROM expenses
WHERE expense_date BETWEEN '2026-01-01' AND '2026-01-31'
ORDER BY expense_date;
```

**4.5 The 5 biggest expenses**
```sql
SELECT expense_date, amount, description
FROM expenses
ORDER BY amount DESC
LIMIT 5;
```

**4.6 What the website asks before it saves an expense: how much does this fund have left?**
```sql
SELECT fund_name, balance
FROM fund_balances
WHERE fund_id = 6;
```

**4.7 Record a new expense (the admin with user_id 1 is the one recording it)**
```sql
INSERT INTO expenses (fund_id, category_id, amount, expense_date, voucher_no, description, recorded_by)
VALUES (1, 1, 500, CURDATE(), 'DEMO-001', 'Demo electricity bill', 1);

SELECT e.expense_id, e.amount, e.description, u.full_name AS recorded_by
FROM expenses e
JOIN users u ON u.user_id = e.recorded_by
WHERE e.voucher_no = 'DEMO-001';
```

**4.8 Delete the demo expense, then prove it is gone**
```sql
DELETE FROM expenses WHERE voucher_no = 'DEMO-001';

SELECT * FROM expenses WHERE voucher_no = 'DEMO-001';   -- Empty set
```

**4.9 Must fail: a voucher number can be used only once (UNIQUE)**
```sql
INSERT INTO expenses (fund_id, category_id, amount, expense_date, voucher_no, recorded_by)
VALUES (1, 1, 500, CURDATE(), 'EL-2601', 1);
```

**4.10 Must fail: a category that is in use cannot be deleted (foreign key)**
```sql
DELETE FROM expense_categories WHERE category_id = 1;
```

## Feature 5: Staff records

**5.1 Every staff member with months paid and total paid (LEFT JOIN keeps staff who were never paid)**
```sql
SELECT u.full_name, u.designation, u.monthly_salary, u.is_active,
       COUNT(p.salary_month) AS months_paid, COALESCE(SUM(p.amount), 0) AS total_paid,
       MAX(p.salary_month) AS last_month_paid
FROM users u
LEFT JOIN salary_payments p ON p.staff_id = u.user_id
WHERE u.role = 'staff'
GROUP BY u.user_id, u.full_name, u.designation, u.monthly_salary, u.is_active
ORDER BY u.is_active DESC, u.full_name;
```

**5.2 Add a staff member, then mark them as left (is_active = 0)**
```sql
INSERT INTO users (full_name, email, phone, password_hash, role, designation, monthly_salary, joining_date, is_active)
VALUES ('Demo Khadem', 'demo.khadem@example.com', '01700000099', 'no login', 'staff', 'khadem', 7000, CURDATE(), 1);

UPDATE users SET is_active = 0 WHERE email = 'demo.khadem@example.com';

SELECT full_name, role, designation, monthly_salary, is_active
FROM users
WHERE email = 'demo.khadem@example.com';
```

**5.3 Delete the demo staff member (possible only because they were never paid)**
```sql
DELETE FROM users WHERE email = 'demo.khadem@example.com';
```

**5.4 Must fail: staff need a designation, a salary and a joining date (CHECK)**
```sql
INSERT INTO users (full_name, email, password_hash, role)
VALUES ('No Salary', 'no.salary@example.com', 'no login', 'staff');
```

## Feature 6: Salary payments

**6.1 Who is still unpaid for December 2026? (NOT EXISTS)**
```sql
SELECT u.full_name, u.designation, u.monthly_salary
FROM users u
WHERE u.role = 'staff' AND u.is_active = 1 AND u.joining_date <= LAST_DAY('2026-12-01')
  AND NOT EXISTS (SELECT 1 FROM salary_payments p
                  WHERE p.staff_id = u.user_id AND p.salary_month = '2026-12-01')
ORDER BY u.full_name;
```

**6.2 Payment history of one person, with the admin who paid**
```sql
SELECT DATE_FORMAT(p.salary_month, '%M %Y') AS salary_for, p.paid_on, f.fund_name,
       admin.full_name AS paid_by, p.amount
FROM salary_payments p
JOIN funds f     ON f.fund_id = p.fund_id
JOIN users admin ON admin.user_id = p.paid_by
WHERE p.staff_id = 15
ORDER BY p.salary_month DESC;
```

**6.3 Salary total of every month**
```sql
SELECT DATE_FORMAT(salary_month, '%Y-%m') AS month, COUNT(*) AS people, SUM(amount) AS total
FROM salary_payments
GROUP BY salary_month
ORDER BY salary_month DESC;
```

**6.4 Pay a salary, look at it, then remove the demo payment**
```sql
INSERT INTO salary_payments (staff_id, salary_month, fund_id, amount, paid_on, paid_by)
VALUES (15, '2025-11-01', 1, 18000, '2025-12-05', 1);

SELECT * FROM salary_payments WHERE staff_id = 15 AND salary_month = '2025-11-01';

DELETE FROM salary_payments WHERE staff_id = 15 AND salary_month = '2025-11-01';
```

**6.5 Must fail: nobody is paid twice for one month (primary key = staff_id + salary_month)**
```sql
INSERT INTO salary_payments (staff_id, salary_month, fund_id, amount, paid_on, paid_by)
VALUES (15, '2026-11-01', 1, 18000, CURDATE(), 1);
```

## Feature 11: Low-balance alert

**11.1 Can the General Fund pay one month of salaries? (the alert on the dashboard)**
```sql
SELECT b.balance AS general_fund,
       (SELECT SUM(monthly_salary) FROM users WHERE role = 'staff' AND is_active = 1) AS one_month_of_salaries,
       IF(b.balance < (SELECT SUM(monthly_salary) FROM users WHERE role = 'staff' AND is_active = 1),
          'LOW BALANCE', 'Enough money') AS alert
FROM fund_balances b
WHERE b.fund_name = 'General Fund';
```

---

# Member 3

## Feature 7: Jamaat times

Each row is a time that is valid from `effective_from` until a newer row for the same prayer.

**7.1 All jamaat times, newest start date first**
```sql
SELECT prayer, jamaat_time, effective_from, note
FROM jamaat_times
ORDER BY effective_from DESC, jamaat_time;
```

**7.2 The times in effect today (latest start date that is not in the future, for each prayer)**
```sql
SELECT j.prayer, TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat, j.effective_from
FROM jamaat_times j
WHERE j.effective_from = (SELECT MAX(j2.effective_from)
                          FROM jamaat_times j2
                          WHERE j2.prayer = j.prayer
                            AND j2.effective_from <= CURDATE())
ORDER BY j.jamaat_time;
```

**7.3 Changes that start in the future (may be empty until you run query 7.5)**
```sql
SELECT prayer, jamaat_time, effective_from
FROM jamaat_times
WHERE effective_from > CURDATE()
ORDER BY effective_from;
```

**7.4 Full history of one prayer, with the admin who set each time (Fajr)**
```sql
SELECT j.effective_from, j.jamaat_time, u.full_name AS set_by
FROM jamaat_times j
JOIN users u ON u.user_id = j.set_by
WHERE j.prayer = 'fajr'
ORDER BY j.effective_from DESC;
```

**7.5 Add a planned change that starts in 7 days (now query 7.3 shows it)**
```sql
INSERT INTO jamaat_times (prayer, jamaat_time, effective_from, note, set_by)
VALUES ('fajr', '05:00:00', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Demo change', 1);
```

**7.6 Correct that time (we typed it wrong)**
```sql
UPDATE jamaat_times
SET jamaat_time = '05:10:00'
WHERE note = 'Demo change';

SELECT prayer, jamaat_time, effective_from, note FROM jamaat_times WHERE note = 'Demo change';
```

**7.7 Delete the planned change (only a change that has not started yet)**
```sql
DELETE FROM jamaat_times
WHERE note = 'Demo change' AND effective_from > CURDATE();

SELECT * FROM jamaat_times WHERE note = 'Demo change';   -- Empty set
```

**7.8 Must fail: one prayer cannot have two times starting on the same date (UNIQUE)**
```sql
INSERT INTO jamaat_times (prayer, jamaat_time, effective_from, set_by)
VALUES ('fajr', '05:00:00', '2026-12-15', 1);
```

## Feature 8: Programs and Ramadan iftar sponsorship

**8.1 Programs that have not started yet**
```sql
SELECT title, program_type, speaker, starts_at, location
FROM programs
WHERE program_type <> 'notice' AND starts_at >= NOW()
ORDER BY starts_at;
```

**8.2 The iftar calendar: people covered and still needed each day (LEFT JOIN keeps days without a pledge)**
```sql
SELECT r.day_number, r.greg_date, r.expected_people,
       COALESCE(SUM(s.people_covered), 0) AS covered,
       GREATEST(r.expected_people - COALESCE(SUM(s.people_covered), 0), 0) AS still_needed
FROM ramadan_days r
LEFT JOIN iftar_sponsorships s ON s.day_id = r.day_id AND s.status <> 'cancelled'
WHERE r.hijri_year = 1448
GROUP BY r.day_id, r.day_number, r.greg_date, r.expected_people
ORDER BY r.day_number;
```

**8.3 Every pledge, who made it, and who paid it (the payer comes from the linked donation)**
```sql
SELECT r.day_number, s.people_covered, s.pledged_amount, s.status,
       p.full_name AS pledged_by, s.donation_id, u.full_name AS paid_by
FROM iftar_sponsorships s
JOIN ramadan_days r   ON r.day_id = s.day_id
LEFT JOIN users p     ON p.user_id = s.pledged_by
LEFT JOIN donations d ON d.donation_id = s.donation_id
LEFT JOIN users u     ON u.user_id = d.donor_id
ORDER BY r.day_number;
```

**8.4 A transaction: paying a pledge changes two tables. ROLLBACK undoes both (paste the whole block at once)**
```sql
START TRANSACTION;

INSERT INTO donations (donor_id, fund_id, amount, method, donation_type, donation_date, note, recorded_by)
VALUES (4, 4, 2400, 'cash', 'iftar_sponsorship', CURDATE(), 'Demo payment', 1);

UPDATE iftar_sponsorships
SET status = 'paid', donation_id = LAST_INSERT_ID()
WHERE sponsorship_id = 4 AND status = 'pledged';

SELECT s.sponsorship_id, s.status, s.donation_id, d.note
FROM iftar_sponsorships s
JOIN donations d ON d.donation_id = s.donation_id
WHERE s.sponsorship_id = 4;

ROLLBACK;

SELECT sponsorship_id, status, donation_id FROM iftar_sponsorships WHERE sponsorship_id = 4;
```

**8.5 Must fail: a pledge cannot be paid without a donation (CHECK)**
```sql
UPDATE iftar_sponsorships SET status = 'paid' WHERE sponsorship_id = 3;
```

## Feature 9: Transparency report

**9.1 The balance of every fund**
```sql
SELECT fund_name, total_in, total_out, balance
FROM fund_balances
ORDER BY balance DESC;
```

**9.2 Income and spending of the last 12 months (UNION ALL stacks three tables into one list)**
```sql
SELECT DATE_FORMAT(t.date, '%Y-%m') AS month,
       SUM(t.money_in) AS income, SUM(t.money_out) AS spending
FROM (SELECT donation_date AS date, amount AS money_in, 0 AS money_out FROM donations
      UNION ALL
      SELECT expense_date, 0, amount FROM expenses
      UNION ALL
      SELECT paid_on, 0, amount FROM salary_payments) AS t
WHERE t.date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 11 MONTH)
GROUP BY DATE_FORMAT(t.date, '%Y-%m')
ORDER BY month;
```

**9.3 The five expense categories that cost the most in 2026**
```sql
SELECT c.category_name, COUNT(*) AS bills, SUM(e.amount) AS total
FROM expenses e
JOIN expense_categories c ON c.category_id = e.category_id
WHERE YEAR(e.expense_date) = 2026
GROUP BY c.category_id, c.category_name
ORDER BY total DESC
LIMIT 5;
```

**9.4 Why the view uses a separate subquery for each total: joining two lists repeats rows and gives a wrong sum**
```sql
SELECT (SELECT SUM(amount) FROM donations WHERE fund_id = 2) AS correct_total,
       (SELECT SUM(d.amount)
        FROM donations d
        JOIN expenses e ON e.fund_id = d.fund_id
        WHERE d.fund_id = 2) AS wrong_total_from_a_join;
```

## Feature 12: Report download

**12.1 The rows inside the CSV file for December 2026**
```sql
SELECT x.fund_name, x.income, x.spending, x.income - x.spending AS left_over
FROM (SELECT f.fund_name,
             (SELECT COALESCE(SUM(amount), 0) FROM donations
              WHERE fund_id = f.fund_id AND DATE_FORMAT(donation_date, '%Y-%m') = '2026-12') AS income,
             (SELECT COALESCE(SUM(amount), 0) FROM expenses
              WHERE fund_id = f.fund_id AND DATE_FORMAT(expense_date, '%Y-%m') = '2026-12')
           + (SELECT COALESCE(SUM(amount), 0) FROM salary_payments
              WHERE fund_id = f.fund_id AND DATE_FORMAT(paid_on, '%Y-%m') = '2026-12') AS spending
      FROM funds f) AS x
ORDER BY x.fund_name;
```
