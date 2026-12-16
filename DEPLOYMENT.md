# FSS Internal Server Deployment Runbook

This is the deployment procedure for the DA-PhilRice internal server. Do not deploy the local Mac .env, local database, storage contents, or XAMPP paths.

## 1. Target server requirements

- Linux server supported by DA-PhilRice ICT; supported Nginx or Apache with PHP-FPM.
- PHP 8.3+ (64-bit) with: bcmath, ctype, curl, dom, fileinfo, filter, gd, hash, mbstring, openssl, pdo_mysql, session, tokenizer, xml, and zip.
- Composer 2.x.
- MySQL 8.x or a DA-PhilRice-approved MariaDB version, using InnoDB and utf8mb4.
- Node.js 22+ and npm only on the build machine (not required at runtime).
- mysqldump and mysql client binaries for the application's full database backup/restore feature.
- HTTPS certificate issued/approved for the internal hostname; DNS and firewall rules managed by ICT.

Confirm exact PHP, MySQL/MariaDB, Linux, web-server and TLS versions with ICT before provisioning. Do not assume this Mac's versions match the server.

## 2. Prepare a release

1. Obtain an approved release copy of the source. This working folder currently has no Git repository; establish the official DA-PhilRice source-control/backup process before treating it as a release.
2. On a trusted build machine run:
   - composer install --no-dev --prefer-dist --optimize-autoloader
   - npm ci
   - npm run build
3. Include vendor/ and public/build/ in the release artifact if the server is not allowed to run Composer/npm. Do not include node_modules/.
4. Exclude .env, .env.*, database/*.sqlite, storage/logs/*, storage/framework/*, storage/app/*, local SQL dumps, .phpunit.result.cache, and tests. Preserve required empty storage directories.
5. Keep releases immutable and deploy to a new release directory; retain the previous release for rollback.

## 3. Provision server and database

1. Configure the web server document root to the release's public/ directory ONLY. Never expose the project root, .env, vendor/, storage/, database/, or backups over HTTP.
2. Create a dedicated database and least-privilege application DB user. Do not use MySQL root. Keep the database bound to localhost/private network; do not expose port 3306 to general users.
3. Give the PHP-FPM service account write access only to storage/ and bootstrap/cache/. Keep source files read-only to the web process.
4. Copy .env.production.example to .env on the server. Set APP_URL, DB host/name/user/password, and MYSQLDUMP_BINARY/MYSQL_BINARY to actual server values. Generate APP_KEY once with php artisan key:generate; protect it and keep it stable across releases.
5. Store .env outside web-accessible paths where operationally possible, or ensure strict filesystem permissions (owner/service group only, typically 640 or 600).

## 4. First deployment commands

Run from the release root as the deployment account (with required permissions):

- composer install --no-dev --prefer-dist --optimize-autoloader (only if vendor/ was not shipped)
- php artisan about
- composer check-platform-reqs --no-dev
- php artisan migrate:status
- php artisan migrate --force
- php artisan db:seed --force (only on an empty/new production database; review seeder effects first)
- php artisan storage:link (only if public uploads are intentionally used; private backups must remain on the local private disk)
- php artisan optimize
- php artisan route:list
- php artisan schedule:list

Never run migrate:fresh, migrate:refresh, db:wipe, or an unreviewed seeder against a production database. Back up the database before migrations.

## 5. Web server and scheduler

- Configure the web server to route requests to public/index.php and serve public/build/ assets.
- Enforce HTTPS and redirect HTTP to HTTPS. Set HSTS at the trusted TLS termination proxy after validation.
- For Apache, ensure the public/.htaccess rewrite rules are enabled (AllowOverride as required). For Nginx, use the standard Laravel front-controller try_files rule and deny access to dotfiles.
- Configure the system cron for the PHP/deploy service account to run every minute:
  * * * * * cd /path/to/current && php artisan schedule:run >> /dev/null 2>&1
- Confirm the PHP-FPM/cron account can execute the configured mysqldump and mysql binaries. The two scheduled FSS backups run at 01:00 and 01:30 Asia/Manila. Test both backup types and verify checksums from the admin UI before go-live.
- Queue connection is database-backed. No queue worker is currently required by the reviewed scheduled tasks; if queued jobs are introduced, configure a supervised worker.

## 6. Security and operations before go-live

- APP_ENV=production, APP_DEBUG=false, HTTPS, secure/HTTP-only cookies, SESSION_ENCRYPT=true.
- Keep APP_KEY, database credentials and backup files private. Never place backups in public/ or a public storage symlink.
- Restrict internal network access to approved DA-PhilRice networks/VPN; firewall the database and admin interfaces.
- Ensure admin accounts use strong unique passwords and promptly disable departed/inactive staff accounts.
- Review RBAC for all five roles and all web/API endpoints; retain rate limits on login and bootstrap setup.
- Establish retention, off-server encrypted backups, monitoring, log rotation, incident response, and a tested restore procedure with ICT.
- Document the Data Privacy Act (RA 10173) lawful basis, privacy notice, retention period, access controls, data-subject request handling, breach escalation, and approved hosting/security controls with the DA-PhilRice Data Protection Officer.

## 7. Smoke tests after deployment

- /up health endpoint returns success.
- Guest landing and login load over HTTPS; no debug trace is exposed.
- Super Admin can create/manage accounts; all five roles have the intended permissions.
- Test web field setup CRUD, activity status/notes, schedule templates, reports and exports.
- Test Android app login, schedules, field listing/detail, activity updates and logout against the HTTPS API.
- Verify unauthorized role access is denied (not merely hidden in the UI).
- Verify the two backup commands create private files, verify successfully, and can be restored to a separate test database.
- Check logs, PHP-FPM, web server and database logs; confirm no secrets or unnecessary personal data are logged.

## 8. Rollback

Put the application in maintenance mode, switch the current symlink back to the previous immutable release, restore the matching database backup only if the release migration requires it, clear/rebuild caches, and bring the site back online. Database rollback must be approved and tested; do not blindly reverse migrations after production data has changed.
