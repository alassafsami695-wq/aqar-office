# Super Admin on cPanel

Platform mode is opt-in. Leave PLATFORM_HOST and PLATFORM_PROXY_KEY unset for one office.

## Designs and shared domain

For an existing platform, back up storage/app/platform.sqlite, then run the registry migration from backend before serving requests with the new release.

```sh
php artisan migrate --database=platform --path=database/platform --force
```

Set PLATFORM_DOMAIN=example.com in both backend and frontend, replacing example.com with your actual lowercase domain. It must differ from PLATFORM_HOST and every existing agency domain. Keep PLATFORM_PROXY_KEY identical on both servers. Set PLATFORM_CONTACT_EMAIL in the frontend to receive subscription inquiries. No price is displayed until your business sets rates. Clear Laravel configuration and route caches after changing the environment. Rebuild and restart Next.js with the same environment.

Point the **entire main hostname** to Next.js, including nested API and storage URLs. Keep API_URL pointed directly at the trusted Laravel origin. The marketing site lives at / and the three live samples are /preview/classic, /preview/luxury and /preview/modern. They use demonstration listings. They do not submit real leads or access customer data. Preserve the incoming Host header. Use a wildcard DNS record and certificate for the subdomains if available, or create individual DNS and cPanel mappings.

| Super Admin choice | Public site | Private login |
|---|---|---|
| Custom domain | agency.com | agency.com/login |
| Subdomain | cedar.example.com | cedar.example.com/login |
| Path | example.com/cedar | office-cedar.example.com/login |

The /login shortcut redirects to Filament's branded /admin/login form. Owners return to /office after signing in through this shortcut. Direct /admin links use the same session. Locally use the same hostname for both ports, for example localhost:3000 and localhost:8000. Set FRONTEND_URL to the frontend origin in Laravel.

Use the agency routing rules below for each independent hostname, including office-cedar.example.com. The path option reserves this extra hostname for staff sessions and support. Its public pages also serve the agency. Use this hostname as the domain argument for platform:migrate. Clients sharing the main domain share a browser origin, so keep private access on the separate hostname. Use lowercase letters, digits and internal hyphens for the short name. The path choice does not require another domain purchase.

Choose the design when creating a new office or expand an existing office in /super, select the thumbnail and save. Only the platform operator can change it. Existing offices start on Classic. Saving updates the registry and activity log. Reload the storefront to see changes. Agency content, user records, settings and uploads stay in place.

## Hosting checklist

Use PHP-FPM with PDO MySQL, PDO SQLite and SimpleXML, a Node runtime for Next.js, HTTPS and a host that allows path routing and cPanel UAPI calls. Confirm database quotas and outbound access to port 2083. Use a fresh PHP application per request. Long-running application workers and asynchronous tenant jobs have no tenant reset or propagation support here.

Back up the existing database and uploads before switching. Test the routing on staging first. Set the following in backend/.env with actual values. Keep the existing DB_DATABASE, DB_USERNAME and DB_PASSWORD, use DB_CONNECTION=mysql and leave DB_URL unset. The same MySQL account receives grants on each new database. Platform records are stored in a separate private SQLite file.

```dotenv
APP_DEBUG=false
PLATFORM_HOST=panel.example.com
PLATFORM_PROXY_KEY=replace-with-a-long-random-secret
CPANEL_HOST=server.example.com
CPANEL_USER=account
CPANEL_PREFIX=account_
CPANEL_TOKEN=replace-with-api-token
```

Set CPANEL_PREFIX to the exact database prefix shown in cPanel. CPANEL_HOST is a certificate-valid hostname without a scheme or port. The account must be able to [create a database](https://api.docs.cpanel.net/openapi/cpanel/operation/create_database/) and [grant privileges](https://api.docs.cpanel.net/openapi/cpanel/operation/set_privileges_on_database/).

In the frontend environment, set the identical server-only PLATFORM_PROXY_KEY and set API_URL to a fixed trusted Laravel HTTPS origin with no redirects. Include both during build and at runtime. Rebuild Next.js. Never expose the key as a NEXT_PUBLIC variable.

## Routing

- Send the panel hostname to Laravel's public directory. The panel URL is https://panel.example.com/super.
- For each agency preserve the original Host and HTTPS scheme. Send /admin, /livewire, /api, /office-api, /storage, /support-login and Filament assets (/css/filament, /js/filament and /fonts/filament) to Laravel. Send the remaining pages including /office and /login to Next.js. Forward cookies, request bodies and CSRF headers. Keep the internal server headers X-Agency and X-Platform-Key private.
- Route every /storage request through Laravel, including files that exist on disk. Disable the public/storage symlink in the deployed document root while keeping storage/app/public intact. A static symlink would expose the original office's files across domains. Disable shared page caching and check the same image path on two hosts.
- Add each external domain or subdomain in cPanel, point DNS to the hosting account and issue a certificate. Check ownership and HTTPS manually before enabling support access. Each office uses one exact lowercase hostname. Redirect aliases such as www at the web server.

## Initialize once

Run in backend during the switch. Replace office.example.com with the current office hostname and the second argument with the Super Admin email.

```sh
php artisan optimize:clear
php artisan platform:init office.example.com operator@example.com
```

Enter a new password at the prompt. The command creates storage/app/platform.sqlite and links the first active Admin by user ID to the existing MySQL database and original uploads. The legacy subscription has no expiry until changed. Verify the owner email and keep it current for support access. Back up the SQLite registry, agency databases and storage/app together.

## Operation

- In /super create an office using the purchased or externally managed domain. The panel creates a new database, applies migrations, seeds reference lists and creates one Admin. Configure branding, contact information, SEO and public sections in the office settings. Review default text before publishing.
- Provisioning runs synchronously. A failed or interrupted attempt leaves a failed or pending record. Inspect Laravel logs and cPanel before retrying. Reconcile partially created databases and the reserved domain manually. There is no automatic deletion.
- Monthly and yearly renewals extend the later of today and the current expiration. A trial adds 14 days. An explicit date overrides the calculated end. Access continues through that day. Reactivation does not renew an expired plan. Payments record amount and currency manually.
- Support access requires a second click within 60 seconds. The ticket is single use. The resulting Admin session follows the normal session lifetime. Log out of the agency after support. The activity log records ticket requests and successful sign-ins.
- For releases, run php artisan migrate --database=platform --path=database/platform --force for the registry and php artisan platform:migrate office.example.com for each provisioned office after backup.

## Optional registrar

Namecheap sandbox is the default. Configure NAMECHEAP_USER, NAMECHEAP_KEY and NAMECHEAP_IP for the appropriate account and allowlist the server's outbound IPv4 address. Save private contact data in backend/storage/app/registrant.json. The adapter uses the same contact for the four roles in the [registration API](https://www.namecheap.com/support/api/methods/domains/create/).

```json
{
  "FirstName": "Example", "LastName": "Owner", "Address1": "1 Example Street",
  "City": "Example", "StateProvince": "CA", "PostalCode": "90001",
  "Country": "US", "Phone": "+1.2025550100", "EmailAddress": "owner@example.com"
}
```

Replace all example details. Test with sandbox credentials first. Only set NAMECHEAP_LIVE=true with live credentials when ready to authorize real charges. Verify price and availability with the registrar before confirming. The form requests one year of standard registration. Premium names and extensions requiring additional fields are unsupported. Check pending or review orders at the registrar before manually reconciling the registry. Duplicate submissions for the same environment and domain are blocked. Registration and office creation are separate steps.
