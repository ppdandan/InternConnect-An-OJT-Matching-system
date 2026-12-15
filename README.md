![InternConnect • Internship matching and training journals](docs/banner.svg)

# InternConnect

**[Try the interactive demo ↗](https://ppdandan.github.io/InternConnect-An-OJT-Matching-system/)**

Browse openings, apply as Mia, then switch to Coordinator to review the application and verify journal hours. Changes stay in your browser. Use **Reset demo** to start over. GitHub Pages publishes only the `demo/` directory. The PHP and MySQL app runs separately.

[![PHP, MySQL and Chrome tests](https://github.com/ppdandan/InternConnect-An-OJT-Matching-system/actions/workflows/check.yml/badge.svg)](https://github.com/ppdandan/InternConnect-An-OJT-Matching-system/actions/workflows/check.yml)

InternConnect helps ICSLIS students find an on-the-job training (OJT) placement and document their work. Coordinators can follow each student's progress from application to journal review.

[Local setup](#local-setup) · [Database schema](InternConnect%20System/internconnect_db.sql) · [Homepage source](InternConnect%20System/public/homepage.php)

| Stage | Students | Coordinators |
| --- | --- | --- |
| Explore | Browse companies and bookmark opportunities | Maintain company listings and post announcements |
| Apply | Submit documents and check application status | Review student applications |
| Train | Record hours and activities in a journal | Monitor progress and review reports |

## Local setup

Use PHP 8 with PDO MySQL, a MySQL or MariaDB server, and Git. The homepage uses plain HTML and CSS. No frontend build is needed.

1. Clone the project and enter the application directory.

   ```sh
   git clone https://github.com/ppdandan/InternConnect-An-OJT-Matching-system.git internconnect
   cd "internconnect/InternConnect System"
   ```

2. Create a fresh local database and import the schema. Substitute your local database administrator if needed.

   ```sh
   mysql -u root -p -e "CREATE DATABASE internconnect_db CHARACTER SET utf8mb4"
   mysql -u root -p internconnect_db < internconnect_db.sql
   ```

   Already have a database? Follow [Upgrading](#upgrading) instead of importing the fresh schema.

3. Use the `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` environment variables to override the defaults in `config/config.php`. Keep credentials out of commits. Start the development server from the application directory.

   ```sh
   php -S 127.0.0.1:8000 -t public
   ```

4. Open [InternConnect](http://127.0.0.1:8000/). Choose **Create account**, register a fictional student, then sign in. The verification screen displays the demo code. A fresh database has no company listings.

## Try a placement

1. In a separate browser profile, register a fictional **Coordinator**. Add an active company with at least one slot. A listing automatically gets an internship position based on its industry.
2. As a **Student**, complete the profile, bookmark the company and apply with a sample PDF. Files in the Documents tab are separate from application attachments.
3. As the coordinator, open Applications, accept the application and enter both placement dates. Acceptance reserves a slot. Deactivate listings you want to hide while preserving their application history.
4. Submit a journal entry with hours. Check the student dashboard and coordinator progress page. Draft entries stay private and do not count toward hours.

## Upgrading

Back up your database and uploads first. The following scripts are one-time changes for the original seven-table database. Run only the missing steps in order from `InternConnect System/`. The fresh schema already includes all three.

| Existing database | Next script |
| --- | --- |
| No program or OTP columns in users | `migrations/001_user_fields.sql` |
| Login fields exist, but no positions or journal_entries tables | `migrations/002_workflows.sql` |
| journal_entries exists without hours | `migrations/003_hours.sql` |

For example, run `mysql -u root -p internconnect_db < migrations/002_workflows.sql` and then apply 003 in the same way. Compare custom schemas manually before migrating. Existing journals start with zero hours because the old records did not store duration.

## Automated checks

GitHub Actions checks PHP syntax, imports a fresh MySQL database, rehearses an upgrade with fictional records and runs HTTP and Chrome tests. See [the workflow](.github/workflows/check.yml). Run these checks only against a disposable database. The tests create accounts and assume an empty installation.

## Development status

This is a local academic prototype. The demo displays verification codes and allows coordinator registration. Use fictional data only. Before hosting, restrict coordinator enrollment, implement private verification delivery, and move uploaded files outside the public web directory. Review the original archive and upload folders for personal data before sharing copies.

## Code map

All paths below start inside `InternConnect System/`.

| Path | Purpose |
| --- | --- |
| `public/homepage.php` and `public/assets/home.css` | Landing page and responsive styles |
| `public/login.php` and `public/verify-otp.php` | Registration, sign-in and verification |
| `public/std_dashboard.php` | Student dashboard |
| `public/coordinator-*.php` | Coordinator dashboard and management pages |
| `includes/functions.php` | Shared PHP helpers |
| `config/config.php` | Database connection and sessions |
