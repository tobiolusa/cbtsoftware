# CBT System: Online Computer Based Test

A web-based Computer Based Test (CBT) system for running multiple-choice examinations in a higher-education setting. It has three roles (Administrator, Examiner, Candidate), a question bank, randomised and timed exams, automatic grading and instant results.

Built with plain **PHP 8, MySQL 8, HTML, CSS and vanilla JavaScript**. It has no frameworks and no Composer/npm dependencies, and runs on a standard XAMPP install.

**Live demo:** https://cbtsoftware.up.railway.app

![Exam-taking interface](docs/screenshots/exam-take.png)

---

## 1. System requirements

- XAMPP 8.x (Apache + PHP 8.1 or newer + MySQL/MariaDB), or any Apache/PHP/MySQL stack
- PHP extensions: `pdo_mysql` (enabled by default in XAMPP)
- A modern browser (Chrome, Edge, Firefox, Safari)

## 2. Installation

1. **Copy the project** into your web root, e.g. `C:\xampp\htdocs\cbt-system` (Windows) or `/Applications/XAMPP/htdocs/cbt-system` (macOS).
2. **Start Apache and MySQL** from the XAMPP Control Panel.
3. **Create the database.** Open `http://localhost/phpmyadmin` and create a database named `cbt_system` (collation `utf8mb4_unicode_ci`).
4. **Import the schema.** Select `cbt_system` → *Import* → choose `sql/schema.sql` → *Go*.
   From a terminal you can instead run: `mysql -u root < sql/schema.sql`
5. **Check the credentials** in `config/database.php`. The XAMPP default (`root`, empty password) is already set:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'cbt_system');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
6. **Open** `http://localhost/cbt-system/`

> The seeded exam dates are set relative to the moment of import, so the demo always has two exams open and one finished exam. To reset the demo at any time, re-import `sql/schema.sql`.

To run without XAMPP, use PHP's built-in server: `php -S localhost:8000` from the project folder (MySQL must be running).

## 3. Default login credentials

| Role          | Username                  | Password     |
|---------------|---------------------------|--------------|
| Administrator | `admin`                   | `admin123`   |
| Examiner      | `examiner1`, `examiner2`  | `exam123`    |
| Candidate     | `student1` … `student5`   | `student123` |

The login page also has one-click demo credential buttons.

Seed data includes 4 subjects (CSC101–CSC401), 60 questions (15 per subject, mixed difficulty), 2 open exams (CSC201, CSC301) and 1 closed exam (CSC101) that all five students have already taken, with grades A to F.

## 4. Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/login.png) **Login** | ![Admin dashboard](docs/screenshots/admin-dash.png) **Admin dashboard** |
| ![Question bank](docs/screenshots/exr-questions.png) **Question bank** | ![Exam results](docs/screenshots/exr-results.png) **Exam results (examiner)** |
| ![Start exam](docs/screenshots/cand-avail.png) **Start-exam confirmation** | ![Review](docs/screenshots/exam-review.png) **Review before submit** |
| ![Result](docs/screenshots/cand-result.png) **Result with answer review** | ![Mobile](docs/screenshots/exam-mobile.png) **Exam on mobile** |

## 5. Features by role

**Administrator**: summary dashboard; create, edit, activate and deactivate users (cannot change own role); manage subjects (delete is blocked while questions or exams use one); system-wide reports with grade distribution and per-subject averages.

**Examiner**: question bank with subject, difficulty and author filters; add, edit and delete questions ("Save and add another"; delete is blocked while a question is in use); **bulk upload** of up to 500 questions from a CSV file or rows pasted from Excel/Google Sheets, with a preview that checks every row (bad rows and duplicates are skipped; nothing is saved until you confirm) and a downloadable template; create and edit exams (question count is checked against the bank live and on submit, and the end time must be after the start); results per exam with sorting and statistics (total, average, highest, lowest, pass rate at 50%).

**Candidate**: open exams with a start confirmation; the exam interface; instant result with grade, time taken and a score ring; full results history.

### The exam engine

