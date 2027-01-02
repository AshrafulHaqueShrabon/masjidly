# Masjidly

One place for a mosque's funds, donations, expenses, staff salaries, jamaat times, programs and Ramadan iftar.
Every taka is recorded against a named fund, and anyone can read the public report.

CSE370 Database Systems Lab project, Section 04, Group 05.
Built with PHP, MySQL (MariaDB in XAMPP), HTML, CSS and a little JavaScript. Every query is raw SQL that we wrote ourselves.

**Contents:**
[Set it up](#set-it-up) |
[Accounts](#accounts) |
[Who did what](#who-did-what) |
[How to present it](#how-to-present-it) |
[Questions the faculty may ask](#questions-the-faculty-may-ask) |
[Database](#database) |
[Code](#code) |
[If something goes wrong](#if-something-goes-wrong)

---

## Set it up

You need XAMPP. Tested with PHP 7.2 and MariaDB 10.4.

1. Put the project in the `htdocs` folder of XAMPP, for example `C:\xampp\htdocs\masjidly`.
   The folder name must be exactly `masjidly`, because the links use it.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Load the database in **one** of these ways:
   - **phpMyAdmin:** open http://localhost/phpmyadmin, click **Import**, choose `database.sql`, press **Go**.
   - **XAMPP Shell:** click **Shell** in the Control Panel and run
     `mysql -u root < htdocs\masjidly\database.sql`
4. Open http://localhost/masjidly/

Importing `database.sql` **deletes the old `masjidly` database** and loads the sample data again.
That also makes it the reset button: import it again after every rehearsal.

---

## Accounts

| Role | Email | Password |
|---|---|---|
| Admin (Member 1, 2 and 3) | each member has one, see below | 1234 |
| Member of the public | nusrat@example.com | masjid123 |
| Staff | imam@example.com | masjid123 |

The sample data starts with exactly three admins, one for each group member. Their emails are the first three users
in `database.sql`. This query also shows them:

```sql
SELECT user_id, email FROM users WHERE role = 'admin';
```

| Role | What it can do |
|---|---|
| **Visitor** (no login) | Home page, fund progress, iftar calendar, public report |
| **Member** | The same, plus their own donations, receipts and yearly statement, and pledging iftar |
| **Staff** | The same as a member. Admins also keep their designation, salary and joining date |
| **Admin** | Everything in the admin menu: money, staff, salaries, jamaat times, programs, Ramadan, user roles |

Anyone who registers becomes a member. An admin can make a member an admin on the **Users** page.

---

## Who did what

| No. | Feature | Type | Owner | Main files |
|---|---|---|---|---|
| 1 | Fund management | Core | **Member 1** | `admin/funds.php` |
| 2 | Donation recording and receipts | Core | **Member 1** | `admin/donation_add.php`, `admin/donations.php`, `receipt.php` |
| 3 | Donor history and fund progress | Core | **Member 1** | `admin/donor_history.php`, `member/my_donations.php`, `fund_progress.php` |
| 4 | Expense management | Core | **Member 2** | `admin/expenses.php`, `admin/categories.php` |
| 5 | Staff records | Core | **Member 2** | `admin/staff.php` |
| 6 | Salary payments | Core | **Member 2** | `admin/salaries.php`, `admin/salary_history.php` |
| 7 | Jamaat times | Core | **Member 3** | `admin/jamaat.php`, `index.php` |
| 8 | Programs and Ramadan iftar sponsorship | Core | **Member 3** | `admin/programs.php`, `admin/ramadan.php`, `iftar_calendar.php`, `admin/sponsorships.php` |
| 9 | Transparency report | Core | **Member 3** | `report.php` |
| 10 | Yearly donation statement | Extension | **Member 1** | `statement.php` |
| 11 | Low-balance alert | Extension | **Member 2** | `admin/dashboard.php` |
| 12 | Report download (CSV) | Extension | **Member 3** | `admin/report_csv.php` |

**Shared work**

| Owner | Also responsible for |
|---|---|
| **Member 1** | Login, registration and user roles (`login.php`, `register.php`, `logout.php`, `admin/users.php`), GitHub repository |
| **Member 2** | Database schema and sample data (`database.sql`), testing before each review |
| **Member 3** | Page layout and styling (`includes/header.php`, `includes/footer.php`, `style.css`), report formatting |

### Member 1: funds, donations and donors

**Feature 1, Fund management.** Admins create funds with an optional target, edit them, and switch them on or off.
The list shows money in, money out and balance.
- Tables: `funds`, and the `fund_balances` view
- Rules: fund names are unique, a target is above zero, and a fund with transactions cannot be deleted, only deactivated
- SQL to point at: the view, and the foreign keys that stop the delete

**Feature 2, Donation recording and receipts.** Admins search for the giver or choose anonymous, then save the amount,
fund, method, type and date. Every donation opens a printable receipt.
- Tables: `donations`, `funds`, `users`
- Rules: only active funds accept money, the amount is above zero, the date is not in the future, and a Jumu'ah collection has no donor
- SQL to point at: `LEFT JOIN` keeps anonymous gifts, and `CONCAT` with `LPAD` builds the receipt number from the ID

**Feature 3, Donor history and fund progress.** Members see their own gifts and yearly totals. Admins see all donors,
any donor's history, and who gave more than the average donor. Everyone sees how close each fund is to its target.
- Tables: `donations`, `funds`, `users`
- SQL to point at: `GROUP BY` with `HAVING` and a nested query

**Feature 10, Yearly donation statement.** One donor and one year: every gift and the total for each fund, ready to print.
- SQL to point at: `YEAR()` in the `WHERE`, and `GROUP BY` fund

### Member 2: expenses, staff and salaries

**Feature 4, Expense management.** Admins record expenses with a fund, category, date and voucher number,
filter them, and edit or delete them. Categories have their own page.
- Tables: `expenses`, `expense_categories`, `funds`
- Rules: an expense cannot be larger than the fund's balance, voucher numbers are unique, and a category in use cannot be deleted
- SQL to point at: the balance check before the `INSERT`, and one `WHERE` that handles every filter

**Feature 5, Staff records.** Admins add staff with designation, salary and joining date, edit them, and deactivate
those who leave. The list shows months paid, total paid and last month paid.
- Table: `users` (rows where `role = 'staff'`)
- Rules: staff must have a designation, a salary and a joining date (CHECK), and people who leave are never deleted
- SQL to point at: `LEFT JOIN` with `COUNT`, `SUM` and `MAX`

**Feature 6, Salary payments.** For a chosen month, admins see who is unpaid and pay each person from a fund.
Each person has a payment history.
- Tables: `salary_payments`, `users`, `funds`
- Rules: nobody is paid twice for one month, the fund must have enough money, and only active staff are paid
- SQL to point at: `NOT EXISTS` finds who is unpaid, and the two-column primary key stops a double payment

**Feature 11, Low-balance alert.** The dashboard shows a red warning when the General Fund cannot pay one month of salaries.
- SQL to point at: the balance from the view, compared with `SUM(monthly_salary)`

### Member 3: notices, iftar and reports

**Feature 7, Jamaat times.** Each time is saved with the date it starts, so changes can be entered ahead.
The home page shows today's times and the coming changes. Old times stay as history.
- Table: `jamaat_times`
- Rules: one time per prayer and start date, and only a change that has not started can be deleted
- SQL to point at: the correlated subquery that finds today's time for each prayer

**Feature 8, Programs and Ramadan iftar sponsorship.** Admins post programs and notices and set up the days of Ramadan.
Members pledge to sponsor a day. When an admin marks a pledge as paid, it becomes a donation.
- Tables: `programs`, `ramadan_days`, `iftar_sponsorships`, `donations`
- Rules: a program needs a time, a notice has none, and a pledge is paid only together with its donation
- SQL to point at: the **transaction** in `admin/sponsorships.php`, and `LEFT JOIN` with `SUM` in the calendar

**Feature 9, Transparency report.** A public page with every fund's balance, the last 12 months, the top five expense
categories of a year, and one month fund by fund.
- Tables: all the money tables, and the `fund_balances` view
- SQL to point at: `UNION ALL` puts donations, expenses and salaries into one list

**Feature 12, Report download.** The fund-by-fund table of one month as a CSV file that opens in Excel.

---

## How to present it

There are three ways. The website is the best main demo. Keep phpMyAdmin open in a second tab to show that what you did
on the website really is in the tables. The XAMPP Shell is the backup if the browser gives trouble.

| Way | Open | Best for |
|---|---|---|
| **A. Website** | http://localhost/masjidly/ | Showing what each feature does |
| **B. phpMyAdmin** | http://localhost/phpmyadmin | Showing tables, keys, relationships and queries |
| **C. XAMPP Shell** | Control Panel > **Shell** | Running SQL by hand |

### Before you start

- [ ] Start Apache and MySQL
- [ ] Import `database.sql` again, so the data is clean
- [ ] Open the website and log in as an admin
- [ ] Open a **private window** (Ctrl+Shift+N) and log in there as nusrat@example.com. Now you can show both sides without logging out
- [ ] Open phpMyAdmin in another tab and click `masjidly`
- [ ] Open [SQL_Showcase.md](SQL_Showcase.md), ready to copy queries

### Suggested order (about 15 minutes)

| Time | Who | What |
|---|---|---|
| 1 min | Anyone | The problem: one handwritten khata, so nobody knows how much each fund holds |
| 2 min | Member 2 | The database: tables, keys and relationships (way B, steps 1 to 3) |
| 4 min | Member 1 | Features 1, 2, 3 and 10 |
| 4 min | Member 2 | Features 4, 5, 6 and 11 |
| 4 min | Member 3 | Features 7, 8, 9 and 12 |

For every feature, do three things: **show it working**, **break a rule on purpose**, then **show the SQL** that protects it.

### A. Website demo, step by step

The amounts below are right after a fresh import.

#### Member 1

| Step | Do this | You should see |
|---|---|---|
| 1 | **Funds**: create `Demo Fund` with target 50000 | *Fund saved.* |
| 2 | Press **Delete** on General Fund | Refused: *This fund has transactions, so it cannot be deleted. Deactivate it instead.* |
| 3 | Press **Delete** on Demo Fund | *Fund deleted.* It had no transactions |
| 4 | **Donations > Record a donation**: search `Nusrat`, General Fund, amount 500, save | The receipt opens, number `MSJ-000132` |
| 5 | Record another one for Nusrat with the type **Jumu'ah collection** | Refused: *A Jumu'ah collection has no donor...* |
| 6 | **Donors**: open Nusrat Jahan in the table | The new Tk 500 gift is in the list |
| 7 | Click **Yearly statement**, then set the year to 2026 | Every gift of that year, with totals per fund |
| 8 | In the private window, open **My donations** | The member sees the same gift, and only their own |
| 9 | Open **Fund progress** | Raised amount and percentage for each fund with a target |

To show user roles: open **Users** and press **Make admin** next to Nusrat. When you refresh the private window, the admin menu appears.
Press **Make member** and it disappears again.

#### Member 2

| Step | Do this | You should see |
|---|---|---|
| 1 | **Expenses**: pay 5000 from Winter Blanket Drive | Refused: *Not enough money in this fund. It has Tk 4,000.00.* |
| 2 | Pay 1000 from the same fund, voucher `DEMO-1` | *Expense saved.* |
| 3 | Save another expense with voucher `DEMO-1` | Refused: *that voucher number is already used* |
| 4 | Delete the demo expense | *Expense deleted. Its money is back in the fund.* |
| 5 | **Categories**: delete Electricity | Refused, because expenses use it |
| 6 | **Staff**: show months paid and total paid, then click a name | That person's salary history |
| 7 | **Salaries**: choose December 2026 and press **Show** | Four people are not paid yet |
| 8 | Pay Jamal Uddin from **Winter Blanket Drive** | Refused: that fund has only Tk 4,000.00 |
| 9 | Pay Jamal Uddin from **General Fund** | *Salary paid to Jamal Uddin.* He moves to the paid table |
| 10 | Add an expense of 660000 from General Fund, then open **Dashboard** | The red **Low balance** warning |
| 11 | Delete that expense and open **Dashboard** again | The warning is gone |

To show that nobody can be paid twice, run query **6.5** from [SQL_Showcase.md](SQL_Showcase.md). The database refuses it.

#### Member 3

| Step | Do this | You should see |
|---|---|---|
| 1 | Open **Home** | Today's jamaat times, coming changes, notices and programs |
| 2 | **Jamaat times**: add an Isha time that starts tomorrow | *Jamaat time saved.* **Home** now lists it as a coming change |
| 3 | Add Isha for the same date again | Refused: *This prayer already has a time starting on that date.* |
| 4 | Delete the planned change | *Planned change deleted.* |
| 5 | **Programs**: post a waz without a date | Refused: *A program needs a date and time. Only a notice has none.* |
| 6 | Add a future date and post it again | It appears on **Home** |
| 7 | In the private window, open **Iftar calendar** and pledge day 4 for 50 people, Tk 4000 | *Your pledge for day 4 is saved...* The day now needs 100 more people |
| 8 | As admin, open **Iftar pledges**, check that the pledge came from Nusrat and press **Mark paid** | *Paid. The money is in the Ramadan Iftar fund.* |
| 9 | Click **receipt** on that pledge | The pledge is now a real donation with a receipt |
| 10 | Open **Report**, set the year to 2026 and the month to December 2026 | The four tables, without needing a login |
| 11 | As admin, click **Download CSV** on that page | The same month as an Excel file |

### B. phpMyAdmin demo

1. Open http://localhost/phpmyadmin and click `masjidly` on the left. You see 10 tables and 1 view.
2. Click a table, then **Structure** to show its columns and keys, or **Browse** to show its rows.
3. Click `masjidly` again, then **Designer** (it may be under **More**). It draws the tables with lines for the foreign keys,
   so you can compare it with the relational schema diagram.
4. Open the **SQL** tab, paste a block from [SQL_Showcase.md](SQL_Showcase.md) and press **Go**.
   The file covers all 12 features, grouped by member.
5. To connect it with the website: record a donation on the website, then run query **2.1**. The new row is at the top.

| Member | Strongest queries to run | What they show |
|---|---|---|
| **Member 1** | 3.4, 2.1, 1.7 | Nested query with `HAVING`, `LEFT JOIN`, foreign key protection |
| **Member 2** | 6.1, 6.5, 5.1 | `NOT EXISTS`, two-column primary key, `LEFT JOIN` with totals |
| **Member 3** | 8.4, 7.2, 9.2 | Transaction with `ROLLBACK`, correlated subquery, `UNION ALL` |

### C. XAMPP Shell demo

1. In the XAMPP Control Panel, start **MySQL** and click **Shell**.
2. Type these lines:

   ```
   mysql -u root
   USE masjidly;
   SHOW TABLES;
   DESCRIBE donations;
   ```

3. Copy a block from [SQL_Showcase.md](SQL_Showcase.md), right-click in the Shell to paste it, and press Enter.
4. For a wide result, end the query with `\G` instead of `;`.
5. Type `exit` to leave.

---

## Questions the faculty may ask

**Everyone should know these**

- **Is the database normalized?** Yes, every table is in 3NF. Each column depends only on its table's key, and values that can be
  calculated, such as a fund's balance or a receipt number, are not stored.
- **Why are admins, members and staff in one table?** They are disjoint subclasses of User, mapped with option 8C: one table, with `role` as the
  type attribute. CHECK constraints make the staff columns required for staff and NULL for everyone else.
- **How do you prevent SQL injection?** Every query is a prepared statement. Values are sent separately and never joined into the SQL text.
- **How are passwords stored?** Only as hashes, made with PHP's `password_hash()` and checked with `password_verify()`.

**Member 1**

- **Where is the receipt number stored?** Nowhere. It is a derived attribute built from `donation_id`, so 102 becomes `MSJ-000102`.
- **How is a balance calculated?** The `fund_balances` view does donations minus expenses minus salaries. Each total has its own subquery, because
  joining the tables would repeat rows. Query **9.4** shows the wrong result a join gives.
- **Why can `donor_id` be NULL?** Anonymous gifts and the Jumu'ah box have no known giver. That is also why GIVES has partial participation.
- **Does the target limit a fund?** No. It is only used to show progress.

**Member 2**

- **Why is SALARY_PAYMENT a weak entity?** A month alone does not identify a payment. It needs its staff member, so the key is `staff_id` + `salary_month`.
- **What stops a fund from being overspent?** The page reads the balance from the view and refuses a larger expense or salary before it saves anything.
- **Why deactivate staff instead of deleting them?** Their old payments must stay in the accounts, and the foreign key would block the delete.

**Member 3**

- **How does the home page know today's time?** For each prayer it takes the row with the latest start date that is not in the future.
- **Why is a transaction needed for a pledge?** Marking it as paid adds a donation **and** updates the pledge. If one fails, both are undone.
- **Who made a pledge?** The account that pledged is saved in `pledged_by`, so the admin sees the name and email before confirming. Who actually paid is recorded on the donation, because it can be someone else.
- **Why `UNION ALL` in the report?** Income and spending are in three tables. It stacks them into one list that can be grouped by month.

---

## Database

10 tables and 1 view. Run query **0.3** in [SQL_Showcase.md](SQL_Showcase.md) to list all 14 foreign keys.

| Table | What one row is | Primary key | Foreign keys |
|---|---|---|---|
| `users` | An admin, member or staff person | `user_id` | |
| `funds` | A named fund | `fund_id` | |
| `donations` | Money that came in | `donation_id` | `fund_id`, `recorded_by`, `donor_id` |
| `expense_categories` | A kind of expense | `category_id` | |
| `expenses` | Money that went out | `expense_id` | `fund_id`, `category_id`, `recorded_by` |
| `salary_payments` | One month's salary of one person | `staff_id` + `salary_month` | `staff_id`, `fund_id`, `paid_by` |
| `jamaat_times` | A prayer's time from a start date | `jamaat_id` | `set_by` |
| `programs` | A program or a notice | `program_id` | `posted_by` |
| `ramadan_days` | One day of Ramadan | `day_id` | |
| `iftar_sponsorships` | A pledge for one day | `sponsorship_id` | `day_id`, `pledged_by`, `donation_id` |
| `fund_balances` (view) | Money in, money out and balance of a fund | | |

---

## Code

| File or folder | What it holds |
|---|---|
| `includes/db.php` | The connection and the small functions every page uses |
| `includes/header.php`, `includes/footer.php` | The menus and the page frame |
| `admin/` | Pages only admins can open |
| `member/` | Pages for any logged-in user |
| `style.css` | The only stylesheet |
| `sort.js` | Sorts any table when a column heading is clicked |
| `database.sql` | Tables, view and sample data |
| `SQL_Showcase.md` | Queries for all 12 features |

Every page is built the same way:

1. If a form was sent (POST), check the values, run the `INSERT`, `UPDATE` or `DELETE`, then `go()` back to the page with a message.
2. Run the `SELECT` queries with `run()`.
3. Print the HTML, with a loop for the table rows.

| Function in `db.php` | What it does |
|---|---|
| `run($sql, $values)` | Runs a prepared statement. Each `?` is filled from `$values` |
| `run_one($sql, $values)` | The same, but returns only the first row |
| `e($text)` | Prints text safely in HTML |
| `go($page, $message)` | Goes to another page and shows a message there once |
| `login_only()`, `admin_only()` | Put at the top of a page to protect it |

---

## If something goes wrong

| Problem | Fix |
|---|---|
| *Cannot connect to MySQL* | Start MySQL in the Control Panel and import `database.sql` |
| Apache does not start | Another program uses port 80. Close it, or stop IIS or Skype, then start Apache again |
| *Object not found* (404) | The folder must be `htdocs\masjidly`, and the address http://localhost/masjidly/ |
| You see PHP code instead of the page | Open it through http://localhost, not by double-clicking the file |
| *Wrong email or password* for a sample account | The database is from an older version. Import `database.sql` again |
| Donations or Expenses looks empty | The list starts from 1 January of this year. Set **From** to 2026-01-01 and press **Show** |
| The numbers differ from this guide | Someone added data. Import `database.sql` again |
