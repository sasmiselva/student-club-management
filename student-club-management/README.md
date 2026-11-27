# Student Club Management System

A full-stack, responsive, and secure web application for college student club and event management built with **HTML5, CSS3, JavaScript, PHP (PDO), and MySQL**.

---

## 1. Project Overview

The **Student Club Management System** enables college students to discover student societies, join campus clubs, view upcoming events, and register for workshops, hackathons, and tournaments. Administrators can manage clubs, schedule events, review student rosters, and monitor registrations through an administrative dashboard.

### Core Technologies
- **Frontend**: HTML5 Semantic Elements, CSS3 (Flexbox & Grid, CSS Variables, College Navy Theme), Vanilla JavaScript (Form Validation, Real-Time Filtering, Confirmation Dialogs, Password Toggles).
- **Backend**: Native PHP 8+ with Object-Oriented PDO, Prepared Statements, Session Authentication, Role-Based Access Control, CSRF Protection, and XSS Sanitization.
- **Database**: MySQL with relational integrity (InnoDB, Foreign Keys with Cascade, Unique Constraints, Timestamps).
- **Environment**: XAMPP / WAMP / Apache & MySQL.

---

## 2. Default Login Credentials

### Administrator Account
- **Portal URL**: `http://localhost/student-club-management/admin/login.php`
- **Email**: `admin@college.edu`
- **Password**: `Admin@123`

### Sample Student Accounts
- **Portal URL**: `http://localhost/student-club-management/login.php`
- **Password for all sample students**: `Student@123`
  1. `alex@college.edu` (Alex Johnson, CS2024001, CSE, 3rd Year)
  2. `priya@college.edu` (Priya Sharma, IT2024045, IT, 2nd Year)
  3. `michael@college.edu` (Michael Brown, ME2023012, Mech Eng, 4th Year)
  4. `sophia@college.edu` (Sophia Martinez, EC2024088, ECE, 2nd Year)
  5. `daniel@college.edu` (Daniel Lee, CS2025019, CSE, 1st Year)

---

## 3. Installation & Setup Guide (XAMPP)

### Step 1: Copy Project to XAMPP `htdocs`
Copy the entire `student-club-management` folder into your XAMPP web root directory:
```text
C:\xampp\htdocs\student-club-management\
```

### Step 2: Start Apache and MySQL
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

### Step 3: Import the Database via phpMyAdmin
1. Open your browser and go to: [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/)
2. Click the **Import** tab in the top navigation bar.
3. Click **Choose File** and select:
   ```text
   C:\xampp\htdocs\student-club-management\database\student_club_management.sql
   ```
4. Click **Go** (or **Import**) at the bottom.
5. The database `student_club_management` will be created with all 6 tables and populated with sample clubs, events, students, and admin records.

