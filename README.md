# AquaFix Ethiopia

AquaFix is a role-based platform for coordinating rural water-point maintenance and spare-parts supply in Ethiopia.

## Frontend

The frontend is built with React, TypeScript, Vite and Tailwind CSS.

It includes:

- Public project website and responsive navigation.
- English, Amharic and Afaan Oromo language preferences.
- Light and dark appearance preferences.
- Login, community registration, contact verification, administrator invitation verification, forgot-password and reset-password screens.
- Five role-specific workspaces:
  - Administrator: overview, user management, organizations, water points, breakdown reports, repair tracking, parts-request quotation approval, spare parts catalogue, suppliers, reports and profile.
  - Supervisor / Woreda Officer: overview, breakdown review, repair tracking, technician directory, water points, spare parts, suppliers, reports and profile.
  - Technician: assignments, inspection records, repair history, parts requests, availability and profile.
  - Supplier: inventory, quotations, approved-order fulfilment and account profile.
  - Community / WASHCO: water points, breakdown reporting, service requests, maintenance history and account profile.
- Search, filters, status workflows, server-side pagination, loading/error/empty states and retry controls in the relevant modules.
- Responsive dashboard navigation, keyboard focus styles and reduced-motion support.
- Installable PWA shell with cached static assets and offline-aware dashboard access; live data mutations require a network connection and configured API.

## Account and role policy

- Public registration is restricted to Community / WASHCO.
- Administrator, Supervisor, Technician and Supplier accounts and role assignments are controlled by an authorized administrator.
- Login uses the role returned by the API. The browser does not offer a role selector and does not silently route unknown roles into a different workspace.

## Frontend configuration

Set `VITE_API_URL` to the base URL of the AquaFix Laravel API before building the frontend for an integrated environment. When this variable is not configured, account and live-data operations show service-unavailable states rather than pretending to save data.

The frontend source is maintained on the `main` branch. Vercel deployment is intentionally separate from frontend source completion and can be performed when deployment capacity is available.

## Backend integration boundary

Dashboard modules call the versioned API under `/api/v1`. The frontend is not a substitute for server-side authentication, authorization, validation, organization scoping or persistence. Those guarantees must be enforced and tested by the backend before production use.

Supplier business profiles, WASHCO organization profiles, phone-only SMS password recovery, notification delivery, file/photo evidence upload, offline draft synchronization, AI advisory, payment and delivery integrations, and end-to-end testing with real role accounts remain integration work. They must not be considered complete until their backend services and real workflows are implemented and verified.

## Technology

- React 18, TypeScript, Vite, Tailwind CSS and Lucide icons
- Laravel API (separate backend application)
- PostgreSQL as the preferred application database
- GitHub Actions for automated quality checks
- Vercel as the planned frontend hosting platform

## Development

```bash
npm install
npm run dev
```

Run the production TypeScript and Vite build:

```bash
npm run build
```
