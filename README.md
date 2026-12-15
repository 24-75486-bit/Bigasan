# Integrain

Integrain is a rice retailer management system for Jun & Bebot's Rice Retailer. It has a public homepage, a staff portal, and an admin portal. Product listings and product edits are stored in MySQL; some reports and portal summaries still use sample data.

## What each screen is for

- **Homepage** (`app/Views/home.php`) – Introduces the store and products and includes the required job application form. Applicants submit their name, birthday, auto-calculated age, email, contact number, position, and a photo.
- **Staff portal** (`app/Views/staff/`) - Separate views for Dashboard (`overview.php`), Transactions, Attendance, and Salary & Requests.
- **Admin dashboard** (`app/Views/admin/dashboard.php`) – Quick view of employees, attendance, applicants, payroll, and recent transactions.
- **Employees** (`app/Views/admin/employees.php`) – Shows the employee list, roles, active status, and monthly salary.
- **Attendance** (`app/Views/admin/attendance.php`) – Shows who is present or absent and the team's attendance records.
- **Products** (`app/Views/admin/products.php`) - Admins can add and edit rice products with a name, required description, price per kilo, and picture. The description is saved in MySQL and appears in the admin list and the homepage product details modal. New products require a confirmation before they are saved. The price for a 25 kg sack is calculated automatically and shown on the admin page and homepage.
- **Applicants** (`app/Views/admin/applicants.php`) – Lists homepage applications, lets admins view applicant details and photo, schedule an interview by email, then accept or reject after the interview.
- **Salary & Payroll** (`app/Views/admin/salary.php`) – Summarizes payroll and shows each employee's basic salary, allowance, and net pay.
- **Reports** (`app/Views/admin/reports.php`) – Gives short attendance, payroll, and applicant summaries by period.

## How the UI works

1. A visitor opens `/` and sees the homepage.
2. The visitor can browse the homepage products. Selecting a product card opens a details modal with its picture, category, description, per-kilo price, and calculated 25 kg sack price. Ratings and basket actions are not shown. Visitors can also open Login or choose Apply to jump to the required application form at the bottom of the homepage. Submitting it saves the details and photo in `job_applicants` with status `for_review`.
3. After sign-in, the account opens its portal. Staff use the staff dashboard; admins use the admin dashboard and its section sidebar.
4. Choosing a sidebar section asks the `admin/views/{section}` route for that section's view. `Home::adminView()` serves the non-product admin sections; product administration is handled by `Products::adminView()`.
5. The selected admin view is inserted into `#admin-module-content` by `public/js/adminController.js`. Staff tabs load their matching view from `app/Views/staff/` into `#staff-module-content`.

### Database setup

1. Create a MySQL database named `integrain` in phpMyAdmin.
2. In `.env`, configure `database.default.hostname`, `database.default.database`, `database.default.username`, `database.default.password`, and `database.default.DBDriver` for your local MySQL account.
3. Run `php spark migrate` to create the product, account, applicant, employee, attendance, payroll, transaction, and request tables.
4. Run `php spark db:seed ProductSeeder` to add sample rice products.
5. Run `php spark db:seed IntegrainDemoSeeder` to add sample records.
6. Run `php spark db:seed AdminAccountSeeder` to create/reset the requested administrator account. Its password is stored as a hash.

`app/Database/schema.sql` is a structure-only snapshot of the configured XAMPP database (`integrain`), including tables, indexes, foreign keys, and attendance triggers. It contains no application records or credentials. Import it only into a new/empty database; it is a reference snapshot, while the versioned migrations above remain the recommended way to create or update a working database. Do not import it over a database with records because the dump contains table-drop statements.

After setup, the admin Products page saves edits to MySQL. Product pictures can be JPG, PNG, or WEBP files up to 2 MB and are stored in `public/uploads/products/`. Product descriptions are required and limited to 1,000 characters. The homepage reloads the name, description, picture, category, and price from the same `products` table; the 25 kg sack price is calculated as per-kilo price multiplied by 25.

The database structure also includes:

- Required applicant addresses are stored in `job_applicants.address`. When an application is accepted, the address is copied to `employees.address` and shown in the admin applicant view and staff password confirmation.

