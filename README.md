# KongsiBill

[![CI](https://github.com/Mloqiii/kongsibill/actions/workflows/ci.yml/badge.svg)](https://github.com/Mloqiii/kongsibill/actions/workflows/ci.yml)

Split a bill, give everyone their own payment reference, and see who has paid.

## Features

- **Exact splitting** in whole sen, so rounding never loses or invents money
- **Safe reconciliation:** row locking and idempotent handling of repeated bank notifications
- **Amount and reference checks** on a bank webhook protected by a shared secret (the bank is simulated)
- **Redis** for dashboard caching, sessions and a background notification queue
- **Microsoft (Azure) sign-in**, plus a demo login for local use

## Architecture

```mermaid
flowchart LR
    V[Vue front end] --> L[Laravel API]
    B[Simulated bank webhook] --> L
    L --> P[(PostgreSQL)]
    L --> R[(Redis)]
    R --> W[Queue worker]
```

## Stack

Laravel (PHP 8.4), Vue 3, Vite, PostgreSQL 16, Redis 7, Docker Compose, Kubernetes manifests, GitHub Actions

## Run locally

Requires Docker and Node 22.

1. Create a `.env` file in the project root:

   ```env
   DB_PASSWORD=choose-a-password
   BANK_WEBHOOK_SECRET=choose-a-secret
   ```

2. Prepare the back end and start it:

   ```bash
   docker compose build
   docker compose run --rm --no-deps backend sh -c "composer install && cp .env.example .env && php artisan key:generate"
   docker compose up
   ```

3. Start the front end in a second terminal:

   ```bash
   cd frontend
   npm install
   npm run dev
   ```

4. Open http://localhost:5173 and use the demo login.

## Tests

```bash
cd backend
php artisan test
```

The feature tests cover a matching payment, a wrong amount and a wrong webhook secret.
