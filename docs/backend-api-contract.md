# AquaFix API contract (implementation target)

The React frontend is designed to communicate with a Laravel API. These routes are integration contracts, not evidence that the backend is already deployed.

## Authentication

- `GET /sanctum/csrf-cookie` — initialize the Laravel Sanctum CSRF cookie.
- `POST /api/v1/auth/register` — create a community, technician, or supplier account. Payload: `name`, one of `email` or `phone`, `password`, `password_confirmation`, and `role`.
- `POST /api/v1/auth/login` — authenticate with `identity` and `password`; successful response must include `user.role`.
- `POST /api/v1/auth/logout` — invalidate the authenticated session.
- `GET /api/v1/auth/me` — return the authenticated user and role.
- `POST /api/v1/auth/forgot-password` — request password recovery using `identity`.

## Authorization requirements

Roles: `administrator`, `supervisor`, `technician`, `supplier`, `community`.

Public registration must not permit administrator or supervisor self-assignment. Those accounts must be provisioned or invited by an authorized administrator. Every protected API endpoint must enforce authentication, role permissions, and organization/workspace scope on the server. Frontend route hiding is not an authorization boundary.

## Session and deployment requirements

Use Laravel Sanctum stateful cookie authentication for the first-party React SPA. Configure exact frontend origins in `SANCTUM_STATEFUL_DOMAINS` and `config/cors.php`; enable credentials, HTTPS, secure and appropriate SameSite cookies, and CSRF protection. If frontend and API are on different registrable domains, revisit the cookie architecture before production.

Set `VITE_API_URL` to the HTTPS origin of the Laravel API in Vercel project environment variables. Never place database credentials, mail credentials, SMS keys, or privileged API secrets in Vite variables.

## Not implemented yet

The Laravel application, migrations, account verification, password reset delivery, RBAC policies, database, and protected role dashboards still need to be built and deployed. Until then, sign-in and registration forms return a connection/API error rather than creating fake accounts or granting demo access.