- `users` for admin and staff accounts, including password hashes and account roles.
- `password_reset_tokens` for expiring, single-use password reset tokens. Store only a hash of each reset token.
- Forgot Password asks the user to confirm sending a six-digit code to their account email. The code expires after 10 minutes, allows up to five incorrect attempts, and only its SHA-256 hash is stored in `password_reset_tokens`. A valid code opens the new-password and confirmation step, then saves a fresh password hash in `users`. Apply pending schema changes with `php spark migrate`.
- `employees` and `job_applicants` for staff records and homepage applications. Applicant age can be calculated from `birthday` rather than stored separately.
- `attendance_records`, `payroll_records`, `employee_transactions`, and `salary_advance_requests` for the staff and admin screens.
- Reports can be calculated from attendance, payroll, and applicant records; they do not need a duplicate report table.

Homepage applications are saved in `job_applicants` with their birthday and `photo_path`. Age is calculated from the birthday and is not duplicated in the database. New applications start with `for_review`. Admin sets the interview date and time; both are saved in `job_applicants.interview_date` and `job_applicants.interview_time` before the invitation email is sent. The email includes the date, time, store name, `Jun's Bebot Bigasan around Plaza`, and address, `Jun Ignacio, Brgy 2, Lian, Batangas`. The application then has `interview_scheduled` status, and Admin can use **Edit / resend invite** to resend the invitation or update its schedule. `interview_email_status` and `interview_email_sent_at` track delivery. Accept and Reject actions appear after scheduling even if email delivery fails; the backend blocks account creation until the invitation has successfully sent. Admin can archive an applicant from the Applicants page; the complete application and review history are preserved in Settings > Archive and can be restored. The decision can be made after the scheduled interview time. Acceptance creates a linked `users` login in `must_change_password` state and a new `employees` record, then emails the temporary login credentials; if that email fails, the database transaction is rolled back and the account is not created. The applicant's photo is copied by reference to the employee profile. A secure random 16-character temporary password is emailed; it is stored in the database only as a password hash. First login requires the employee to confirm their profile details and set a new password of at least 10 characters before staff pages are available. Application photos must be JPG, PNG, or WEBP and no larger than 2 MB. They are stored in `public/uploads/applicants/`.

Applications cannot reuse a name already present in the applicant or employee records. Names are compared case-insensitively with repeated spaces normalized; a duplicate is rejected with `This name already exists.` The `full_name_key` unique index also blocks simultaneous duplicate submissions at the database level.

To enable applicant email, copy the SMTP settings listed in `env` into `.env` and configure `email.fromEmail`, `email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPPort` (normally 587), and `email.SMTPCrypto` (normally `tls`). The interview date is not saved unless the invitation email sends successfully. Rejection and hiring notifications also require email delivery before the final decision is saved. Never commit `.env` or share the SMTP app password.

Schema changes are added as new migration files under `app/Database/Migrations/`. Migration `2026-12-04-000015_AddProductDescriptions.php` adds `products.description` and fills existing product rows with variety-based descriptions. Migration `2026-12-07-000019_AddInterviewEmailStatus.php` adds interview invitation delivery tracking. Migration `2026-12-08-000020_AddApplicantInterviewTime.php` adds `job_applicants.interview_time`. Migration `2026-12-11-000021_AddApplicantArchive.php` adds `job_applicants.archived_at`; employee, product, and applicant archives are managed from Admin Settings and restored without changing their saved record data. Run `php spark migrate` after pulling this update. Update the versioned migration and matching model when the system's fields change; this keeps future database updates repeatable.

Employee, product, and applicant archives are managed in Admin Settings > Archive. Restore returns the original saved record; employee attendance, payroll, advances, and linked login remain intact while archived. Each archive row also has **Delete permanently**, which requires a Yes/No confirmation. Permanent deletion cannot be undone: deleting an employee also removes their linked login and cascades through attendance, payroll, advance, and repayment history; deleting a product removes its archived database row and uploaded image; deleting an applicant removes its application and its photo unless that photo is still used by the linked employee profile. Applicants first move to the archive from the Applicants page. Migration `2026-12-06-000018_AddEmployeeAndProductArchives.php` adds employee and product archive fields, while `2026-12-11-000021_AddApplicantArchive.php` adds applicant archive support. Run `php spark migrate` to apply outstanding migrations.

