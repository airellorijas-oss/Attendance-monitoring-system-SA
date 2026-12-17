# Web-Based Attendance Monitoring System with Automated DTR Generation for Student Assistants
**Computer Laboratory — Camiguin Polytechnic State College (CPSC)**

A modernized, secure, and intuitive Attendance Monitoring and Daily Time Record (CSC Form No. 48) system designed for Student Assistants assigned to the CPSC Computer Laboratories.

---

## 🌟 Key Features

### 1. 🖥️ Computer Lab Attendance Kiosk (`kiosk.php`)
- **Real-Time Live Clock**: Accurate Philippine Standard Time (PST GMT+8) display with seconds and date.
- **Auto Session Detection**: Automatically determines AM Session (08:00 AM – 12:00 PM) vs. PM Session (01:00 PM – 05:00 PM).
- **Barcode / QR / ID Number / Username Support**: Students can simply scan their ID barcode or type their username.
- **Intelligent Clock-In / Clock-Out**: Auto-detects whether the student assistant is arriving (Clock In) or departing (Clock Out).
- **Web Audio Chimes**: Synthesized audio chimes for successful clock-in, clock-out, and alert buzzer for unauthorized attempts (no external sound files required).
- **Live Attendance Ticker**: Real-time table of today's attendance logs in the computer laboratory.

### 2. ⏳ Pending Approvals Queue (`admin/pending.php`)
- Student Assistants register online via `auth/register.php` and are queued in **Pending** status.
- 1-Click **Approve** or **Reject** with instant feedback and audit logging.
- Bulk "Approve All" option for start-of-semester batch processing.

### 3. 👥 Student Assistant Management (`admin/manage_sa.php`)
- Complete directory of student assistants.
- Search by Student ID, Full Name, Username, or Email.
- Filter by status: Approved, Pending, Terminated.
- Edit SA details (Student ID, Name, Email, Course/Year, Assigned Lab).
- Secure password reset with optional one-click random password generation.
- Terminate or Reactivate student assistants with automatic access revocation.

### 4. 🛡️ Administrator Account Management (`admin/manage_admins.php`)
- Manage lab administrator credentials and access.
- Self-termination safeguard prevents admins from locking themselves out.
- Add new administrators with pre-hashed secure credentials.

### 5. 📊 Master Attendance Records (`admin/attendance.php`)
- Comprehensive date-range filter (From Date → To Date).
- Filter by Student Assistant, Session (AM/PM), or Status (Present, Late, Absent).
- **Edit Record Modal**: Correct clock-in and clock-out times with mandatory admin audit notes.
- **Manual Attendance Entry**: Add duty logs for student assistants who were on off-site lab errands.
- **Export to CSV**: Instant one-click download for Excel, LibreOffice, or Google Sheets.
- Visual audit badges for records that were auto-closed or edited by an administrator.

### 6. 📋 Automated DTR Generation & Official CSC Form 48 (`admin/dtr.php` & `dtr_print.php`)
- Select any Student Assistant, Month, and Year to compute the monthly ledger.
- Automated daily calculation (Days 1 to 31):
  - AM Arrival & Departure
  - PM Arrival & Departure
  - Daily Rendered Hours
  - Total Monthly Hours Rendered
  - Quota completion percentage against the 100-hour monthly requirement.
- **Printable CSC Form No. 48**: High-fidelity, official Civil Service Commission Daily Time Record format:
  - College & Lab header
  - Student Assistant signature line with honor certification clause
  - Laboratory Supervisor verification and signature block
  - Clean `@media print` layout fitting standard 8.5x11" or A4 paper.

### 7. 👤 Student Assistant Self-Service Portal (`sa/`)
- Student assistants can log in from their own phones or computers.
- Check their rendered hours and remaining quota balance.
- Preview and print their certified monthly DTR for submission.

### 8. 💻 Refactored & Modernized VB.NET Codebase (`vbnet_improved/`)
- Includes `AdminDashboardForm.vb` and `DbHelper.vb`.
- Centralized MySQL connection pooling (eliminates connection leaks).
- Fully parameterized SQL queries throughout (eliminates SQL injection).
- Upgraded password hashing from raw MD5 to secure SHA-256.
- Enhanced DPI and window resizing management.

---

## 🚀 Quick Setup Guide

