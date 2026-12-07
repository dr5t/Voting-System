
<div align="center">
  <img src="public/images/campusvote-logo.webp" alt="CampusVote ballot-box mascot and wordmark" width="520">
  <p><strong>College Election &amp; Voting System</strong></p>
  <p>A focused Laravel application for creating campus elections, managing voter eligibility, and recording one vote per eligible voter.</p>
  <p>
    <img src="docs/assets/icons/voting.svg" width="42" alt="Ballot icon">
    <img src="docs/assets/icons/security.svg" width="42" alt="Security icon">
    <img src="docs/assets/icons/admin.svg" width="42" alt="Administration icon">
    <img src="docs/assets/icons/results.svg" width="42" alt="Results icon">
    <img src="docs/assets/icons/privacy.svg" width="42" alt="Ballot privacy icon">
    <img src="docs/assets/icons/interface.svg" width="42" alt="Interface icon">
  </p>
  <p><strong>Laravel 13 · PHP 8.3+ · MySQL · Blade</strong></p>
</div>

---

## Project overview

CampusVote is a college-project voting demo with separate admin and voter journeys. Admins manage elections, candidates, voter approval, eligibility, and result release. Eligible voters can review candidates, confirm one selection, and see a neutral participation receipt.

> **Scope:** CampusVote is a demonstration project. It is not certified, tamper-proof, or suitable for official public elections. Its database design avoids a direct voter-to-choice link, but does not provide cryptographic anonymity.

## Features

<table>
  <tr>
    <td width="64"><img src="docs/assets/icons/voting.svg" alt="Voting" width="48"></td>
    <td><strong>Election and ballot flow</strong><br>Draft, schedule, open, and close elections; manage candidates; assign eligible voters; confirm a single selection before submission.</td>
  </tr>
  <tr>
    <td><img src="docs/assets/icons/security.svg" alt="Security" width="48"></td>
    <td><strong>Authentication and access control</strong><br>Admin and voter roles, pending voter approval, server-side authorization, CSRF protection, password hashing, and login throttling.</td>
  </tr>
  <tr>
    <td><img src="docs/assets/icons/admin.svg" alt="Admin tools" width="48"></td>
    <td><strong>Admin workspace</strong><br>Manage elections, rules, and candidates; approve or revoke voters; verify CampusVote Voter IDs; publish in-app announcements; review election health, audit logs, and aggregate turnout; export CSVs; and release results after closing.</td>
  </tr>
  <tr>
    <td><img src="docs/assets/icons/results.svg" alt="Results" width="48"></td>
    <td><strong>Results and participation</strong><br>Results are calculated from ballot records and remain hidden until release. Voters can see that they participated without seeing their candidate choice in their history.</td>
  </tr>
  <tr>
    <td><img src="docs/assets/icons/privacy.svg" alt="Ballot privacy" width="48"></td>
    <td><strong>Separated participation and ballot data</strong><br>Eligibility records track whether a voter has voted; ballot rows store the election and candidate without a voter ID.</td>
  </tr>
  <tr>
    <td><img src="docs/assets/icons/interface.svg" alt="Interface" width="48"></td>
    <td><strong>Accessible tactile interface</strong><br>Responsive Neo-Brutalist styling, physical press-down buttons, live Asia/Kolkata (IST) header clock, keyboard focus states, reduced-motion support, and an optional muted-by-default tactile click sound.</td>
  </tr>
</table>

## How it works

### Voter journey

1. A student registers, if registration is enabled.
2. An administrator reviews and approves the account, issuing a unique CampusVote Voter ID.
3. The approved voter can view or print/save their CampusVote Voter ID as PDF from the voter dashboard.
4. The administrator assigns the voter to an election.
5. During the election window, the voter reviews candidates and confirms one choice.
6. CampusVote records participation separately from the ballot and shows a neutral confirmation.

### Admin journey

