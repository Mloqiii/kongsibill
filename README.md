# KongsiBill

[![CI](https://github.com/Mloqiii/kongsibill/actions/workflows/ci.yml/badge.svg)](https://github.com/Mloqiii/kongsibill/actions/workflows/ci.yml)

**[Try it online](https://mloqiii.github.io/kongsibill/)** (no account needed)

You paid the bill. KongsiBill splits it, gives everyone a payment reference, and shows who still owes you.

![A bill shown as a round table, with a green plate for each person who has paid](docs/bill.jpg)

| Split by item | What a friend sees |
|---|---|
| ![The new bill form, splitting by item](docs/new-bill.jpg) | ![The shared bill page on a phone](docs/friend.jpg) |

## Features

- **Split equally or by item**, with service charge and tax shared by what each person ordered
- **Exact to the sen:** shares always add up to the bill, and the same test cases check the PHP and JavaScript versions
- **One link for the group:** friends see their share and reference without an account
- **Safe reconciliation:** row locking and idempotent handling of repeated bank notifications
- **Amount and reference checks** on a bank webhook protected by a shared secret (the bank is simulated)
- **Cash payments, due dates, WhatsApp reminders** and a page showing what each person owes in total
- **Redis** for dashboard caching, sessions and a background notification queue
- **Microsoft (Azure) sign-in**, plus a demo login for local use

The online version runs only the Vue front end, with a small stand-in for the API that keeps data in the browser. The full system below runs with Docker.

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

cd ../frontend
npm test
```

The tests cover splitting, who can change or view a bill, cash and bank payments, repeated or wrong bank notifications, and the share link.