Product changes, applications, login, hiring, employee attendance, staff attendance/pay summaries, password resets, and salary requests are connected to MySQL. Payroll reports and some other admin/staff sections still contain sample UI data.

## Code structure (MVC)

Keep each kind of code in its matching layer so features are easy to find:

- `app/Config/Routes.php` – URL-to-controller mappings. Admin and staff sections are loaded through the `admin/views/{section}` and `staff/views/{section}` routes.
- `app/Controllers/` – Request handling, authorization, validation, and coordination between models, services, and views. `Home` assembles portal sections; `Applicants`, `Products`, `Attendance`, `SalaryAdvances`, and `EmployeeArchives` handle their related actions.
- `app/Models/` – Database table definitions and record access for applicants, employees, users, products, attendance, payroll, and transactions.
- `app/Libraries/AttendanceService.php` – Shared attendance and work-hour calculations used by the portal.
- `app/Views/home.php` – Homepage and portal shell; `app/Views/partials/` – reusable page fragments such as the team cards.
- `app/Views/admin/`, `app/Views/staff/`, and `app/Views/emails/` – Admin pages, staff pages, and email templates, respectively.
- `app/Database/Migrations/` and `app/Database/Seeds/` – Versioned schema changes and optional starting/demo records.
- `public/css/` and `public/js/` – Browser styles and interactions. Keep database writes and business rules in the backend, not in these files.
- `public/images/` and `public/uploads/` – Public images and user-uploaded files.

For a new feature, add or update its route, controller action, model/service logic, view, and browser script only as needed. Keep database schema changes in a new migration instead of editing an already-applied migration. The `app/index.html` file is CodeIgniter's directory-access placeholder; the actual web entry point is `public/index.php`.

The templates use clear page landmarks (`main`, `section`, `nav`) and tables with `thead` and `tbody` so the page structure and labels are easy to follow.

## Run locally

1. Install the project dependencies with Composer.
2. Copy `env` to `.env` and set the `app.baseURL` value for your local address.
3. Point your web server at the project's `public` folder, or run `php spark serve` from this folder.
4. Configure MySQL as described in Product database setup, then run the migrations and seeders.
5. Open the configured local URL. The `/` route shows the homepage.

PHP 8.2 or newer is required. MySQL must be configured before running migrations, seeders, or database-backed product editing.

The Applicants sidebar badge and dashboard's Pending applicants card show the live count of records whose status is `for_review`, so accepting or rejecting an application removes it from the pending count. Admin and staff portal date headings use the current date in the `Asia/Manila` timezone.

## Staff attendance, daily pay, and salary advances

