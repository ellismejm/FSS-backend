# Field Setup Scheduler

Laravel application for the Expo field setup scheduler. The web system provides
role-based record management, analytics, account administration, audit history,
and protected scheduler-data backups. A Sanctum-protected API serves the mobile
app.

## Local setup

Requirements: PHP 8.3+, Composer, and XAMPP with its MySQL/MariaDB service.

```bash
composer install
```

Start **MySQL** from the XAMPP control panel, then create a database named
`fss_backend` in phpMyAdmin (`http://localhost/phpmyadmin`). The project is
configured for the standard local XAMPP connection in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fss_backend
DB_USERNAME=root
DB_PASSWORD=
```

If you set a password for the MySQL `root` account, update `DB_PASSWORD` to
match it. Once the database exists, run:

```bash
php artisan migrate --seed
php artisan app:user:create admin
php artisan app:user:create user
php artisan app:user:create mobile
php artisan serve
```

Open `http://127.0.0.1:8000/login` to use the web system. Account creation is
restricted to administrators and the CLI command, which securely prompts for
credentials. Passwords must be 12 to 72 characters with mixed-case letters, a
number, and a symbol.

## Roles and administration

| Role | Access |
| --- | --- |
| Administrator | Manage all field setups, schedules, accounts, activity logs, and backups |
| Standard user | Create and manage only their own field setups; view dashboard analytics |
| Mobile | Use the mobile API for their own field setups and shared admin-created setups |

The admin dashboard includes field-creation trends and schedule usage. Admins
can review paginated activity logs, manage user accounts, and create/download
or restore scheduler-data backups. Restores replace schedule templates and
field setups in a transaction; they do not modify users, API tokens, or audit
history. Backup files are stored in private application storage and integrity
checked before restoration.

The database seeder imports the current 11 schedule templates from the mobile
app. Keep database credentials in the local `.env`; do not commit that file.

For a physical phone on the same network, run:

```bash
php artisan serve --host=0.0.0.0
```

Then set the mobile app's `EXPO_PUBLIC_API_BASE_URL` to
`http://<computer-lan-ip>:8000/api/v1`. Use HTTPS for deployed systems.

## Production deployment

See [DEPLOYMENT.md](DEPLOYMENT.md) for the internal DA-PhilRice server requirements, secure production environment template, release procedure, scheduler setup, smoke tests, and rollback checklist. Do not deploy the local `.env` file or local XAMPP configuration.

A production-specific environment template is provided at `.env.production.example`. Copy it to `.env` on the server and replace all placeholders with ICT-approved values.

## API

All API routes are under `/api/v1`.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `POST` | `/login` | Exchange account credentials for a mobile bearer token |
| `POST` | `/logout` | Revoke the current token |
| `GET` | `/schedules` | Fetch schedule templates |
| `GET` | `/fields` | List the signed-in user's field setups |
| `GET` | `/fields/{id}` | Fetch one field setup |
| `POST` | `/fields` | Create a field setup |
| `PUT` | `/fields/{id}` | Update a field setup |
| `DELETE` | `/fields/{id}` | Delete a field setup |

Mobile-role accounts can access their own field setups and shared field setups
created in the admin panel. Admin accounts can access all field setups. Standard
web accounts cannot sign in to the mobile API. Every API route except login
requires a Sanctum bearer token.

Web and API sign-ins, field and schedule changes, user-management operations,
and backup operations are recorded in the administrator-only activity log.
Activity entries are read-only through the application.

## Checks

```bash
php artisan test
```
