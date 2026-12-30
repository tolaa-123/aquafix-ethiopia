# AquaFix Ethiopia

AquaFix is being developed as a role-based rural water infrastructure maintenance and spare-parts coordination platform for Ethiopia.

## Current frontend milestone

- React + TypeScript + Vite
- Responsive public website with product overview and workflow
- Login, registration (email or phone selection), and password-recovery interfaces
- Registration roles restricted to Community/WASHCO, Technician, and Supplier
- Administrator and Supervisor accounts are intended to be provisioned by authorized administrators
- Login redirects according to the role returned by the Laravel API
- Laravel Sanctum cookie-authentication integration points
- No fake accounts, fabricated public impact statistics, or demo sign-in

## Important current status

The public website is implemented in the frontend. The Laravel API and MySQL database are **not yet deployed**. Therefore login, registration, verification, password recovery, and role dashboards are not production-functional yet. The forms call the documented API endpoints and show an error if the API is unavailable; they do not simulate successful authentication.

See [the API integration contract](docs/backend-api-contract.md).

## Stack

- Frontend: React, TypeScript, Tailwind CSS, Vite, deployed on Vercel
- Backend target: Laravel REST API, hosted separately
- Database target: Managed MySQL
- Authentication target: Laravel Sanctum
- Authorization: server-side role-based access control and workspace scoping

## Local development

```bash
npm install
cp .env.example .env
npm run dev
```

Set `VITE_API_URL` to the Laravel API origin when the backend is deployed. Do not put secrets in frontend environment variables.

## Production build

```bash
npm run build
npm run preview
```

## Planned role workspaces

- Administrator: platform configuration, users, roles and oversight
- Supervisor: incident triage, work assignment and service monitoring
- Technician: assigned jobs, inspections, parts used and repair completion
- Supplier: parts catalogue, stock and quotations
- Community/WASHCO: water-point records, breakdown reporting and request tracking

All protected data and actions must be authorized by Laravel policies/middleware. Hiding frontend navigation items alone is not security.

## Product principles

- Public visitors see approved public information only.
- Private user records, contact details, reports and work orders require authentication and permissions.
- AI assistance, when introduced, is advisory and subject to human review.
- Public impact metrics are published only from verified operational data.
