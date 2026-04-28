# ExamPro — Online Exam System
## PHP + MySQL | Multi-Role | Full Featured

---

## Features

### 👨‍💼 Admin
- Manage all users (add/delete/activate students, teachers, admins)
- Manage subjects
- View all exams across all teachers
- Grade essay answers
- Reports dashboard with Chart.js (monthly attempts, grade distribution)
- Full leaderboard

### 👩‍🏫 Teacher
- Create exams with MCQ, True/False, Essay questions
- Set timer, marks, pass mark, attempts allowed, shuffle
- Enroll students into exams
- Publish / close exams
- View per-exam results and individual attempt details
- Grade essay answers with manual marks input

### 👨‍🎓 Student
- Browse enrolled exams
- Take exams with live countdown timer + auto-submit
- Answer MCQ, True/False, write essay answers
- View results immediately after submission
- Answer review (correct/wrong highlighted)
- Certificate issued automatically on passing
- Leaderboard view

### Security
- bcrypt cost-12 password hashing
- CSRF token on every form
- PDO prepared statements (zero raw SQL)
- Rate limiting (5 attempts / 15 min lockout)
- Session fixation prevention
- HttpOnly + SameSite=Strict cookies
- Role-based access on every page
- XSS prevention (htmlspecialchars everywhere)

---

## Project Structure

```
exam-system/
├── index.php               ← Sign In
├── register.php            ← Student Registration
├── forgot_password.php     ← Forgot Password
├── reset_password.php      ← Reset Password
├── logout.php              ← Logout
├── dashboard.php           ← Role-based Dashboard
├── profile.php             ← Profile + Password Change
│
├── admin/
│   ├── exams.php           ← All Exams Management
│   ├── users.php           ← User Management
│   ├── subjects.php        ← Subject Management
│   ├── reports.php         ← Analytics & Charts
│   └── grade_essays.php    ← Grade Pending Essays
│
├── teacher/
│   ├── create_exam.php     ← Exam + Question Builder
│   ├── exams.php           ← My Exams
│   ├── view_results.php    ← Per-exam Results
│   ├── attempt_detail.php  ← Individual Attempt View
│   ├── results.php         ← All Results Overview
│   └── grade_essays.php    ← Grade Essays
│
├── student/
│   ├── exams.php           ← My Available Exams
│   ├── take_exam.php       ← Exam Taking (Timer)
│   ├── result.php          ← Result + Certificate
│   ├── results.php         ← All My Results
│   ├── certificates.php    ← My Certificates
│   └── leaderboard.php     ← Leaderboard
│
├── config/
│   ├── config.php          ← App Constants
│   └── db.php              ← PDO Connection
│
├── includes/
│   ├── auth.php            ← Login/Register/CSRF/Rate Limit
│   ├── functions.php       ← All Helper Functions
│   ├── layout.php          ← Sidebar + Header
│   └── layout_end.php      ← Footer JS
│
├── assets/
│   └── css/style.css       ← Full Dark Theme CSS
│
└── sql/
    └── schema.sql          ← Database + Seed Data
```

---

## Quick Setup (XAMPP)

### 1. Copy files
```
C:\xampp\htdocs\exam-system\
```

### 2. Import database
- Open `http://localhost/phpmyadmin`
- Create database: `exam_db`
- Click Import → select `sql/schema.sql` → Go

### 3. Configure
Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'exam_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Edit `config/config.php`:
```php
define('APP_URL', 'http://localhost/exam-system');
```

### 4. Open browser
```
http://localhost/exam-system/
```

---

## Default Credentials

| Role    | Email               | Password    |
|---------|---------------------|-------------|
| Admin   | admin@exam.com      | Admin@1234  |
| Teacher | teacher@exam.com    | Admin@1234  |
| Student | student@exam.com    | Admin@1234  |

**Change passwords after first login!**

---

## Quick Demo Flow

1. **Login as Teacher** → Create Exam → Add MCQ + T/F + Essay questions → Publish → Enroll student
2. **Login as Student** → Start Exam → Answer questions → Submit → View Result + Certificate
3. **Login as Teacher** → Grade Essays → Student result updates automatically
4. **Login as Admin** → Reports → see grade distribution and monthly stats

---

Built with PHP 8 + MySQL · ExamPro v1.0
