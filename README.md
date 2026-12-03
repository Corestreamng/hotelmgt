# Maison Aurelia — Luxury Hotel Management Platform

A unified, strictly cashless luxury hospitality platform built with **Laravel 11 (PHP 8.3+)**, **MySQL 8 / SQLite**, **Laravel Reverb**, **DomPDF**, and **React 18 + TypeScript + Tailwind CSS**.

## Architecture

- `/backend` — Laravel 11 REST API (`/api/v1`), domain-organized under `app/Domain/` (`Reservations`, `Billing`, `Housekeeping`, `Dining`, `Staff`, `Shared`), Spatie RBAC (`guest`, `front_desk`, `housekeeping`, `restaurant`, `maintenance`, `accountant`, `manager`, `admin`), Sanctum token auth, TOTP 2FA, immutable audit trail, and Scramble OpenAPI documentation (`/docs/api`).
- `/frontend` — React 18 + TypeScript + Vite + TanStack Query + Framer Motion + Lucide icons (`site`, `guest`, `staff`, `management`, `admin`, and shared editorial UI kit with warm ivory/stone/forest/champagne tokens and dark mode for staff workspaces).
- `docker-compose.yml` — MySQL 8, Redis, MinIO (S3), Mailpit, Laravel API, Reverb WebSockets, Queue worker, and Vite dev server.

## Five-Command Setup (Docker)

```bash
git clone <repository-url> hotelmgt && cd hotelmgt
cp backend/.env.example backend/.env
docker compose up -d --build
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate --seed
```

Once running:
- Public Website & Portals: `http://localhost:5173`
- API v1 & OpenAPI Docs: `http://localhost:8000/docs/api`
- Mailpit Inbox: `http://localhost:8025`
- MinIO S3 Console: `http://localhost:9001`

### Local Non-Docker Quick Run (SQLite + Local PHP/Node)

```bash
cd backend && composer install && php artisan migrate --seed && php artisan serve --port=8000
cd frontend && npm install && npm run dev
```

## Demo Accounts (Password: `Password123!`)

| Role | Email | Portal |
| --- | --- | --- |
| Guest (VIP Obsidian) | `guest@maisonaurelia.com` | `/guest` |
| Front Desk | `frontdesk@maisonaurelia.com` | `/staff/front-desk` |
| Housekeeping | `housekeeping@maisonaurelia.com` | `/staff/housekeeping` |
| Restaurant & Kitchen | `restaurant@maisonaurelia.com` | `/staff/restaurant` |
| Maintenance | `maintenance@maisonaurelia.com` | `/staff/maintenance` |
| Accountant | `accountant@maisonaurelia.com` | `/management` |
| General Manager | `manager@maisonaurelia.com` | `/management` |
| System Admin | `admin@maisonaurelia.com` | `/admin` |

## Cashless Mandate & Controls

- Accepted methods only: `card_online`, `card_pos`, `bank_transfer` (dynamic virtual account via Monnify/Paystack/Flutterwave), and `gateway_link`. Cash is rejected at validation, service, and database enum layers.
- Every payment produces a sequentially numbered, SHA-256 tamper-evident PDF receipt (`REC-YYYY-NNNNN`). Reprints increment `print_count`, display a Duplicate Copy banner, and write to `audit_logs`.
- Check-out is blocked whenever folio balance > 0 unless a `manager` or `admin` records an explicit override reason.

## Quality & Tests

```bash
cd backend && ./vendor/bin/pest && ./vendor/bin/pint --test
cd frontend && npm run lint && npm run build
```
