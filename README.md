<div align="center">
<img src="assets/readme-cover.svg" alt="Legal Management System — Laravel and Vuexy" width="100%" />

# Legal Management System
**إدارة المستندات والعقود والأعمال القانونية للشركات**

[Developer profile](https://github.com/matef-hub) · [Related portfolio](https://github.com/matef-hub/atefdodo)

![CI](https://github.com/matef-hub/Legal-management-666/actions/workflows/ci.yml/badge.svg)
</div>

## Overview

A **Laravel 12** legal operations workspace with a **Vuexy** administration interface. The verified web routes include authenticated modules for company documents and rental contracts, their listings, and PDF/DOCX exports. Additional models and court-work features may be under development; their existence in the repository does not guarantee complete end-to-end workflows.

## Work areas

| Area | Repository scope |
|:--|:--|
| Company documents | Records, renewal dates, document uploads and expiry visibility |
| Rental contracts | Contract records and associated documents |
| Legal office workflows | Laravel controllers, validation, views and data models |
| Export | PDF and DOCX endpoints in the authenticated web routes |

```mermaid
flowchart LR
    A["Authorized user"] --> B["Laravel application"]
    B --> C["Document / contract records"]
    C --> D["Review & renewal"]
    C --> E["PDF / DOCX export"]
```

## Development setup

Requires PHP 8.2+ with the extensions Laravel and the export libraries need (`mbstring`, `dom`, `fileinfo`, `gd`, `zip`, `pdo_sqlite`), Composer, Node.js 20+, Yarn, a supported database, and the legally licensed Vuexy dependencies used by the project.

```bash
composer install
yarn install --frozen-lockfile
cp .env.example .env
php artisan key:generate
php artisan migrate
yarn build
php artisan serve
```

Use Yarn: the repository ships a `yarn.lock`, and `npm install` stops on an `eslint` / `eslint-config-airbnb-base` peer-dependency conflict. Configure the database **privately** before migrations. For Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`. Seeding, storage linking and production configuration depend on local project requirements.

## Tests

```bash
php artisan test
```

The suite runs against an in-memory SQLite database configured in `phpunit.xml` and does not need compiled front-end assets. It covers registration, login, password reset and confirmation, profile and two-factor flows, plus smoke tests for the dashboard, company documents and rental contracts pages.

## Continuous integration

`.github/workflows/ci.yml` installs the Composer and Yarn dependencies, builds the assets with `yarn build` and runs the test suite on every push and pull request. `.github/workflows/tracked-secrets.yml` keeps environment files and signing material out of the tree.

## Data protection

**Do not use example setup commands against a production database.** This code processes potentially sensitive legal and business information. Confirm authentication, authorization, upload validation, backups and audit logging before any deployment.

A `.env` file was previously tracked and is no longer in the current tree; its content may remain accessible in Git history. Rotate any previously exposed credentials and keep server configuration outside the repository. Licensed commercial template assets are subject to their own terms.

Maintained by [Mohamed Atef](https://github.com/matef-hub) — Egyptian lawyer and software developer.
