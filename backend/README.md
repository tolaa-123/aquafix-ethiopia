# AquaFix Laravel API

Laravel 12 backend foundation. Deploy this directory as the Laravel project root on a PHP 8.2+ host. The React frontend remains on Vercel.

## Local setup

1. Install PHP 8.2+, Composer and MySQL.
2. Run composer install.
3. Copy .env.example to .env.
4. Set APP_URL, FRONTEND_URL, DB credentials, MAIL settings, SESSION_DOMAIN and SANCTUM_STATEFUL_DOMAINS.
5. Generate APP_KEY with php artisan key:generate.
6. Run php artisan migrate.
7. Configure the frontend VITE_API_URL to the HTTPS API origin.
8. Run php artisan aqua:make-admin "Platform Admin" admin@example.com to provision the first administrator interactively. The command prompts for a password; it is never committed to source control.

## Authentication routes

- POST /api/v1/auth/register (community, technician, supplier only)
- POST /api/v1/auth/verify
- POST /api/v1/auth/resend-verification
- POST /api/v1/auth/login
- GET /api/v1/auth/me (session required)
- POST /api/v1/auth/logout (session required)
- POST /api/v1/auth/forgot-password
- POST /api/v1/auth/reset-password
- GET /api/v1/dashboard (session required)
- GET /api/v1/admin/users (administrator only)
- POST /api/v1/admin/users (administrator only)

Public signup cannot assign administrator or supervisor. Administrators can invite accounts through the protected API. Privileged invitations require email and the invited user sets their password through a time-limited email reset link.

## Session and deployment security

Sanctum stateful cookie authentication is intended for a first-party SPA. Set exact frontend origins in FRONTEND_URL and CORS. Configure SESSION_DOMAIN and SANCTUM_STATEFUL_DOMAINS for a shared registrable domain (for example, app.example.org and api.example.org), use HTTPS and secure cookies, and verify CSRF/session behavior in production. The default Vercel preview hostname and a separate Laravel Cloud hostname are cross-site; do not assume browser cookies will work between them. A custom shared domain or a deliberately designed token-based architecture is required before production.

## Contact verification

Email verification and email password recovery use Laravel's configured mailer. Phone verification calls the configured SMS_GATEWAY_URL with bearer authentication and JSON fields to, message and sender. Confirm the provider's exact API contract before configuring it. Phone-based password recovery is not yet implemented. Never place mail or SMS secrets in Vite frontend variables.

## Current implementation boundary

This is an initial backend foundation, not a finished production service. It has not yet been installed with Composer, booted, tested against a MySQL instance, or deployed. Remaining work includes end-to-end auth tests, organization/workspace scoping, audit logging, account administration UI, breakdown reports, water points, work orders, spare parts, suppliers, notifications, backup verification, monitoring and security review. Do not onboard real users until these are completed and deployment is verified.
