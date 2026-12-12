# Masjidly

A mosque management system: funds, donations and receipts, expenses and salaries,
jamaat times, programs, Ramadan iftar pledges and a public transparency report.
CSE370 Database Systems Lab, Section 04, Group 05. PHP 8, MySQL (MariaDB), HTML, CSS and JavaScript.
Every query is raw SQL with prepared statements (mysqli); there is no ORM.

The build guide (`Masjidly_Build_Guide.pdf`) explains the database design and every query.
Part 2 covers setting it up, Part 6 the nine features, and Part 9 showing it on a laptop.
`Masjidly_Shell_Demo.pdf` has pasteable SQL for all nine features, for showing them from the XAMPP Shell.

## Run it on your laptop (Windows)

1. Install XAMPP from apachefriends.org (choose the PHP 8.3 version). Keep the default folder `C:\xampp`.
2. Copy this `masjidly` folder into `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\masjidly\index.php`.
3. Open the XAMPP Control Panel and press **Start** beside **Apache** and **MySQL**.
4. Double-click `database\reset_db.bat`. It creates the `masjidly` database with the sample data.
   Answer **N** to the question about dates. On demo day answer **Y**: the sample dates then move up
   to this month, so "this month", upcoming programs and unpaid salaries look current.
5. Open <http://localhost/masjidly/> in Chrome or Edge.
6. Log in as `karim@example.com` with the password `masjid123` (an admin).

On macOS the folder is `/Applications/XAMPP/xamppfiles/htdocs/`, and the reset script is
`database/reset_db.command` (run `sh reset_db.command` in Terminal if a double-click is blocked).

## Sample accounts (password `masjid123`)

| Email                  | Role   | Who                                 |
|------------------------|--------|-------------------------------------|
| karim@example.com      | admin  | Abdul Karim, treasurer              |
| rafiq@example.com      | admin  | Rafiqul Islam, secretary            |
| tanvir@example.com     | member | Tanvir Ahmed, gives every month     |
| nusrat@example.com     | member | Nusrat Jahan                        |
| mosharraf@example.com  | member | Alhaj Mosharraf Hossain, top donor  |
| imam@example.com       | staff  | Maulana Abdur Rahman, the imam      |

## Show the tables and relations in phpMyAdmin

Start **Apache** and **MySQL** in the XAMPP Control Panel, then open <http://localhost/phpmyadmin/>.