### Option A: Running via XAMPP (Recommended)
1. Start **Apache** and **MySQL** in your **XAMPP Control Panel**.
2. Open PowerShell or Command Prompt as Administrator and run the following command to link this project to XAMPP `htdocs`:
   ```powershell
   cmd /c mklink /J "C:\xampp\htdocs\sa_attendance" "C:\Users\User\OneDrive\Documents\JESRIELFILE\Web-Based Attendance Monitoring System with Automated DTR Generation for Student Assistants (Computer Lab, CPSC)"
   ```
3. Open your browser and navigate to:
   ```
   http://localhost/sa_attendance/config/setup_db.php
   ```
4. Click **Initialize Database**. All tables, settings, default administrator, and sample student assistants will be created automatically!
5. Access the system at:
   - **Kiosk Terminal**: `http://localhost/sa_attendance/kiosk.php`
   - **Kiosk (opens first)**: `http://localhost/sa_attendance/index.php` → `kiosk.php`
   - **Portal Selection Page**: `http://localhost/sa_attendance/portal.php`
   - **Admin Login**: `http://localhost/sa_attendance/auth/login.php?portal=admin`
   - **SA Login**: `http://localhost/sa_attendance/auth/login.php?portal=sa`

### Option B: Running via PHP Built-in Server
1. Ensure MySQL is running on port 3306 (via XAMPP or MySQL80).
2. In PowerShell, navigate to this project folder and run:
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8000
   ```
3. Open your browser and go to:
   ```
   http://localhost:8000/config/setup_db.php
   ```

### Option C: Publishing on GitHub and Railway
1. Push this whole folder to a GitHub repository.
   - `index.php` is at the root. It opens `kiosk.php`.
   - `railway.json` and `composer.json` tell Railway how to start the PHP site.
   - `.gitignore` keeps local chat files out of the repository.
2. In Railway, choose **New Project → Deploy from GitHub repo** and select your repository.
3. In the same Railway project, choose **New → Database → Add MySQL**.
4. Railway adds database variables (`MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQL_URL`) to the web service. The system reads them automatically.
   - If the variables are not shared, open the web service → **Variables** → **Add Reference** and pick the MySQL variables.
5. Open your Railway URL + `/config/setup_db.php` once to create the tables and default accounts.
6. Open your Railway URL to start at the kiosk page.

---

## 🔑 Default Accounts

| Role | Username | Student ID | Password | Status |
|---|---|---|---|---|
| **Administrator** | `admin` | `ADMIN-001` | `admin123` | Approved |
| **Student Assistant** | `sa_jesriel` | `2023-CPSC-1001` | `pass123` | Approved |
| **Student Assistant** | `sa_maria` | `2023-CPSC-1002` | `pass123` | Approved |
| **Student Assistant** | `sa_mark` | `2024-CPSC-1044` | `pass123` | Pending (for approval testing) |

---

## 📁 Project Structure

```
├── config/
│   ├── database.php          # Centralized PDO database connection
│   ├── helpers.php           # Time, session, formatting, and audit functions
│   └── setup_db.php          # 1-Click database installation & seeder
├── database/
│   └── schema.sql            # Standalone SQL schema for phpMyAdmin import
├── auth/
│   ├── login.php             # Unified login (Admin & SA)
│   ├── register.php          # Student Assistant registration
│   └── logout.php            # Secure session termination
├── admin/
│   ├── dashboard.php         # Admin dashboard with live stats & active SAs
│   ├── pending.php           # Pending registrations approval manager
│   ├── manage_sa.php         # Student Assistant directory & credentials
│   ├── manage_admins.php     # Administrator accounts management
│   ├── attendance.php        # Master attendance records & audit editor
│   └── dtr.php               # Automated DTR generation & ledger preview
├── sa/
│   ├── dashboard.php         # Student Assistant personal dashboard
│   └── dtr.php               # Student Assistant DTR view & print
├── kiosk.php                 # Live Computer Lab entrance terminal
├── dtr_print.php             # Official CSC Form 48 printable template
├── index.php                 # Entry page, opens the kiosk
├── portal.php                # Portal selection page (Kiosk / SA / Admin)
├── vbnet_improved/
│   ├── AdminDashboardForm.vb # Refactored VB.NET dashboard form
│   └── DbHelper.vb           # VB.NET centralized database manager
└── README.md                 # System documentation
```
