# What's New — Update Notes

This update adds 4 features on top of the base Student Management System.

---

## 1. Removed Security Question/Answer
The old security-question approach to password reset has been removed entirely.
`student/register_student.php` no longer asks for a security question.

## 2. OTP Email Verification for Forgot Password
New file: `student/forgot_password.php` — a 3-step flow:
1. Student enters their email
2. System generates a 6-digit OTP, stores it in the `password_otps` table, and "sends" it
3. Student enters the OTP → if correct, they can set a new password

**Local testing note:** Real email sending requires SMTP credentials (e.g. Gmail App
Password) and the PHPMailer library, which isn't bundled. While `MAIL_DEBUG_MODE` is
`true` in `includes/config.php`, the OTP is shown directly on the page instead of being
emailed — this lets you test the whole flow on XAMPP without setting up a mail server.

**To send real emails:**
1. `composer require phpmailer/phpmailer` inside the project root
2. Set `MAIL_DEBUG_MODE` to `false` in `includes/config.php`
3. Fill in `SMTP_USERNAME` / `SMTP_PASSWORD` (use a Gmail App Password, not your normal password)
4. Uncomment the PHPMailer block inside `includes/helpers.php` → `sendOtpEmail()`

## 3. Admin Password Change Notice
When an admin sets a new password for a student (in `admin/edit_student.php`), the
student's row is flagged (`password_changed_by_admin = 1`). The student then sees a
dismissible warning banner on their dashboard: *"Your password was changed by the
admin."* Dismissing it (via `student/clear_password_notice.php`) clears the flag.
It also re-appears if the admin changes the password again later.

## 4. Restricted Registration Domains
`student/register_student.php` now only accepts emails ending in **@gmail.com** or
**@rayblaze.com**. This list is configurable in `includes/config.php`:
```php
define('ALLOWED_EMAIL_DOMAINS', ['gmail.com', 'rayblaze.com']);
```
Add more domains to the array if needed.

## 5. Announcements (Public + Targeted)
New admin page: `admin/announcements.php` — admin can post:
- A **public announcement** visible to all students, or
- A **targeted announcement** visible to one specific student only

Students see relevant announcements at the top of their dashboard
(`student/dashboard.php`), newest first.

---

## How to Apply This Update to an Existing Install

If you already have the `student_portal` database set up, run the migration file
instead of re-importing everything:

1. Open phpMyAdmin → select `student_portal` database → **SQL** tab
2. Paste and run the contents of `migration_v2.sql`
3. Copy the new/changed files into your project folder (see list below)

### New Files
- `includes/helpers.php`
- `student/forgot_password.php`
- `student/clear_password_notice.php`
- `admin/announcements.php`
- `migration_v2.sql`

### Modified Files
- `includes/config.php` — added email domain whitelist + OTP/mailer settings
- `student/register_student.php` — removed security Q&A, added domain check
- `student/dashboard.php` — added password-change banner + announcements
- `admin/edit_student.php` — flags student when admin changes their password
- `admin/admin_sidebar.php` (`includes/admin_sidebar.php`) — added Announcements link
- `login.php` — added "Forgot password?" and "Create account" links
- `student_portal.sql` — updated for fresh installs to include all new tables/columns

### Fresh Install
If installing from scratch, just import `student_portal.sql` — it already includes
everything from this update. You do not need to run `migration_v2.sql` separately
in that case.
