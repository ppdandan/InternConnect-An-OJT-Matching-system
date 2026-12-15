#!/usr/bin/env bash
# Run from the application directory on a disposable CI server only.
set -euo pipefail
mysql -uroot -e 'CREATE DATABASE internconnect_upgrade_test'
db() { mysql -uroot -N internconnect_upgrade_test "$@"; }
# Reconstruct the seven original tables without the three login fields.
sed '/^-- Apply once after 001/,$d; /^  `program`/d; /^  `otp_code`/d; /^  `otp_expiration`/d' internconnect_db.sql | db
db <<'SQL'
INSERT INTO users(name,email,role) VALUES ('Test Student','old@example.invalid','student');
INSERT INTO companies(name,industry,slots_available) VALUES ('Test Company','Design',1);
INSERT INTO applications(student_id,company_id,status,date_applied) VALUES(1,1,'approved','2025-01-02');
INSERT INTO journals(student_id,entry_date,content) VALUES(1,'2025-01-03','Legacy journal');
INSERT INTO announcements(title,message) VALUES('Legacy','Old notice');
SQL
for migration in migrations/*.sql; do db < "$migration"; done
test "$(db -e 'SELECT COUNT(*) FROM applications a JOIN positions p ON p.id=a.position_id WHERE a.status="Accepted" AND DATE(a.applied_date)="2025-01-02"')" = 1
test "$(db -e 'SELECT content FROM journal_entries WHERE user_id=1')" = "Legacy journal"
test "$(db -e 'SELECT content FROM announcements WHERE title="Legacy"')" = "Old notice"
