# Masjidly

A mosque website: funds, donations, expenses, staff salaries, jamaat times, programs,
Ramadan iftar and a public report. PHP + MySQL (XAMPP), HTML and CSS.

## Run it

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open http://localhost/phpmyadmin, click Import, choose `database.sql`, press Go.
   (This deletes the old `masjidly` database and loads the sample data again.)
3. Open http://localhost/masjidly/

| Who | Email | Password |
|---|---|---|
| Admin | ashra@gmail.com | 1234 |
| Member | tanvir@example.com | masjid123 |
| Staff | imam@example.com | masjid123 |

## Which file does what

| Feature | Files | Tables |
|---|---|---|
| 1 Funds | `admin/funds.php` | funds |
| 2 Donations and receipts | `admin/donation_add.php`, `admin/donations.php`, `receipt.php` | donations, funds, users |
| 3 Donor history, fund progress | `member/my_donations.php`, `admin/donor_history.php`, `fund_progress.php` | donations, funds, users |
| 4 Expenses | `admin/expenses.php`, `admin/categories.php` | expenses, expense_categories, funds |
| 5 Staff | `admin/staff.php` | users (role = 'staff') |
| 6 Salaries | `admin/salaries.php`, `admin/salary_history.php` | salary_payments, users, funds |
| 7 Jamaat times | `admin/jamaat.php`, `index.php` | jamaat_times, users |
| 8 Programs and iftar | `admin/programs.php`, `admin/ramadan.php`, `iftar_calendar.php`, `admin/sponsorships.php` | programs, ramadan_days, iftar_sponsorships, donations |
| 9 Report | `report.php` | fund_balances (view), donations, expenses, salary_payments |
| 10 Yearly statement | `statement.php` | donations, funds, users |
| 11 Low-balance alert | `admin/dashboard.php` | fund_balances, users |
| 12 Report download | `admin/report_csv.php` | same as 9 |

Shared: `includes/db.php` (connection and small functions), `includes/header.php` (menus),
`includes/footer.php`, `style.css`, `login.php`, `register.php`, `logout.php`, `admin/users.php`.

## How every page is built

1. If a form was sent (POST): check the values, run the INSERT, UPDATE or DELETE, then `go()` back to the page.
2. Run the SELECT queries with `run()`.
3. Print the HTML, with a loop for the table rows.