1. Create an election with its title, description, and start/end time.
2. Add or update candidates before voting begins.
3. Approve voters and assign election eligibility.
4. Open the election, monitor aggregate turnout, and close it when voting ends.
5. Release results after closing.

### Application and data flow

```mermaid
flowchart LR
    Voter["Voter browser"] --> App["Laravel application"]
    Admin["Admin browser"] --> App
    App --> DB[("MySQL")]
    DB --> Participation["Election participation"]
    DB --> Ballots["Ballot records"]
```

The participation and ballot tables serve different purposes. The application checks eligibility and duplicate-vote status through participation records; result totals come from ballots.

## Technology

| Area | Implementation |
|---|---|
| Application | Laravel 13 |
| Runtime | PHP 8.3 or newer |
| Database | MySQL 8+ or MariaDB 10.6+ |
| Views | Blade |
| Frontend | Responsive CSS and lightweight JavaScript in <code>public/css</code> and <code>public/js</code> |
| Local time display | Asia/Kolkata (IST) |
| Hosting guide | Railway with Laravel and MySQL |

## Requirements

- PHP 8.3 or newer
- Composer
- MySQL 8.0+ or MariaDB 10.6+
- PHP extensions: <code>pdo_mysql</code>, <code>mbstring</code>, <code>openssl</code>, <code>tokenizer</code>, <code>xml</code>, <code>ctype</code>, and <code>json</code>

## Run locally

### 1. Install dependencies

~~~bash
composer install
~~~

### 2. Create your environment file and application key

~~~bash
cp .env.example .env
php artisan key:generate
~~~

### 3. Create a MySQL database

Create a database such as <code>campusvote</code>, then set the connection values in <code>.env</code>:

~~~env
APP_NAME=CampusVote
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
~~~

Keep real credentials in your local environment only. Never commit <code>.env</code>.

### 4. Run migrations

~~~bash
php artisan migrate
~~~

### 5. Create the first administrator

~~~bash
php artisan campusvote:create-admin
~~~

The command is a one-time bootstrap step that prompts for the initial administrator's name, institutional email, and password (6–10 characters). If an administrator already exists, it exits cleanly without creating another account.

### 6. Start the local server

~~~bash
php artisan serve
~~~

Open <http://127.0.0.1:8000> and sign in with the administrator account you created to add elections, candidates, and voters.

## Roles and permissions

| Role | Main capabilities |
|---|---|
| Public visitor | View published elections and sign in or register when registration is enabled |
| Pending voter | Registered account awaiting administrator approval; cannot sign in, view a Voter ID, or vote until approved |
| Approved voter | View assigned elections and announcements, view or print their CampusVote Voter ID, cast one vote in an open election, and view participation history |
| Administrator | Create and manage elections, candidates, voter approval, eligibility, turnout, and result release |

Registration can be toggled with <code>ALLOW_VOTER_REGISTRATION</code>. Approval and eligibility are checked on the server for protected actions.

## Ballot privacy and integrity

CampusVote uses separate records for voter participation and ballot choice:

- <code>election_voters</code> stores election eligibility and participation, with one participation row per voter per election.
- <code>ballots</code> stores the election and selected candidate, without a voter ID or individual ballot timestamp.
- Vote submission runs within a database transaction and locks the participation row before accepting a ballot.
- Receipts, voter history, validation messages, and audit logs do not expose a selected candidate.
- Results are computed from stored ballots, not from client-provided totals.

This reduces direct linkage between voter accounts and ballot choices in the application schema. It does **not** guarantee cryptographic anonymity: database administrators, timing correlation, or access to the running server may still reveal information. Do not use this project for official public elections.

## Security practices

- Server-side validation and authorization for protected actions
- Laravel CSRF protection and password hashing
- Login throttling, session regeneration on login, and session revocation on approval removal
- Parameterized queries through Laravel's database layer
- Database uniqueness and transaction safeguards for one-vote enforcement
- Verified raster image uploads stored privately and served only to authorized users
- CSV formula-injection sanitization on admin exports
- Security headers (`Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`)
- Environment variables for secrets and deployment configuration
- Audit records for administrative actions without candidate selections
- Production error handling with `APP_DEBUG=false`

