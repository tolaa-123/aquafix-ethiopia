# AquaFix Ethiopia

AquaFix is an AI-assisted rural water infrastructure maintenance and spare-parts coordination platform concept for Ethiopia.

## Frontend prototype

This repository contains the first React dashboard milestone:
- React + TypeScript + Vite
- Tailwind CSS configuration
- Responsive operations dashboard UI
- Sample breakdown reports and a local-only report form

## Run locally

```bash
npm install
npm run dev
```

## Production build

```bash
npm run build
npm run preview
```

## Important prototype note

The dashboard currently uses illustrative sample data in browser memory. It does not yet provide real authentication, API persistence, role-based access, SMS reporting, or AI diagnosis. These capabilities will be developed and validated in later milestones. AI recommendations must remain advisory and subject to human review.

## Planned architecture

- Frontend: React, TypeScript, Tailwind CSS, PWA/offline support
- Backend: Laravel REST API
- Database: MySQL
- Future capabilities: work orders, technician coordination, spare-parts availability, audit history, multilingual support and carefully governed AI assistance.
