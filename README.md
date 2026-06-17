# Student Management System — Core PHP
## Setup Steps (XAMPP)

### 1. Copy project to XAMPP
```
Copy the `student_portal` folder to:
C:\xampp\htdocs\student_portal\   (Windows)
/opt/lampp/htdocs/student_portal/  (Linux)
```

### 2. Import the database
1. Start **Apache** and **MySQL** in XAMPP Control Panel
2. Open browser → `http://localhost/phpmyadmin`
3. Click **New** → create database named `student_portal`
4. Select `student_portal` → click **Import** tab
5. Choose `student_portal.sql` → click **Go**

### 3. Configure database credentials
Open `includes/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (blank by default in XAMPP)
define('DB_NAME', 'student_portal');
```

### 4. Set base URL
Open `includes/config.php`:
```php
define('BASE_URL', '/student_portal'); // change if folder name is different
```

### 5. New in this version — configure before use
Open `includes/config.php` and review:
```php
// Only these email domains can register as a student
define('ALLOWED_EMAIL_DOMAINS', ['gmail.com', 'rayblaze.com']);

// OTP settings for forgot password
define('OTP_LENGTH', 6);
define('OTP_EXPIRY_MINUTES', 10);

// MAIL_DEBUG_MODE = true shows the OTP on screen instead of emailing it
// (use this for local XAMPP testing). Set to false + fill SMTP settings
// to send real emails (requires PHPMailer via Composer).
define('MAIL_DEBUG_MODE', true);
```

### 6. Run the project
Open browser → `http://localhost/student_portal/`

---

## Default Credentials

### Admin Login
- **URL:** `http://localhost/student_portal/login.php?role=admin`
- **Username:** `admin`
- **Password:** `Admin@123`

### Student Login
- Students are added by the admin.
- Go to Admin → Add Student to create one.

---

## Folder Structure

```
student_portal/
├── index.php                  → Redirects to login
├── login.php                  → Login page (admin + student)
├── logout.php                 → Destroys session, redirects to login
├── student_portal.sql         → Database SQL file
│
├── includes/
│   ├── config.php             → Constants: BASE_URL, UPLOAD_DIR, etc.
│   ├── db.php                 → MySQLi database connection
│   ├── auth_check.php         → Session check functions
│   ├── header.php             → HTML head + Bootstrap CSS
│   ├── footer.php             → Bootstrap JS scripts
│   └── admin_sidebar.php      → Admin sidebar navigation
│
├── admin/
│   ├── dashboard.php          → Admin dashboard with stats
│   ├── students.php           → All students table + AJAX search
│   ├── add_student.php        → Add new student form
│   ├── edit_student.php       → Edit existing student
│   └── delete_student.php     → Delete student + image
│
├── student/
│   ├── dashboard.php          → Student dashboard (welcome + profile summary)
│   └── profile.php            → Student can edit phone, address, photo
│
├── assets/
│   ├── css/style.css          → Custom styling
│   └── js/script.js           → Delete confirm, AJAX search, image preview
│
└── uploads/                   → Uploaded student profile images
```

---

## Key Features Explained

| Feature | Implementation |
|---|---|
| Password hashing | `password_hash()` + `password_verify()` |
| SQL injection prevention | Prepared statements (`$conn->prepare()`) |
| Session handling | `session_start()`, `$_SESSION` variables |
| Role-based access | `requireAdmin()` and `requireStudent()` in auth_check.php |
| File upload | `move_uploaded_file()`, renamed as `student_timestamp.ext` |
| AJAX search | Fetch API calls `students.php?search=...&ajax=1` |
| Image preview | FileReader API before upload |
