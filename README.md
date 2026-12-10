# 🎓 Learning Curve LMS — Learn Without Limits (v6)

**India's most complete LMS platform** — student learning, campus exams, institutional management, finance control, technical team panel and AI-powered support. Built at LJ University.

🌐 **Live:** [https://learning-curve-lj.onrender.com](https://learning-curve-lj.onrender.com)
📄 **Full Documentation:** [`PROJECT_FEATURES_SUMMARY.txt`](PROJECT_FEATURES_SUMMARY.txt)

---

## Portals (7)

| Portal | URL | Highlights |
|--------|-----|------------|
| 🎓 Student | `/login` | Courses, tasks, certificates, AI chat, progress |
| 🏫 Campus Student | `/campus/login` | Exams, ID card, progress, college-specific features |
| 🏛️ College Admin | `/college/login` | Exam engine, student management, departments |
| 👑 Main Admin | `/admin/login` | Full system control — all 5 department panels |
| 👥 Staff | `/staff/login` | Work logs, attendance, team chat, game zone |
| 💰 Finance | `/finance/login` | Payroll, transactions, scheduled payments |
| 🛠️ Technical | via Admin/Staff | Bug reports, live code explorer, tech dashboard |

---

## Default Login

| Role | Email | Password |
|------|-------|----------|
| Main Admin | `admin@gmail.com` | `admin` |
| Main Admin (alt) | `admin@learningcurve.com` | `admin123` |
| Others | Created by admin | Set by admin |

---

## Panel Select (5 cards after admin login)

1. 👑 **Main Admin Panel** — full system
2. 👥 **Staff Department** — attendance, chat, salary
3. 💰 **Finance Department** — payroll, accounts
4. 🛠️ **Technical Team** — bug reports, live code
5. 🏛️ **College/Campus** — institute & student management

---

## Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 12, PHP 8.2+ |
| Database | PostgreSQL (Render) / MySQL (local) |
| Frontend | Blade + Tailwind CSS + Vanilla JS |
| PDF | barryvdh/laravel-dompdf |
| Mail | SMTP Gmail + Brevo API |
| AI | Built-in AI Chat Assistant |
| Deployment | Docker on Render.com |
| Google Sync | Apps Script Web App (35 sheets) |

---

## Quick Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

**Or on Render** — visit these one-time setup routes:
- `/run-campus-setup` → creates all tables + fixes admin@gmail.com
- `/run-exam-setup` → exam system tables
- `/sys-status` → live DB debugger

---

## Latest Features (December 2026)

- ✅ 5-panel admin portal select
- ✅ Login from `/login` → admin auto-redirect to panel-select
- ✅ Live Code Explorer with syntax highlighting (300+ files)
- ✅ Campus Exam engine with auto-submit + result publish flow
- ✅ Google Sheets sync (35 sheets, blank-cell fixed, v6)
- ✅ College departments, ID cards, result inquiries
- ✅ 30-day account soft-delete with restore
- ✅ Staff Game Zone with real-time multiplayer
- ✅ Technical Team dashboard + bug report system
- ✅ Finance scheduled payments auto-engine

---

## Database (58 Tables)

`users` · `courses` · `course_user` · `tasks` · `task_submissions` · `campus_students` · `campus_enrollments` · `college_admins` · `college_departments` · `college_exams` · `college_exam_questions` · `college_exam_attempts` · `college_exam_answers` · `exam_result_inquiries` · `finance_accounts` · `finance_transactions` · `scheduled_payments` · `salary_payments` · `staff_work_logs` · `staff_games` · `staff_chat_messages` · `technical_reports` · `technical_report_updates` · `activity_logs` · `mail_logs` · `user_notifications` · `announcements` · `ads` · `support_tickets` · `ticket_replies` · `chat_messages` · `team_collaborations` · `site_settings` · `data_exports` · `notes` · `bookmarks` · `course_feedbacks` · `student_feedbacks` · and more...

---

**Team:** Pratik Savaliya · Hani Boghara · Arpit Kalathiya  
**University:** LJ University · 5th Semester · December 2026
