# Shared platform migration decisions

The owner selected a single shared MySQL database with office_id on office data. This supersedes the PostgreSQL target on pages 3–10 and 24–29. Use only the existing registry and application tables. Stage the conversion separately. The current local database, uploads and credentials are not disposable. No automatic production cutover or destruction. Use the new environment for acceptance testing before importing existing offices. Retain the old installation for rollback.

Implementation order from page 34
1. Reproduce the build, provision independent services, inventory local dependencies.
2. Verify office boundaries, role checks, invitations, tenant hosts and publishing prerequisites.
3. Enforce listing states and prices, media ownership and budgets, then expose safe visitor projections.
4. Connect management and visitor pages to the same services. Exercise every theme with mixed inventory.
5. Validate backups, restore, real domains, performance and accessibility before switching traffic.

Keep one Laravel application and one Next application. Do not load every recommended package indiscriminately. Store money as exact decimals. Treat DNS and TLS as provider-controlled, never infer activation from user input or a successful purchase. Avoid wildcard bypasses for platform administrators.

## Main host and routing

In shared mode, Next.js serves the main hostname and proxies its root and dashboard to the Laravel Super Admin controller. Office identity comes from the validated hostname or the first path component, resolved against agencies by Laravel. The proxy discards client-supplied routing headers. The path and custom hostname are mutually exclusive. Never serve the Laravel public storage symlink on a tenant hostname. Custom hostnames must already have DNS and TLS confirmed by the hosting provider.

The shared database uses one MySQL connection for the registry, office records, sessions and cache. Global scopes and instance write guards apply to office models. Each office has a distinct cache prefix and disk root. Reset-token keys include office identity. Model restoration requires office context. There are no asynchronous office tasks in this release. Keep the queue synchronous until workers can re-establish the verified office context per job.

The previous single-office and dedicated deployments remain available for rollback on their original databases only. Do not point unscoped legacy code at a converted database.
