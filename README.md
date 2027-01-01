# College Event Registration

A student web-development project for exploring college events, with a PHP/MySQL account-registration and login flow. The site uses a navy, white and gold visual theme and includes pages for events, benefits, branches, collaborations and contact information.

## What works

- Browse the existing informational pages and navigate to account registration or login.
- Create an account with a unique username and email.
- Sign in using your username or email, view a session-protected dashboard and log out.
- Passwords are hashed; database queries use prepared statements; account forms include CSRF tokens and session ID rotation on login.

**Scope:** This is a learning project, not a deployed campus service. The multi-step registration preview at `signin.html` and event listings use sample data; they do not book events, send email, verify identity or manage real event capacity. The contact and other information pages are part of the UI prototype.

## Technology

- HTML5, CSS3 and JavaScript
- PHP 8.2+ with the `mysqli` extension
- MySQL 8.0+ or a compatible MariaDB release (for example, XAMPP)

## Run locally

1. Clone this repository and open its directory:

   ```sh
   git clone https://github.com/Krishna1522/College-Event-Registration.git
   cd College-Event-Registration
   ```

2. Start MySQL/MariaDB. Create an empty database named `user_system` (or choose a separate test database). From phpMyAdmin select the database, choose **Import**, and import `database/schema.sql`. Alternatively use the MySQL client with your own database username:

   ```sh
   mysql -u YOUR_DB_USER -p user_system < database/schema.sql
   ```

   For a new database, use an administrative account to create the database and a dedicated application account with permissions to read and insert user records. Do not use a shared production database or overwrite existing data. The schema is a fresh-install script, not a migration for older tables.

3. Copy the example settings:

   ```sh
   cp config.local.example.php config.local.php
   ```

   Open `config.local.php` and enter your local host, port, database name, dedicated database user and password. This file is ignored by Git. Alternatively provide `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` as environment variables. Never commit actual credentials.

4. Start the local PHP development server:

   ```sh
   php -S 127.0.0.1:8000
   ```

5. Open [http://127.0.0.1:8000/home.html](http://127.0.0.1:8000/home.html). Choose **Register** to create an account, then **Login**.

### If you use XAMPP

Place the project in XAMPP's `htdocs` directory, start Apache and MySQL using the XAMPP control panel, complete steps 2–3 and open `http://localhost/College-Event-Registration/home.html` (adjust the port and folder if needed).

## Project structure

| File | Purpose |
| --- | --- |
| `home.html`, other HTML pages | Existing informational site |
| `register.php` | Account creation |
| `login.php` | Password verification and session creation |
| `dashboard.php` | Authenticated user dashboard |
| `logout.php` | POST-only session termination |
| `bootstrap.php` | Session and request-safety helpers |
| `config.php` | Database connection |
| `database/schema.sql` | Fresh-install users table |
| `signin.html` | Multi-step registration UI preview (not account creation) |
| `tests/smoke.py` | Local end-to-end HTTP smoke test |

## Check the application

With a separate, empty test database and the local PHP server running, run:

```sh
python3 tests/smoke.py http://127.0.0.1:8000
```

The smoke test creates a uniquely named test account, verifies validation and duplicate-account handling, checks unsuccessful and successful logins, and exercises dashboard access and logout. It does not delete database rows; run it only against a disposable test database. To lint PHP files from the project directory:

```sh
find . -name '*.php' -not -name 'config.local.php' -exec php -l {} \;
```

## Next steps

- Add real event and registration tables, organizer roles and event booking.
- Add email verification, password reset, per-account rate limiting and operational monitoring.
- Use an HTTPS production web server with credentials stored outside the web root before any deployment.

The static sample pages can be previewed without MySQL, but real account registration requires a PHP server and the database. GitHub Pages cannot run PHP.