- **Randomised once.** When an exam starts, `ORDER BY RAND() LIMIT n` picks the questions and the order is stored in `question_order`. Every reload reuses that order.
- **Server-side timer.** Time left is `started_at + duration − now`, calculated in PHP and passed to JavaScript, so changing the browser clock has no effect. The timer turns red and pulses under 5 minutes and gets a red background under 1 minute. At 0:00 it submits automatically.
- **Instant saving.** Every answer is POSTed to `api/save-answer.php` (an upsert) as soon as it is picked, with automatic retries if the connection drops. A "Saving… / All answers saved" indicator shows the state.
- **No page reloads.** All questions load once. Navigation, the colour-coded question grid (grey not visited, blue current, green answered, orange skipped) and the review screen all run client-side. Keyboard shortcuts: A–D to answer, ← → to move.
- **Resume.** If the candidate closes the tab or loses connection, coming back restores the questions, answers and remaining time. If time ran out meanwhile, the attempt is graded automatically.
- **Full-screen exams.** The exam opens behind a "Enter full screen and begin" screen (browsers only allow full screen after a click). If the candidate leaves full screen, the questions are hidden until they return. Browsers without full-screen support, such as iPhone Safari, skip this step.
- **Anti-cheat basics.** Right-click, copy/paste and text selection are disabled. Leaving the tab shows a warning and is logged. A database unique key allows only one attempt per candidate per exam.
- **Answer review.** Correct answers are shown on the result page only after the exam window closes, so they cannot leak to candidates who haven't sat the exam yet.

Grades: **A** ≥ 70%, **B** 60–69%, **C** 50–59%, **D** 40–49%, **F** < 40%.

## 6. Security

- Passwords hashed with `password_hash()` (bcrypt) and checked with `password_verify()`
- All SQL uses PDO prepared statements; sort columns are whitelisted
- Session authentication with HTTP-only, SameSite cookies; the session ID is regenerated on login
- Role guards on every protected page (`requireLogin()`, `requireRole()`); deactivated users are signed out on their next request
- CSRF token on every form, on the AJAX endpoint (`X-CSRF-Token` header) and on logout
- All output escaped with `htmlspecialchars()`; all input trimmed
- The answer endpoint checks that the attempt belongs to the user, is not submitted or expired, and that the question is part of that attempt

## 7. Project structure

```
cbt-system/
├── config/database.php      PDO connection (edit credentials here)
├── includes/                auth/CSRF helpers, exam engine, layout, shared forms, icons
├── assets/css/style.css     all styles (single file)
├── assets/js/app.js         timer, exam navigation, AJAX saving, modals
├── sql/schema.sql           schema + seed data
├── index.php                login
├── register.php             candidate self-registration
├── logout.php
├── dashboard/               admin.php, examiner.php, candidate.php
├── admin/                   users, create-user, edit-user, subjects, reports
├── examiner/                questions, add/edit/delete-question, import-questions (bulk CSV), exams, create/edit-exam, exam-results
├── candidate/               available-exams, take-exam, submit-exam, result, my-results
└── api/save-answer.php      AJAX answer saving
```

## 8. Deploy to Railway (public URL)

The repo includes a `Dockerfile`, so Railway builds and runs it with no extra setup. On the first start the app creates the tables and demo data automatically (`docker/init-db.php`). Later deploys never touch existing data.

1. In Railway: **New Project → Deploy from GitHub repo →** choose this repo.
2. In the same project: **+ Create → Database → MySQL**.
3. Open the app service → **Variables → New Variable**: name `MYSQL_URL`, value `${{MySQL.MYSQL_URL}}`. Railway fills in the database's connection string.
4. App service → **Settings → Networking → Generate Domain**. You get a public `https://….up.railway.app` URL.
5. Wait for the deploy to finish (Deployments tab), then open the URL and sign in with the demo accounts above.

To reset the demo data on Railway, add the variable `CBT_RESET_DB=1`, let it redeploy once, then remove the variable.

## 9. Troubleshooting

- **"Database connection failed"**: MySQL isn't running, or the credentials in `config/database.php` are wrong.
- **Timer looks off by hours**: the app uses the `Africa/Lagos` timezone (set in `includes/auth.php`). Change it to your local zone if needed.
- **Fonts look different offline**: Geist and Geist Mono load from Google Fonts. Without internet access the system font is used instead.