1. Click `masjidly` in the left list. The **Structure** tab lists the 10 tables and the view `fund_balances`
   (a view stores no rows; it is a saved SELECT that works out each fund's balance).
2. Click a table, then **Structure**: columns, types, primary key, UNIQUE and CHECK rules.
3. Under that table's structure, click **Relation view**: the foreign keys and what they point to.
4. Back at the database level, open **More** > **Designer** for a diagram of all the tables with their relations drawn as lines.
5. The **SQL** tab runs any query, for example the ones in the next section.

phpMyAdmin is only for looking. The pages of the website never use it; they talk to MySQL with prepared statements.

## Show the database from the XAMPP Shell

Everything above can also be done in the terminal. In the XAMPP Control Panel press **Shell**, then:

```
mysql -u root
```

XAMPP's `root` user has no password by default. At the `MariaDB [(none)]>` prompt type each line below and end it with `;`.

```sql
USE masjidly;
SHOW FULL TABLES;
DESCRIBE funds;
SHOW CREATE TABLE donations\G
SHOW INDEX FROM funds;
SELECT * FROM fund_balances;
```

- `SHOW FULL TABLES` lists the 10 tables (type `BASE TABLE`) and the view (type `VIEW`).
- `DESCRIBE` shows the columns and keys of one table; `SHOW CREATE TABLE ... \G` shows its whole definition,
  including the foreign keys and CHECK rules.
- All foreign keys of the project in one list (the relations):

```sql
SELECT table_name, column_name, referenced_table_name, referenced_column_name
FROM information_schema.KEY_COLUMN_USAGE
WHERE table_schema = 'masjidly' AND referenced_table_name IS NOT NULL
ORDER BY table_name;
```

- Type `exit` to leave.

### (Optional) Create the database from the Shell

This does the same job as `reset_db.bat`. Type it at the `MariaDB>` prompt after `mysql -u root`. Use forward slashes in the paths:

```sql
SOURCE C:/xampp/htdocs/masjidly/database/schema.sql;
SOURCE C:/xampp/htdocs/masjidly/database/seed.sql;
```

`schema.sql` drops and recreates the `masjidly` database, so everything in it is erased first.

To show the nine features themselves with SQL, use `Masjidly_Shell_Demo.pdf`: run `reset_db.bat` first,
paste its **Start** block (it sets `@admin`, the id of the admin who is "logged in"), then one block at a time.

## Features and where they are

| Member   | Feature | Pages | SQL to explain in the viva |
|----------|---------|-------|----------------------------|
| Member 1 | 1 Fund management | `admin/funds.php` | LEFT JOIN with COUNT and SUM, UNIQUE (1062), delete with NOT EXISTS |
| Member 1 | 2 Donations and receipts | `admin/donation_add.php`, `admin/donations.php`, `receipt.php` | LIKE search, INSERT with GIVES (`donor_id`, `address`), derived receipt number with `CONCAT`/`LPAD`, two joins to `users` |
| Member 1 | 3 Donor history and fund progress | `member/my_donations.php`, `admin/donor_history.php`, `fund_progress.php` | GROUP BY year and fund, HAVING with a nested subquery (above-average donors) |
| Member 2 | 4 Expense management | `admin/categories.php`, `admin/expense_add.php`, `admin/expenses.php`, `includes/finance.php` | balance from three subqueries, foreign key refusal (1451), three-table JOIN with filters |
| Member 2 | 5 Staff records | `admin/staff.php` | Staff as a subclass of User (`role = 'staff'`, CHECK constraints), LEFT JOIN with COUNT, SUM, MAX |
| Member 2 | 6 Salary payments | `admin/salaries.php`, `admin/salary_history.php` | NOT EXISTS, weak entity with PRIMARY KEY (staff_id, salary_month), PAID_FROM |
| Member 3 | 7 Jamaat times | `admin/jamaat.php`, `index.php` | correlated subquery with MAX and CURDATE, UNIQUE (prayer, effective_from) |
| Member 3 | 8 Programs and Ramadan iftar | `admin/programs.php`, `admin/ramadan.php`, `iftar_calendar.php`, `admin/sponsorships.php`, `index.php` | transactions with COMMIT/ROLLBACK, SELECT ... FOR UPDATE, LEFT JOIN with the filter in ON |
| Member 3 | 9 Transparency report | `report.php` | the `fund_balances` view, UNION ALL with CASE, ORDER BY with LIMIT |

Extensions from the proposal, also built:

| Member   | Extension | Where |
|----------|-----------|-------|
| Member 1 | 10 Yearly donation statement | `statement.php` (links on My donations and Donor history) |
| Member 2 | 11 Low-balance alert | `admin/dashboard.php`: a warning when the General Fund is below one month of salaries |
| Member 3 | 12 Report download | `admin/report_csv.php` (the **Download CSV** button on the report, admins only) |

Shared groundwork: `includes/` (database helpers, login checks, page layout), `login.php`, `register.php`,
`logout.php`, `admin/dashboard.php`, `admin/users.php`, `assets/` (style sheet, JavaScript, logo) and `database/`.
`styleguide.php` shows every style class; it is not linked from the menu.

## How every page is built

Each page does three jobs, top to bottom:

1. If a form was sent (POST): check the values, run the INSERT, UPDATE or DELETE with `db_run`,
   set a message with `flash`, and `redirect` back, so a refresh never sends the form twice.
2. Read the data with `db_all` or `db_one`.
3. Show the HTML: the header, the tables and forms, the footer.

Every value goes into the SQL through a `?` placeholder (prepared statements), and every value printed
into the page goes through `e()`, so neither SQL injection nor HTML injection is possible.
Database rules back up the PHP checks: UNIQUE (error 1062), foreign keys (1451, 1452) and CHECK (4025).

## Team rules

- Run `git pull` before you start and push when you stop.
- Agree on any change to `database/schema.sql` in the group chat first; after pulling one, run the reset script again.
- `database/reset_db.bat` deletes everything in the `masjidly` database and loads the sample data again.
