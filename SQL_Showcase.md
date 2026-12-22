# Masjidly: SQL showcase for the 3 core features

How to run these:

1. Open the XAMPP Control Panel, start **MySQL**, click **Shell**.
2. Type `mysql -u root`, then `USE masjidly;`
3. Paste one query at a time (or use phpMyAdmin: `masjidly` > **SQL** tab > paste > **Go**).

Run each feature's queries in order. The last queries of each feature clean up the demo row they created.

---

## Feature 1: Funds

**1. Show every fund**
```sql
SELECT fund_id, fund_name, description, target_amount, is_active
FROM funds;
```

**2. Show only the funds that accept donations (active)**
```sql
SELECT fund_name, target_amount
FROM funds
WHERE is_active = 1
ORDER BY fund_name;
```

**3. Total raised by each fund (joins funds and donations)**
```sql
SELECT f.fund_name, COUNT(d.donation_id) AS donations, SUM(d.amount) AS raised
FROM funds f
JOIN donations d ON d.fund_id = f.fund_id
GROUP BY f.fund_id, f.fund_name
ORDER BY raised DESC;
```

**4. Money in, money out and balance of each fund (uses the `fund_balances` view)**
```sql
SELECT fund_name, total_in, total_out, balance
FROM fund_balances;
```

**5. How close each fund is to its target (percent)**
```sql
SELECT f.fund_name, f.target_amount, SUM(d.amount) AS raised,
       ROUND(SUM(d.amount) / f.target_amount * 100, 1) AS percent_of_target
FROM funds f
JOIN donations d ON d.fund_id = f.fund_id
WHERE f.target_amount IS NOT NULL
GROUP BY f.fund_id, f.fund_name, f.target_amount;
```

**6. Add a new fund**
```sql
INSERT INTO funds (fund_name, description, target_amount)
VALUES ('Demo Fund', 'Created to show INSERT', 50000);

SELECT * FROM funds WHERE fund_name = 'Demo Fund';
```

**7. Delete the demo fund (works because it has no donations or expenses yet)**
```sql
DELETE FROM funds WHERE fund_name = 'Demo Fund';

SELECT * FROM funds WHERE fund_name = 'Demo Fund';   -- Empty set
```

---

## Feature 2: Expenses

**1. The 10 newest expenses, with fund and category names (joins three tables)**
```sql
SELECT e.expense_date, f.fund_name, c.category_name, e.amount, e.description
FROM expenses e
JOIN funds f              ON f.fund_id = e.fund_id
JOIN expense_categories c ON c.category_id = e.category_id
ORDER BY e.expense_date DESC
LIMIT 10;
```

**2. Total spent from each fund**
```sql
SELECT f.fund_name, SUM(e.amount) AS total_spent
FROM expenses e
JOIN funds f ON f.fund_id = e.fund_id
GROUP BY f.fund_id, f.fund_name
ORDER BY total_spent DESC;
```

**3. Total per category (LEFT JOIN keeps categories that were never used)**
```sql
SELECT c.category_name, COUNT(e.expense_id) AS times_used,
       COALESCE(SUM(e.amount), 0) AS total
FROM expense_categories c
LEFT JOIN expenses e ON e.category_id = c.category_id
GROUP BY c.category_id, c.category_name
ORDER BY total DESC;
```

**4. Expenses inside a date range (January 2026)**
```sql
SELECT expense_date, voucher_no, amount, description
FROM expenses
WHERE expense_date BETWEEN '2026-01-01' AND '2026-01-31'
ORDER BY expense_date;
```

**5. The 5 biggest expenses**
```sql
SELECT expense_date, amount, description
FROM expenses
ORDER BY amount DESC
LIMIT 5;
```

**6. Record a new expense (the admin with user_id 1 is the one recording it)**
```sql
INSERT INTO expenses (fund_id, category_id, amount, expense_date, voucher_no, description, recorded_by)
VALUES (1, 1, 500, CURDATE(), 'DEMO-001', 'Demo electricity bill', 1);

SELECT e.expense_id, e.amount, e.description, u.full_name AS recorded_by
FROM expenses e
JOIN users u ON u.user_id = e.recorded_by
WHERE e.voucher_no = 'DEMO-001';
```

**7. Delete the demo expense, then prove it is gone**
```sql
DELETE FROM expenses WHERE voucher_no = 'DEMO-001';

SELECT * FROM expenses WHERE voucher_no = 'DEMO-001';   -- Empty set
```

---

## Feature 3: Jamaat times

Each row is a time that is valid from `effective_from` until a newer row for the same prayer.

**1. All jamaat times, newest start date first**
```sql
SELECT prayer, jamaat_time, effective_from, note
FROM jamaat_times
ORDER BY effective_from DESC, jamaat_time;
```

**2. The times in effect today (latest start date that is not in the future, for each prayer)**
```sql
SELECT j.prayer, TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat, j.effective_from
FROM jamaat_times j
WHERE j.effective_from = (SELECT MAX(j2.effective_from)
                          FROM jamaat_times j2
                          WHERE j2.prayer = j.prayer
                            AND j2.effective_from <= CURDATE())
ORDER BY j.jamaat_time;
```

**3. Changes that start in the future (may be empty until you run query 5)**
```sql
SELECT prayer, jamaat_time, effective_from
FROM jamaat_times
WHERE effective_from > CURDATE()
ORDER BY effective_from;
```

**4. Full history of one prayer, with the admin who set each time (Fajr)**
```sql
SELECT j.effective_from, j.jamaat_time, u.full_name AS set_by
FROM jamaat_times j
JOIN users u ON u.user_id = j.set_by
WHERE j.prayer = 'fajr'
ORDER BY j.effective_from DESC;
```

**5. Add a planned change that starts in 7 days (now query 3 shows it)**
```sql
INSERT INTO jamaat_times (prayer, jamaat_time, effective_from, note, set_by)
VALUES ('fajr', '05:00:00', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Demo change', 1);
```

**6. Correct that time (we typed it wrong)**
```sql
UPDATE jamaat_times
SET jamaat_time = '05:10:00'
WHERE note = 'Demo change';

SELECT prayer, jamaat_time, effective_from, note FROM jamaat_times WHERE note = 'Demo change';
```

**7. Delete the planned change (only a change that has not started yet)**
```sql
DELETE FROM jamaat_times
WHERE note = 'Demo change' AND effective_from > CURDATE();

SELECT * FROM jamaat_times WHERE note = 'Demo change';   -- Empty set
```