### Step 4: Open the Website
Open your browser and navigate to:
- **Student & Public Portal**: [http://localhost/student-club-management/](http://localhost/student-club-management/)
- **Admin Portal**: [http://localhost/student-club-management/admin/login.php](http://localhost/student-club-management/admin/login.php)

---

## 4. Project Folder Structure

```text
student-club-management/
├── index.php                 # Public Homepage with Hero, Stats, Featured Clubs & Events
├── register.php              # Student Account Registration Form
├── login.php                 # Student Portal Sign In
├── logout.php                # Student Logout & Session Termination
├── clubs.php                 # Club Directory with Search & Category Filters
├── club-details.php          # Detailed Club Information, Join & Leave Club Actions
├── events.php                # Upcoming Events Calendar & Search
├── event-register.php        # Event Registration & Cancellation Logic
├── student-dashboard.php     # Personalized Student Dashboard (Memberships & Passes)
├── profile.php               # Student Academic Profile & Password Management
├── README.md                 # Complete Installation & Documentation Guide
│
├── config/
│   └── db.php                # PDO Connection, BASE_URL Auto-Detection & Sanitizers
│
├── includes/
│   ├── header.php            # HTML5 <head>, Meta Tags, CSS Stylesheet Include
│   ├── footer.php            # College Footer, Contact Details & JS Scripts
│   ├── navbar.php            # Responsive Navbar with Role-Aware Authentication Links
│   ├── auth.php              # Role Checks, Session Guard, Flash Messages, CSRF Tokens
│   └── admin-nav.php         # Administrator Sub-navigation Toolbar
│
├── admin/
│   ├── login.php             # Dedicated Administrator Login
│   ├── logout.php            # Admin Logout
│   ├── dashboard.php         # Admin Statistics Dashboard & Recent Registrations
│   ├── manage-students.php   # Directory of All Enrolled Students & Search
│   ├── manage-clubs.php      # Table of All Clubs with Edit/Delete Actions
│   ├── add-club.php          # Form to Create Club with Logo Upload
│   ├── edit-club.php         # Form to Update Club & Replace Logo
│   ├── manage-events.php     # Table of All Scheduled Events with Edit/Delete
│   ├── add-event.php         # Form to Schedule Event with Banner Upload
│   ├── edit-event.php        # Form to Update Event & Replace Banner
│   ├── manage-memberships.php # Student Society Memberships Roster Management
│   └── manage-registrations.php # Event Registrations Management & Status Updates
│
├── assets/
│   ├── css/
│   │   └── style.css         # Responsive Stylesheet (College Navy & Light Blue Theme)
│   ├── js/
│   │   └── script.js         # Real-Time Filters, Validations, Modals & Mobile Toggle
│   └── images/
│       ├── logo.svg          # Campus Clubs SVG Vector Logo
│       ├── default-club.svg  # Fallback Club Vector Graphic
│       └── default-event.svg # Fallback Event Vector Graphic
│
├── uploads/
│   ├── clubs/                # Club Logos & Banners (Pre-seeded with 5 Sample SVGs)
│   └── events/               # Event Posters & Banners (Pre-seeded with 5 Sample SVGs)
│
└── database/
    └── student_club_management.sql # Complete Database Creation & Seed Data Script
```

---

## 5. Security Measures Implemented

1. **Password Hashing**: Passwords stored using native PHP `password_hash($password, PASSWORD_BCRYPT)` with `password_verify()`. No plaintext passwords stored.
2. **Prepared Statements**: All database operations use PDO prepared statements with bound parameters (`?` or named parameters) to prevent SQL injection.
3. **Cross-Site Scripting (XSS) Prevention**: User outputs escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
4. **Role-Based Access Control**: Pages protected via `requireStudentLogin()` and `requireAdminLogin()`. Direct URL navigation without appropriate session redirects with flash alerts.
5. **CSRF Tokens**: Form submissions utilize hidden CSRF tokens validated on POST requests.
6. **File Upload Restrictions**: Image uploads strictly validate file extension (`jpg`, `jpeg`, `png`, `webp`, `svg`), enforce a 2MB maximum file size, and assign randomized server-side filenames.
7. **Session Hijacking Safeguards**: `session_regenerate_id(true)` executed upon successful authentication.

---

## 6. Verification & Testing Steps

### A. Testing Student Workflow
1. Navigate to `http://localhost/student-club-management/register.php`.
2. Fill out the registration form. Client-side and server-side validation will ensure all inputs are valid.
3. Upon registration, log in using your newly created credentials.
4. Go to **Clubs** (`clubs.php`) and click **Join Club** on any club. You will be enrolled and duplicate membership will be prevented.
5. Go to **Events** (`events.php`) and click **Register Now** on any event before its deadline.
6. Open **My Dashboard** (`student-dashboard.php`) to view your active memberships and event passes.
7. Open **Profile** (`profile.php`) to update your phone number or change password.
8. Click **Log Out** to securely terminate your session.

### B. Testing Administrator Workflow
1. Navigate to `http://localhost/student-club-management/admin/login.php`.
2. Log in with `admin@college.edu` and `Admin@123`.
3. View the metric cards on the **Admin Dashboard** (Total Students, Active Clubs, Total Events, Total Registrations).
4. Navigate to **Manage Clubs** (`admin/manage-clubs.php`). Click **+ Add New Club** to create a new club.
5. Navigate to **Manage Events** (`admin/manage-events.php`). Schedule a new event for any club.
6. Navigate to **Manage Registrations** (`admin/manage-registrations.php`). Change a student's status between `Registered`, `Confirmed`, and `Attended`.
7. Navigate to **Manage Students** (`admin/manage-students.php`) to search and inspect student records.
