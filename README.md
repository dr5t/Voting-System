# CampusVote — College Election & Voting System

CampusVote is a college election and mini voting web application built with **Laravel 13**, **MySQL**, **Blade**, and responsive Neo-Brutalist CSS.

> **Scope Notice:** CampusVote is a college-project demo. It does **not** provide cryptographic anonymity, is **not** certified or tamper-proof against compromised server or database administrators, and is **not** suitable for real public or governmental elections.

## Features

- **Public Landing Page:** Introduces CampusVote and lists published campus elections without exposing private voter or admin data.
- **Role-Based Authentication & Approval:** Session login/logout with bcrypt password hashing, login throttling, CSRF protection, and server-side `admin` / `voter` authorization. Self-registered voter accounts remain unapproved (`is_approved = false`) until approved by an administrator.
- **Voter Portal & My Votes:** Displays eligible elections (`Draft`, `Scheduled`, `Open`, `Closed`) in `Asia/Kolkata` (IST), two-step candidate selection and confirmation, a neutral participation receipt, and a **My Votes** participation history page that never reveals candidate choices.
- **Admin Dashboard:** Aggregate election and turnout cards, election lifecycle controls, candidate management before voting begins, voter approval/revocation, per-election eligibility management, configurable result release after closing, and an administrative audit log.
- **Tactile UI & Optional Sound:** Neo-Brutalist cream/black/lime/yellow interface with physical pill button press feedback, accessible confirmation dialogs, `prefers-reduced-motion` support, and a muted-by-default Web Audio click sound toggle persisted in `localStorage`.

## Prerequisites

- PHP 8.3+ (with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json` extensions)
- Composer
- MySQL 8.0+ or MariaDB 10.6+

## Local Setup Instructions

1. **Install PHP dependencies:**
   ```bash
   composer install
   ```

2. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Create a MySQL database** (for example `campusvote`) and update `.env`:
   ```env
   APP_ENV=local
   APP_DEBUG=false
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Kolkata
   ALLOW_VOTER_REGISTRATION=true

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=campusvote
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```

4. **Run database migrations:**
   ```bash
   php artisan migrate
   ```

5. **Create the first Administrator account:**
   ```bash
   php artisan campusvote:create-admin
   ```
   You will be prompted interactively for the admin's name, institutional email, and a strong password (minimum 10 characters with letters and numbers).

6. **Run the application locally:**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

7. **(Optional, Local Development Only) Load sample demo data:**
   After creating an admin account locally, you may explicitly seed sample elections and temporary voter accounts (never run in production):
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```

## Deploying to Railway (Laravel + MySQL)

This repository includes `railway.json` configured to run `php artisan migrate --force` before deploy, cache Laravel config/routes/views on startup, serve on `$PORT`, and expose `/up` for health checks.

1. **Create a Railway project** with this repository and add a **MySQL** service in the same project.
2. **Set environment variables** on the Laravel web service:
   ```env
   APP_NAME=CampusVote
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=<output of: php artisan key:generate --show>
   APP_URL=https://<your-service>.up.railway.app
   APP_TIMEZONE=Asia/Kolkata
   ALLOW_VOTER_REGISTRATION=true
   SESSION_DRIVER=database
   SESSION_HTTP_ONLY=true
   SESSION_SAME_SITE=lax
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database

   DB_CONNECTION=mysql
   DB_URL=${{MySQL.MYSQL_URL}}
   ```
   *(If referencing discrete variables instead of `DB_URL`, map `DB_HOST=${{MySQL.MYSQLHOST}}`, `DB_PORT=${{MySQL.MYSQLPORT}}`, `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`, `DB_USERNAME=${{MySQL.MYSQLUSER}}`, and `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`.)*
3. **Deploy** the service; `railway.json` runs `php artisan migrate --force` automatically before starting the app.
4. **Create the first production admin account** using Railway CLI:
   ```bash
   railway run php artisan campusvote:create-admin
   ```
   Do **not** run `DemoSeeder` in production.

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
