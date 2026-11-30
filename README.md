# CodeShala

A coding school online. Students learn Python, Java, DBMS, Machine Learning and AI from openly licensed university lectures, practise, earn XP and badges, and pass a final exam for a QR-verifiable certificate.

**Stack:** plain PHP 8.0+ (PDO), MySQL/MariaDB, Bootstrap 5, vanilla JS. It runs on stock XAMPP and needs no Composer.

## Requirements

- XAMPP (Apache + PHP 8.0 or newer + MySQL/MariaDB)
- A modern web browser

## Installation

1. Clone this repository into the XAMPP `htdocs` folder so it sits at `C:\xampp\htdocs\lms`:
   ```
   git clone https://github.com/gurpreetkaur1906/codeshala-lms.git C:\xampp\htdocs\lms
   ```
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Import the database. Either:
   - open http://localhost/phpmyadmin, go to **Import**, choose `database/learnsphere_lms.sql` and click **Go**, or
   - run:
     ```
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\lms\database\learnsphere_lms.sql
     ```
   This creates the `learnsphere_lms` database with all tables, the 5 courses, lessons and the question bank.
4. If your MySQL user or password is not `root` with an empty password, edit `config.php`.
5. Open http://localhost/lms/

### Default login

| Role | Email | Password |
|---|---|---|
| Admin | `admin@admin.com` | `123456` |

Change the admin password after the first login. Students create their own accounts from the Register page.

### Other setup options

- **Fresh install without the SQL file** (drops and recreates every table):
  ```
  C:\xampp\php\php.exe C:\xampp\htdocs\lms\install.php
  ```
- **Upgrade an existing site** (keeps all student data, safe to run any number of times):
  ```
  C:\xampp\php\php.exe C:\xampp\htdocs\lms\migrate.php
  ```

## Project structure

```
lms/
├── admin/          Admin panel: courses, course builder, questions, students, analytics, certificates, settings
├── student/        Student area: dashboard, lessons, practice, exams, results, certificates, discussions
├── inc/            Shared code: bootstrap (DB + auth), layout, gamification, certificate rendering, services
├── assets/         CSS and JavaScript (video player tracking, lesson notes, exam timer)
├── database/       Full MySQL dump (learnsphere_lms.sql)
├── docs/           Project report, synopsis and presentation
├── storage/        Uploaded videos and resources (protected)
├── uploads/        Course thumbnails
├── config.php      Database and app settings
├── install.php     Fresh installer
├── migrate.php     Safe upgrade script
├── schema.sql      Base schema
└── schema_v2.sql   Schema additions
```

## Database

The database `learnsphere_lms` has 27 tables:

- **Users and auth:** `users`, `login_attempts`, `login_days`, `activity_days`
- **Courses:** `categories`, `courses`, `modules`, `lessons`, `enrollments`, `course_reviews`
- **Video tracking:** `watch_sessions`, `watch_coverage_ranges`, `lesson_progress`, `lesson_notes`
- **Exams:** `exams`, `questions`, `question_options`, `exam_attempts`, `attempt_questions`, `attempt_answers`
- **Certificates:** `certificates`, `audit_logs`
- **Engagement:** `xp_events`, `notifications`, `announcements`, `discussions`
- **Config:** `settings`

## Courses and video sources

All videos are streamed directly from the Internet Archive; nothing is downloaded or re-hosted.

| Course | Source | License |
|---|---|---|
| Python Programming for Beginners | MIT OpenCourseWare 6.0001 | CC BY-NC-SA 3.0 |
| Java Programming: From Basics to OOP | Chris Thiel, AP Computer Science | CC BY 3.0 |
| DBMS: SQL Essentials | Prof. Parteek Bhatia | CC BY 3.0 |
| Machine Learning Fundamentals | MIT 6.0002 | CC BY-NC-SA 3.0 |
| Artificial Intelligence | MIT 6.034 | CC BY-NC-SA 3.0 |

## Features

**Students**
- **Video lessons:** anti-skip watch tracking, resume, and timestamped notes that jump to the moment in the video.
- **Doubts:** lesson Q&A where the instructor can reply.
- **Practice quizzes:** untimed, unlimited tries, with explanations. Practice questions come from a separate pool, so their answers never leak final-exam questions.
- **Final exam:** single-correct, multiple-correct and True/False questions. Each attempt gets a random paper with shuffled options, a server-side timer and autosave.
- **Results:** a topic-wise score chart and an answer review with explanations. The review unlocks only after a pass or when no attempts are left.
- **Gamification:** XP, levels, daily streaks with a weekly calendar, 14 badges and a weekly or all-time leaderboard.
- **Dashboard:** sidebar layout with a welcome card, class cards and a lessons table. The right side has the profile, a login calendar (days the student logged in are highlighted) and reminders.
- **Certificates:** a grade (Distinction ≥85%, First Class ≥70%, Pass), a QR verification code, Add to LinkedIn, WhatsApp share and a PDF via print.
- **Public profile:** shows badges and certificates. Students can make it private.
- **Other:** in-app notifications, course reviews and ratings, a course-finder quiz, and dark/light mode.

**Admin**
- **Course tools:** course builder, question bank with explanations, an exam/practice pool flag, and CSV bulk upload (a template is provided).
- **Analytics:** daily enrollments and active learners, a course funnel, video engagement per lesson, and the hardest questions.
- **Communication:** announcements (all students or one course, with notifications) and a doubts inbox.
- **Certificates:** three templates (Heritage, Modern, Minimal). Set a default and a different template per course if needed. Certificates can be revoked or reissued with an audit log.

## Security

- Passwords hashed with `password_hash` (bcrypt)
- PDO prepared statements everywhere
- CSRF tokens on forms, login rate limiting
- `inc/`, `storage/` and `docs/` blocked from direct web access via `.htaccess`

## Not included

- **AI doubt assistant:** needs a paid AI API key and server setup.
- **Email notifications:** XAMPP has no mail server, so in-app notifications are used instead.
- **Hindi/English language toggle:** needs translating every page.

## Author

Gurpreet Kaur
