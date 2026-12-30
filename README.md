# AquaFix Ethiopia

AquaFix is a role-based rural water infrastructure maintenance and spare-parts coordination platform for Ethiopia.

## Live frontend

Production frontend: https://aquafix-ethiopia-dk5f1lne4-akkam.vercel.app

## Repository structure

- Root: React + TypeScript + Vite public website, authentication screens and role-specific dashboard shell.
- backend/: Laravel 12 API foundation, authentication, contact verification, user roles, water-point and breakdown-report API foundations.
- docs/backend-api-contract.md: frontend/backend integration contract.

## Current implementation

### Frontend
- Responsive public website and header.
- Login, registration, contact verification form, forgot-password and reset-password screens.
- Role-specific authenticated dashboard shells.
- Clear backend-not-connected states instead of fake sign-in or fake operational data.
- Frontend production build succeeded on Vercel for commit bb779a5.

### Laravel API source
- Laravel 12 + Sanctum session-authentication foundation.
- Roles: administrator, supervisor, technician, supplier and community.
- Public registration restricted to community, technician and supplier.
- CLI first-administrator provisioning command: aqua:make-admin.
- Administrator-only user listing and invitations.
- Email verification and email password reset flow.
- Configurable SMS verification adapter; provider contract and credentials still need to be configured.
- Authenticated water-point and breakdown-report API foundations.
- Migrations for users, verification, sessions, password resets, tokens, water points and breakdown reports.
- GitHub Actions quality workflow for frontend build and PHP syntax/composer validation.

## Important limitations

The Laravel API has not yet been installed, executed, tested against MySQL or deployed. The frontend Vercel deployment does not host the Laravel backend. No VITE_API_URL is configured yet. Therefore real account creation, login, verification, dashboard data and report persistence are not live. Phone password recovery, complete organization/workspace isolation, audit logs, work orders, parts inventory, supplier workflows, full dashboards, notification delivery and production security testing remain outstanding.

Do not use the platform with real operational data until the backend is deployed, configured and tested.

## Technology

- React, TypeScript, Tailwind CSS, Vite
- Laravel 12, PHP 8.2+
- MySQL
- Laravel Sanctum
- Vercel frontend hosting; separate PHP/Laravel hosting required
