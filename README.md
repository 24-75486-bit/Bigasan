# Integrain

Integrain is a rice retailer management system UI for Jun & Bebot's Rice Retailer. It has a public homepage and an admin portal. The pages currently use sample data for display.

## What each screen is for

- **Homepage** (`app/Views/home.php`) – Introduces the store and products and includes the required job application form. Applicants submit their name, birthday, auto-calculated age, email, contact number, position, and a photo.
- **Staff portal** (`app/Views/staff/`) - Separate views for Dashboard (`overview.php`), Transactions, Attendance, and Salary & Requests.
- **Admin dashboard** (`app/Views/admin/dashboard.php`) – Quick view of employees, attendance, applicants, payroll, and recent transactions.
- **Employees** (`app/Views/admin/employees.php`) – Shows the employee list, roles, active status, and monthly salary.
- **Attendance** (`app/Views/admin/attendance.php`) – Shows who is present or absent and the team's attendance records.
- **Products** (`app/Views/admin/products.php`) - Admins can add and edit rice products with a name, price per kilo, and picture. New products require a confirmation before they are saved to MySQL. The price for a 25 kg sack is calculated automatically and shown on the admin page and homepage.
- **Applicants** (`app/Views/admin/applicants.php`) – Lists homepage applications, lets admins view applicant details and photo, and save an accepted or rejected decision.
- **Salary & Payroll** (`app/Views/admin/salary.php`) – Summarizes payroll and shows each employee's basic salary, allowance, and net pay.
- **Reports** (`app/Views/admin/reports.php`) – Gives short attendance, payroll, and applicant summaries by period.

## How the UI works

1. A visitor opens `/` and sees the homepage.
2. The visitor can browse products, open Login, or choose Apply to jump to the required application form at the bottom of the homepage. Submitting it saves the details and photo in `job_applicants` with status `for_review`.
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

After setup, the admin Products page saves edits to MySQL. Product pictures can be JPG, PNG, or WEBP files up to 2 MB and are stored in `public/uploads/products/`. The homepage reloads the saved values from the same table.

The database structure also includes:

- Required applicant addresses are stored in `job_applicants.address`. When an application is accepted, the address is copied to `employees.address` and shown in the admin applicant view and staff password confirmation.

- `users` for admin and staff accounts, including password hashes and account roles.
- `password_reset_tokens` for expiring, single-use password reset tokens. Store only a hash of each reset token.
- Forgot Password asks the user to confirm sending a six-digit code to their account email. The code expires after 10 minutes, allows up to five incorrect attempts, and only its SHA-256 hash is stored in `password_reset_tokens`. A valid code opens the new-password and confirmation step, then saves a fresh password hash in `users`. Apply pending schema changes with `php spark migrate`.
- `employees` and `job_applicants` for staff records and homepage applications. Applicant age can be calculated from `birthday` rather than stored separately.
- `attendance_records`, `payroll_records`, `employee_transactions`, and `salary_advance_requests` for the staff and admin screens.
- Reports can be calculated from attendance, payroll, and applicant records; they do not need a duplicate report table.

Homepage applications are saved in `job_applicants` with their birthday and `photo_path`. Age is calculated from the birthday and is not duplicated in the database. New applications start with `for_review`; admins can view the details and photo, then accept or reject. Accepting creates a linked `users` login in `must_change_password` state and a new `employees` record. The applicant's photo is copied by reference to the employee profile. A secure random 16-character temporary password is emailed; it is stored in the database only as a password hash. First login requires the employee to confirm their profile details and set a new password of at least 10 characters before staff pages are available. Application photos must be JPG, PNG, or WEBP and no larger than 2 MB. They are stored in `public/uploads/applicants/`.

Applications cannot reuse a name already present in the applicant or employee records. Names are compared case-insensitively with repeated spaces normalized; a duplicate is rejected with `This name already exists.` The `full_name_key` unique index also blocks simultaneous duplicate submissions at the database level.

To enable hiring email, copy the SMTP settings listed in `env` into `.env` and configure `email.fromEmail`, `email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPPort` (normally 587), and `email.SMTPCrypto` (normally `tls`). The accept action stays uncommitted if SMTP is missing or email delivery fails. Never commit `.env` or share the SMTP app password.

Schema changes are added as new migration files under `app/Database/Migrations/`. Update the versioned migration and matching model when the system's fields change; this keeps future database updates repeatable.

Product changes, applications, login, hiring, employee attendance, staff attendance/pay summaries, password resets, and salary requests are connected to MySQL. Payroll reports and some other admin/staff sections still contain sample UI data.

## Project locations

- `app/Views/home.php` – Homepage and portal shell
- `app/Views/admin/` – Admin section templates
- `app/Controllers/Applicants.php` and `app/Models/ApplicantModel.php` – Application submission, review status, and applicant records
- `app/Database/Migrations/` – Versioned database schema updates, including the applicant photo field
- `public/js/adminApplicants.js` – Applicant details and Accept/Reject actions
- `app/Controllers/Applicants.php` and `app/Models/ApplicantModel.php` – Application submission, review status, and applicant records
- `app/Database/Migrations/` – Versioned database schema updates, including the applicant photo field
- `public/js/adminApplicants.js` – Applicant details and Accept/Reject actions
- `app/Controllers/Home.php` and `app/Config/Routes.php` – Homepage and admin-view routes
- `public/css/styles.css` – Page styles
- `public/js/` – Browser interactions and admin section loading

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

- Apply the latest database changes with `php spark migrate`. Migration `2026-12-03-000006_AddHourlyRateAndAdvanceRepayment.php` adds the employee hourly rate (default PHP 60/hour) and repaid amount for advances. Attendance time-in/time-out is stored in `attendance_records` with the employee and Manila attendance date.
- In Admin > Employees, Time in is enabled between 7:00 AM and 7:00 PM Manila time. Time out becomes enabled at 7:00 PM. The backend checks the same schedule and prevents duplicate punches, time out without a time in, and punches outside the allowed window. Button availability refreshes while the page is open. The recorded times are saved in the database; pay is calculated as actual elapsed hours multiplied by the employee hourly rate.
- Staff > Attendance shows each saved attendance date, time in/out, hours worked, and computed daily pay. An open shift uses the current Manila time for a live estimate. Staff > Salary shows today's estimate and the current month's total based on attendance records.
- Staff can submit an advance request only if the request keeps the combined pending and approved unpaid balance at or below PHP 8,000. The amount still owed subtracts `repaid_amount`; if the limit is reached, the form is replaced by a clear limit message. Advance requests are saved in `salary_advance_requests`.
- Migration `2026-12-03-000010_AddSalaryPayoutRequests.php` adds a request type and salary period to that table. It has been applied to the configured database. Staff advance requests are enabled after 5 present days in the current month and positive computed attendance pay; the backend enforces the same rule. Staff can also request the unrequested part of computed monthly pay, confirm the request, and follow its status. Admin > Salary shows each request as an advance or computed salary payout and supports approving or rejecting pending requests.
- Login checks the `users` table and stores the user role and linked employee ID in the server session. The current page and admin/staff section are kept in the URL fragment (for example, `#admin/applicants`), and refresh restores that route after checking the session. Admin and staff view endpoints require the matching role. Seeded sample employees do not get login accounts automatically; hired applicants receive staff accounts through the acceptance flow.
