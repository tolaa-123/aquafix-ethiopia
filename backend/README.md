# AquaFix Laravel API foundation

Laravel 12 backend source. Deploy this directory as the Laravel project root on PHP 8.2+ hosting. The React frontend remains on Vercel.

Install with Composer, configure a production .env, generate APP_KEY, configure MySQL, mail, HTTPS, exact frontend origin, session cookie domain and Sanctum stateful domains, then run migrations.

Routes:
- POST /api/v1/auth/register (community, technician, supplier only)
- POST /api/v1/auth/verify
- POST /api/v1/auth/resend-verification
- POST /api/v1/auth/login
- GET /api/v1/auth/me (session required)
- POST /api/v1/auth/logout (session required)
- POST /api/v1/auth/forgot-password
- GET /api/v1/dashboard (session required)
- GET /api/v1/admin/users (administrator only)

Email verification uses Laravel's mailer. Phone verification requires an SMS gateway with a confirmed provider API contract; the adapter currently sends JSON fields to, message and sender with bearer authentication. Confirm provider requirements before enabling it.

This is not yet a complete deployable Laravel application: Laravel's standard base migrations, config files, session/cache/queue tables, password reset tables, admin provisioning, audit logs, workspace scoping, business modules and tests still need to be added. No real production account or database is provisioned by this commit.