<h2><img src="docs/assets/icons/testing.svg" alt="Testing" width="32" align="absmiddle"> Tests</h2>

Run the automated suite with:

~~~bash
php artisan test
~~~

Keep tests pointed at an isolated test database. Do not run destructive commands such as <code>php artisan migrate:fresh</code> against a database containing real election data.

<h2><img src="docs/assets/icons/deployment.svg" alt="Deployment" width="32" align="absmiddle"> Deploy to Railway</h2>

The repository includes <code>railway.json</code>. It runs migrations before deployment, prepares Laravel caches at startup, serves the app on Railway's assigned port, and uses Laravel's <code>/up</code> health endpoint.

1. Push the project to a GitHub repository and create a Railway project from that repository.
2. Add a MySQL service to the Railway project.
3. Set the Laravel service variables:

~~~env
APP_NAME=CampusVote
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generate with php artisan key:generate --show>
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
~~~

If the Railway MySQL service has a different name, update the variable reference. You can also set the database connection fields individually using Railway's MySQL variables.

4. Deploy. The configured pre-deploy command applies migrations.
5. Create the production administrator through Railway CLI:

~~~bash
railway run php artisan campusvote:create-admin
~~~

Do not seed demo data or use real voter/election records for a public demonstration. Set spending limits and review Railway's current plan before hosting.

## Project structure

| Path | Purpose |
|---|---|
| <code>app/Http/Controllers/Admin</code> | Election, candidate, voter, announcement, audit log, CSV export, and dashboard actions |
| <code>app/Http/Controllers/Voter</code> | Voter dashboard, digital Voter ID card, ballot submission, and participation history |
| <code>app/Models</code> | Users, elections, candidates, announcements, ballots, participation, and audit records |
| <code>app/Console/Commands</code> | One-time first-administrator bootstrap command |
| <code>database/migrations</code> | MySQL schema and constraints |
| <code>database/seeders</code> | Empty default seeder (no demo or credential records) |
| <code>resources/views</code> | Blade pages for public, admin, and voter flows |
| <code>public/css/campusvote.css</code> | Responsive Neo-Brutalist styles, print rules, and interaction states |
| <code>public/js/campusvote.js</code> | Live IST clock, sound toggle, physical pressed state, navigation, and dialogs |
| <code>public/images</code> | CampusVote WebP logo and favicon mascot |
| <code>railway.json</code> | Railway build, start, migration, and health-check configuration |
| <code>docs/assets/icons</code> | Custom SVG icon set used in this README |

## Troubleshooting

| Symptom | Check |
|---|---|
| Database connection error | Confirm MySQL is running and <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_DATABASE</code>, username, and password match the database |
| Application key missing | Run <code>php artisan key:generate</code> locally, or configure <code>APP_KEY</code> in Railway |
| No elections appear publicly | Create an election and publish/open it through the admin dashboard |
| Voter cannot cast a ballot | Confirm the account is approved, assigned to that election, and the election is open |
| Results are not visible | Close the election and release results from the admin workflow |
| Old styles still appear | Clear the browser cache or hard refresh; static CSS is served from <code>public/css/campusvote.css</code> |
| Routes or views appear stale after deployment | Review the Railway deploy logs and clear/rebuild Laravel caches if needed |
| Optional sounds do not play | Enable the on-page sound toggle; browsers require a user interaction before audio can play |

## Custom SVG icon set

The README uses locally stored, custom SVG illustrations in <code>docs/assets/icons</code>. They follow the CampusVote cream, ink, lime, and yellow palette and avoid external icon services or emoji glyphs.

---

<div align="center">
  <strong>CampusVote</strong><br>
  College Election &amp; Voting System · Asia/Kolkata (IST)
</div>
