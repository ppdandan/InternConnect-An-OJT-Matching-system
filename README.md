![InternConnect • Internship matching and training journals](docs/banner.svg)

# InternConnect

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

   **Existing installation** · If you imported the original schema without program or OTP fields, back up the database and run `mysql -u root -p internconnect_db < migrations/001_user_fields.sql` once. Fresh imports already include these columns.

3. Match the database settings in `config/config.php` to your local database. Keep credentials out of commits. Start the development server from the application directory.

   ```sh
   php -S 127.0.0.1:8000 -t public
   ```

4. Open [InternConnect](http://127.0.0.1:8000/). Choose **Create account**, register a fictional student, then sign in. The verification screen displays the demo code. A fresh database has no company listings.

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
