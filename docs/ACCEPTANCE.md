# Office release checks

## Shared MySQL release

The main domain opens Super Admin login. A successful login opens `/dashboard`. Open **إدارة** on an office to see its public and login links. The **تغيير رابط المكتب** section requires the platform operator password. Changing the address retires the previous link. A custom hostname is selectable after provider verification.

| Destination | Platform path | Custom hostname |
| --- | --- | --- |
| Public site | https://example.com/alpha | https://agency.example.org |
| Owner login | https://example.com/alpha/login | https://agency.example.org/login |
| Dashboard | https://example.com/alpha/office | https://agency.example.org/office |
| Advanced administration | https://example.com/alpha/admin | https://agency.example.org/admin |

### Staging and cutover

1. Back up the office database, registry, uploads and encryption key. Work on a separate staging copy. Do not run a reset, a demo seeder or the PostgreSQL migration in `database/shared`.
2. The MySQL target must already contain the existing office tables and the existing registry tables `operators`, `agencies`, `activity` and `orders`. If those registry tables are still in SQLite, arrange their transfer to the staging database first. Preserve IDs, encryption keys, indexes, the unsigned agency ID type and operator MFA columns. The shared upgrade only alters existing tables and refuses a missing registry.
3. Configure both servers with `PLATFORM_SHARED_MYSQL=true`, the same lowercase `PLATFORM_DOMAIN` without a scheme, path or port, and a private matching `PLATFORM_PROXY_KEY`. Keep this key server-side. Use `DB_CONNECTION=mysql`, `SESSION_DRIVER=database`, `CACHE_STORE=database` and `QUEUE_CONNECTION=sync` in Laravel. Set `API_URL` in Next.js to the private Laravel origin. Set `PLATFORM_VERIFIED_DOMAINS` in Laravel to a comma-separated list of domains with confirmed ownership, DNS and HTTPS. Route public traffic for the main and custom domains to Next.js. Keep the Laravel origin private and let it serve its static panel assets.
4. If the staging copy has existing unscoped office rows, verify they all belong to one office. Set `EXISTING_OFFICE_ID` temporarily to its actual registry ID. Other offices need an explicit data import with foreign key mapping. Copy each office’s uploads into its own `storage/app/agencies/{id}` tree. Do not combine unassigned records from multiple offices.
5. Install the locked dependencies, apply the office upgrades below, then run the shared alteration once from backend. MySQL DDL commits immediately. Keep traffic off during conversion. Remove `EXISTING_OFFICE_ID` afterwards. If the registry has no operator, use `php artisan platform:operator operator@example.test` once. Enroll the operator using the MFA command below.
6. Build and restart Next.js with the shared configuration. Test both addresses and check data isolation before changing traffic. For rollback, restore the pre-conversion backup and original configuration together.

```sh
php artisan migrate --path=database/mysql
```

## Office and registry prerequisites

Back up each office database and the separate platform registry. The only new migration files for this release alter existing tables. Inspect pending migrations before deployment. Do not run the shared schema or seed an existing installation.

From the backend directory, install the locked dependencies and apply the office alteration to each intended office using its configured connection. The following commands target an already initialized installation.

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --path=database/migrations/2026_12_25_100000_vehicle_rentals.php
php artisan migrate --path=database/migrations/2026_12_25_110000_office_authenticator.php
```

Apply the registry alteration only if the existing operators table lacks MFA columns. In shared mode the platform connection aliases the same MySQL database. Before reopening the panel, enroll every operator in a private interactive terminal. Replace the example address with the operator account. Keep the setup key private and do not record terminal output.

```sh
php artisan migrate --database=platform --path=database/platform/003_operator_authenticator.php
php artisan platform:mfa operator@example.test
```

The enrollment command also replaces a lost authenticator after checking the operator password. Replacing the key invalidates existing platform sessions. Keep the application encryption key backed up securely. Use the next authenticator code after enrollment. Existing office sessions without a current account version require a new sign-in.

Office owners can link a time-based authenticator under account security on the office dashboard. Store the single-use recovery code separately. Using it with the password on either login screen removes the authenticator. Enroll again immediately. Password reset alone keeps the authenticator enabled. Support sign-in is blocked for protected owners.

Configure a real mail transport such as SMTP and a trusted HTTPS FRONTEND_URL for each standalone deployment. Verify the host, DNS and TLS before sending a platform invitation. The log mailer is intentionally disabled for recovery. Invitation and recovery share the existing password broker, so a new link replaces the previous one. The default expiry is 60 minutes. Revocation cancels the outstanding link. Disable an account to block future resets. Shared office provisioning reuses the same database and initializes office-specific reference data.

Existing vehicles default to sale. Choose rent, a positive price and a period for rental offers. Marking a listing rented unpublishes it. Clear the rented flag, save, then republish the draft. Resolve rental records before rollback. Exact listing coordinates are hidden by default. An owner can enable publication in settings after reviewing the listings.

## Local Compose

The Compose stack uses its own MySQL 8.4 volume and loopback port 53306. It does not mount the office database. Run `python infra/local-env.py` once for a new local configuration. For an existing development env file, add a distinct, randomly generated DB_ROOT_PASSWORD without replacing existing keys. Validate from the project root with `docker compose --env-file backend/storage/app/compose.env config --quiet`. The MySQL volume requires the existing schema and registry before the upgrade. The main local address is http://localhost:3080. Production requires HTTPS and debug mode disabled.

## Verification

Run these checks from the backend directory with PHP, Composer dependencies, Python 3.11+, Node and frontend dependencies installed. The shared integration test builds a temporary copy of Next.js on port 3187, runs Laravel on 3188 and starts a disposable MySQL server on loopback port 33189. It requires mysqld, mysql and mysqladmin on PATH. It verifies the test data directory before creating fixtures. The separate legacy test suite uses in-memory SQLite.

```sh
php vendor/bin/phpunit
python tests/office_integration.py --mysql
```

From frontend, run the following against the intended local API.

```sh
node node_modules/typescript/bin/tsc --noEmit
npm run build
node smoke-office.mjs
```

## Remaining acceptance work

- Validate real mail delivery, cPanel provisioning, DNS ownership, TLS activation and backup restoration in staging.
- Verify background worker isolation before enabling async jobs, plan quotas and the full media lifecycle.
- Complete verified email changes, English localization, browser accessibility checks, load tests and domain-specific end-to-end checks.