- Migration `2026-12-06-000016_AddAttendanceTotals.php` adds `hours_worked` and `daily_earnings` to `attendance_records`. Database triggers calculate and save those totals whenever a present record is inserted or updated, using that employee's hourly rate. Existing open shifts from earlier dates are closed at 7:00 PM Manila time and their totals are backfilled. Apply it with `php spark migrate`.
- `AttendanceService` owns attendance-hour calculations and closes any open shifts from completed workdays the next time an attendance, salary, or dashboard page is requested. Open shifts from today show a live estimate; when the shift is closed, the database totals are persisted for staff history and salary calculations.
- Admin > Attendance has a month calendar. Each past date shows the names of employees marked present or absent; select a date for the full attendance list and search by name, position, or status. It reads the same `attendance_records` rows used by Staff > Attendance, so time in, time out, hours, and computed pay come from saved staff punches. A missing record for an active employee hired by that date is counted as absent after that workday; on the current date, employees without a time-in remain `No record` until 7:00 PM Manila time. Future dates are marked `Upcoming`.
- Apply the latest database changes with `php spark migrate`. Migration `2026-12-03-000006_AddHourlyRateAndAdvanceRepayment.php` adds the employee hourly rate (default PHP 60/hour) and repaid amount for advances. Attendance time-in/time-out is stored in `attendance_records` with the employee and Manila attendance date.
- In Admin > Employees, Time in is enabled between 7:00 AM and 7:00 PM Manila time. Time out becomes enabled at 7:00 PM. The backend checks the same schedule and prevents duplicate punches, time out without a time in, and punches outside the allowed window. Button availability refreshes while the page is open. The recorded times are saved in the database; pay is calculated as actual elapsed hours multiplied by the employee hourly rate.
- Staff > Attendance shows all saved attendance dates, time in/out, hours worked, and computed daily pay. Staff > Salary shows today's estimate, current-month total, and a per-day pay breakdown. An open shift uses the current Manila time for a live estimate; its final hours and pay are saved when the shift is closed.
- Staff can submit an advance request only if the request keeps the combined pending and approved unpaid balance at or below PHP 8,000. The amount still owed subtracts `repaid_amount`; if the limit is reached, the form is replaced by a clear limit message. Advance requests are saved in `salary_advance_requests`.
- Migration `2026-12-03-000010_AddSalaryPayoutRequests.php` adds a request type and salary period to that table. It has been applied to the configured database. Staff advance requests are enabled after 5 present days in the current month and positive computed attendance pay; the backend enforces the same rule. Staff can also request the unrequested part of computed monthly pay, confirm the request, and follow its status. Admin > Salary shows each request as an advance or computed salary payout and supports approving or rejecting pending requests.
- Login checks the `users` table and stores the user role and linked employee ID in the server session. The current page and admin/staff section are kept in the URL fragment (for example, `#admin/applicants`), and refresh restores that route after checking the session. Admin and staff view endpoints require the matching role. Seeded sample employees do not get login accounts automatically; hired applicants receive staff accounts through the acceptance flow.

### Salary advance repayments and receipts

- Admin > Salary uses an in-app Yes/No confirmation before approving or rejecting a pending salary request. Approved advances can be repaid in installments from the employee's computed monthly pay. The administrator enters the installment amount and confirms it before saving.
- Repayment amounts cannot exceed either the remaining approved advance balance or the employee's available computed pay for the current month. Available pay is reduced by pending/approved salary payout requests and previous advance repayments, so it cannot be deducted or claimed twice.
- Migration `2026-12-04-000014_CreateSalaryAdvanceRepayments.php` creates `salary_advance_repayments`. Each saved deduction updates `salary_advance_requests.repaid_amount` and stores the employee, salary period, amount, before/after balance, admin, receipt-email timestamp, and creation time.
- After saving a deduction, Admin can choose Yes or No to email the generated receipt to the employee. Sending uses the SMTP configuration in `.env`. The staff member can view the same receipt in Staff > Transactions even when the email is skipped. The receipt contains a unique reference, deduction, salary period, date, and advance balances before and after payment.
- Staff salary and dashboard views show monthly gross computed pay, advance repayments deducted, and net pay. Admin > Employees shows today's and monthly hours/pay plus the approved advance balance. Net computed pay is gross attendance pay less repayment installments.
- Staff > Dashboard places the employee's attendance chart beside one salary chart with Daily and Monthly ranges. Interpretations use that employee's attendance, hourly rate, and recorded advance repayments; no other employee's payroll or attendance is included.
- Apply the new schema change with `php spark migrate` before recording repayments. It creates the repayment and receipt history table; existing advance balances remain in `salary_advance_requests`.

## Homepage team profiles

- `app/Config/Team.php` contains the team member names, roles, email addresses, Information Technology major, university, hometown, and short bios.
- `app/Controllers/Home.php` passes that data to the homepage. `app/Views/partials/team.php` renders the team cards at the bottom of the homepage, and `public/css/styles.css` plus `public/js/appController.js` style and reveal them as the visitor scrolls down.
- Put the three supplied profile photos in `public/images/team/` using the filenames listed in `public/images/team/README.md`. Until those files are added, the cards show each member's initials.

## Homepage live store facts

- The homepage shows the establishment year (2026), count of active non-archived staff, and count of non-archived rice products above Our Products.
- Staff and product counts come from the database through `GET /api/public/home-stats` and update automatically every 10 seconds while the homepage is open. The stat cards reveal and count up when scrolled into view.
