# CampusVote — College Election & Voting System

CampusVote is a college election and mini voting web application built with **Laravel 13**, **MySQL**, **Blade**, and responsive Neo-Brutalist CSS.

> **Scope Notice:** CampusVote is a college-project demo. It does **not** provide cryptographic anonymity, is **not** tamper-proof against compromised server or database administrators, and is **not** suitable for public or governmental elections.

## Features

- **Public Landing Page:** Introduces CampusVote and lists published campus polls without exposing private voter or admin data.
- **Role-Based Authentication & Approval:** Session login/logout with bcrypt password hashing, login throttling, CSRF protection, and server-side `admin` / `voter` authorization. Optional self-registered voter accounts remain unapproved (`is_approved = false`) until approved by an administrator.
- **Voter Portal & My Votes:** Displays eligible elections (`Draft`, `Scheduled`, `Open`, `Closed`) in `Asia/Kolkata` (IST), two-step candidate selection and confirmation, a neutral participation receipt, and a **My Votes** participation history page that never shows candidate selections.
- **Admin Dashboard:** Aggregate election and turnout cards, election lifecycle controls, candidate management before voting opens, voter account approval/revocation, per-election eligibility management, configurable result release after closing, and an audit log.
- **Tactile UI & Optional Sound:** Neo-Brutalist cream/black/lime/yellow interface with physical pill button press feedback, accessible confirmation dialogs, `prefers-reduced-motion` support, and a muted-by-default Web Audio click sound toggle saved in `localStorage`.

## Prerequisites

- PHP 8.3+ (with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json` extensions)
- Composer
- MySQL 8.0+ or MariaDB 10.6+

## Setup Instructions

1. **Install PHP dependencies:**
   ```bash
   composer install
   ```

2. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Create the MySQL database** (for example `campusvote`) and update `.env`:
   ```env
   APP_TIMEZONE=Asia/Kolkata
   ALLOW_VOTER_REGISTRATION=true

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=campusvote
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```
   When running behind HTTPS, enable secure session cookies in `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   SESSION_SECURE_COOKIE=true
   ```

4. **Run database migrations:**
   ```bash
   php artisan migrate
   ```

5. **Create the first Administrator account:**
   ```bash
   php artisan campusvote:create-admin
   ```
   You will be prompted interactively for the admin's full name, institutional email, and a strong password (minimum 10 characters with letters and numbers).

6. **(Optional, Local Development Only) Seed demo data:**
   After creating an admin account, load a small local demo dataset (2 sample elections and 3 approved sample voters with freshly generated one-time passwords printed to your terminal):
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```
   `DemoSeeder` refuses to run when `APP_ENV=production` and contains no hardcoded passwords.

## Running Locally

```bash
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser.

## Running Tests

```bash
php artisan test
```

## Ballot Privacy & Limitations

CampusVote separates **who voted** from **what was selected**:
- `election_voters` stores `(election_id, user_id, has_voted)` with a unique constraint on `(election_id, user_id)` and row locking during submission so simultaneous requests cannot cast duplicate votes.
- `ballots` stores only `(election_id, candidate_id)` with no `user_id` column and no ballot timestamps.
- Selected candidates are never written to receipts, **My Votes**, application logs, audit logs, or validation/error messages.

**Important Limitation:** This design avoids a direct voter-to-choice link in the application database, **but does not provide cryptographic anonymity or guarantee against database-level correlation** (such as correlating participation update timing or auto-incrementing ballot row order during low-traffic windows, or server/database query inspection).
