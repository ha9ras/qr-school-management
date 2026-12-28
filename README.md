# QR School Management System

A full-stack QR-based school management and attendance system combining a normalized **MySQL** database (views, stored procedures, and triggers), a **PHP/JavaScript** web portal with live webcam QR scanning, a **Python** QR code generator, and **Arduino** LED/buzzer hardware feedback.

![PHP](https://img.shields.io/badge/Backend-PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1?logo=mysql&logoColor=white)
![Python](https://img.shields.io/badge/Scripts-Python-3776AB?logo=python&logoColor=white)
![Arduino](https://img.shields.io/badge/Hardware-Arduino-00979D?logo=arduino&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-blue)

---

## Screenshots

<p align="center">
  <img src="docs-assets/screenshot-login.png" alt="QR & Manual Login Screen" width="62%" />
</p>

| Student Dashboard | Teacher Dashboard |
| :---: | :---: |
| ![Student Dashboard](docs-assets/screenshot-student-dashboard.png) | ![Teacher Dashboard](docs-assets/screenshot-teacher-dashboard.png) |

---

## Demo Walkthrough

1. **Select Classroom & Scan QR (`index.php`):** Choose a class (e.g., `Mathematics (CLS01)`) and scan a sample QR code from `qr_codes/` (e.g., `STU001_QR`) or use **Manual Login**.
2. **Automatic Attendance & Hardware Feedback (`login.php`):** Valid student logins verify enrollment, insert a timestamped `Present` record in MySQL, and send serial signal `'1'` to the Arduino (Green LED + short beep); invalid logins send `'0'` (Red LED + long beep).
3. **Student Dashboard (`student_dashboard.php`):** View enrolled classes, overall grade average, exam scores, and attendance rate/history.
4. **Teacher Dashboard (`teacher_dashboard.php`):** Log in as `TCH001` (`John Doe`) to add grades via `sp_EnterGrade` (firing `trg_CalcFinalGrade`), edit/delete existing grades inline, and monitor live attendance.

---

## Entity Relationship Diagram

![Entity Relationship Diagram](erd.jpeg)

---

## Features

### Relational Database (`schema.sql`, `procedures.sql`)
- **8 Normalized Tables:** `Subjects`, `Teachers`, `Students`, `Classes`, `Enrollments`, `Exams`, `Attendance`, and `Grades`.
- **3 Analytical Views:** `vw_StudentPerformance` (per-subject grade averages), `vw_AttendanceAlert` (students exceeding 3 absences), and `vw_TeacherDashboard`.
- **Stored Procedures & Trigger:**
  - `sp_ProcessScan` — Identifies teacher/student QR codes and automatically logs student attendance.
  - `sp_EnterGrade` — Inserts new exam scores cleanly from the teacher portal.
  - `trg_CalcFinalGrade` — Automatically recalculates `Students.final_grade` whenever a grade is inserted.

### Web Application (`webapp/`)
- **QR & Manual Login (`index.php`, `login.php`):** Live webcam QR scanning powered by `html5-qrcode` with manual ID login fallback, classroom selection, and enrollment validation.
- **Automatic Attendance Tracking:** Valid student logins automatically record `Present` attendance with timestamp for the selected class.
- **Student Dashboard (`student_dashboard.php`):** Displays enrolled classes, overall grade average, exam scores, and attendance rate/history.
- **Teacher Dashboard (`teacher_dashboard.php`, `enter_grade.php`, `edit_grade.php`):** Displays class/student rosters, recent attendance, and supports adding, editing, and deleting grades with automatic final-grade recalculation.

### Arduino Hardware Feedback (`scanner_feedback/scanner_feedback.ino`, `webapp/send_signal.py`, `webapp/arduino_bridge.py`)
- Sends serial signals at `9600` baud on authentication events:
  - `'1'` — Login success (Green LED + short beep)
  - `'0'` — Login failure (Red LED + long beep, then returns to Yellow)
  - `'2'` — Logout / idle (Yellow LED)

### QR Code Generator (`generate_qrs.py`, `qr_codes/`)
- Generates printable high-error-correction QR code PNGs for teachers and students.

---

## Arduino Hardware Wiring

| Component | Arduino Pin | Behavior |
| :--- | :---: | :--- |
| Yellow LED | `5` | ON in idle / after logout (`'2'`) |
| Green LED | `9` | ON after successful login (`'1'`) |
| Red LED | `11` | ON briefly on failed login (`'0'`) |
| Buzzer | `13` | Short beep on success, long beep on failure |

---

## Sample Demo Accounts

Pre-seeded in `schema.sql` with matching PNGs inside `qr_codes/`:

| Role | ID | Name | QR Code | Enrolled / Teaching Classes |
| :--- | :--- | :--- | :--- | :--- |
| Teacher | `TCH001` | John Doe | `TCH001_QR` | `CLS01` (Mathematics), `CLS03` (History) |
| Teacher | `TCH002` | Jane Smith | `TCH002_QR` | `CLS02` (Science) |
| Student | `STU001` | Alice Johnson | `STU001_QR` | `CLS01`, `CLS02` |
| Student | `STU002` | Bob Williams | `STU002_QR` | `CLS01`, `CLS03` |
| Student | `STU003` | Charlie Brown | `STU003_QR` | `CLS02`, `CLS03` |
| Student | `STU004` | David Davis | `STU004_QR` | `CLS01`, `CLS02` |
| Student | `STU005` | Eve Miller | `STU005_QR` | `CLS01`, `CLS03` |

---

## Project Structure

```text
qr-school-management/
├── erd.jpeg                     # Entity Relationship Diagram
├── schema.sql                   # Tables, seed data, and views
├── procedures.sql               # Stored procedures and trigger
├── generate_qrs.py              # QR code PNG generator
├── requirements.txt             # Python dependencies (qrcode, Pillow, pyserial)
├── qr_codes/                    # Generated teacher & student QR PNGs
├── scanner_feedback/
│   └── scanner_feedback.ino     # Arduino sketch for LED & buzzer feedback
└── webapp/
    ├── config.php               # MySQL connection & PHP session config
    ├── index.php                # Login UI + webcam QR scanner
    ├── login.php                # Authentication & attendance API
    ├── logout.php               # Session cleanup & Arduino reset
    ├── student_dashboard.php    # Student grades, classes & attendance view
    ├── teacher_dashboard.php    # Teacher grade management & attendance view
    ├── enter_grade.php          # Grade creation API (calls sp_EnterGrade)
    ├── edit_grade.php           # Grade edit/delete API + average recalculation
    ├── send_signal.py           # One-shot serial signal helper
    ├── arduino_bridge.py        # Persistent serial bridge listener
    └── style.css                # Dashboard & login UI styles
```

---

## Getting Started

1. **Set up the MySQL Database:**
   - Start **Apache** and **MySQL** (e.g., via XAMPP).
   - Create a database named `school_management`.
   - Import `schema.sql` followed by `procedures.sql` (via phpMyAdmin or the `mysql` CLI).
2. **Configure Database Connection:**
   - Review `webapp/config.php` (defaults to `127.0.0.1`, port `3307`, user `root`, empty password, database `school_management`) and update it to match your local MySQL settings.
3. **Run the Web App:**
   - Place `webapp/` in your web server root (e.g., `htdocs/school/`) and open `http://localhost/school/index.php` in a browser.
   - *(Optional)* Install Python dependencies if generating QR codes or using Arduino feedback:
     ```bash
     pip install -r requirements.txt
     python generate_qrs.py
     ```
   - *(Optional)* Flash `scanner_feedback/scanner_feedback.ino` to your Arduino and update `COM3` in `webapp/send_signal.py` / `webapp/arduino_bridge.py` if needed.

---

## License

This project is licensed under the [MIT License](LICENSE).
