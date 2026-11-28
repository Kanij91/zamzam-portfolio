# Zamzam Mohammed — ICT Professional Portfolio

Production web portfolio and content management system for **Zamzam Mohammed**, an ICT support professional based in Mombasa, Kenya.

## Surfaces & Routes

| Surface | Route | Purpose |
|---|---|---|
| **Public Portfolio** | `GET /` | Mobile-first single-page portfolio with light/dark theme toggle, `ZM` monogram fallback, conditional Projects grid, privacy-safe Referees, and Livewire contact form. |
| **CV Download** | `GET /cv/download` (`GET /cv` → `301`) | Streams the admin-uploaded CV PDF from private storage or falls back seamlessly to `assets/Zamzam_Mohammed_CV.pdf`. |
| **Contact Fallback** | `POST /contact` | Progressive-enhancement contact handler sharing validation, honeypot, and rate limiting with Livewire. |
| **Admin CMS** | `/admin` | Authenticated FilamentPHP 5 panel (`ManageProfile`, `Skills`, `Experience`, `Education`, `Projects`, `Referees`, `ContactMessages` inbox). |
| **Healthcheck** | `GET /healthz` | Stateless JSON liveness/readiness endpoint verifying SQLite connectivity (`200 OK` / `503`). |

## Tech Stack

- **Backend:** PHP 8.3 (Docker runtime; Composer `platform.php: 8.3.0`), Laravel 13, FilamentPHP 5, Livewire 4
- **Frontend:** Blade, Tailwind CSS v4, Vite, self-hosted Inter Variable font
- **Database & Storage:** SQLite 3 with idempotent conditional seeding (`DatabaseSeeder`)
- **Code Quality & Testing:** PHPUnit (`RefreshDatabase`, SQLite `:memory:`), Laravel Pint (PSR-12 + `declare(strict_types=1)`)
- **Deployment:** Multi-stage Docker (Node 20 asset build + PHP 8.3-FPM + Nginx + Supervisor) on Render.com (`render.yaml`)

## Security & Privacy Controls

- **OWASP Security Headers:** `SecurityHeaders` middleware applies `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP/CORP, HSTS (production HTTPS), and a two-profile `Content-Security-Policy` (nonce-based on public routes; Filament-compatible policy on `/admin`).
- **Contact Anti-Spam & KDPA Compliance:** Off-screen honeypot + IP rate limit (`3` attempts per `10` minutes, counting valid and honeypot submissions while excluding validation errors), zero visitor IP or user-agent columns stored, and 12-month `MassPrunable` auto-deletion.
- **Referee Privacy:** `referees` has no phone-number column in v1.0, `private_email` is admin-only (`$hidden`), and public queries explicitly `select(['id', 'name', 'position'])`.

## Local Development Setup

```bash
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
# Optional for local /admin testing: set ADMIN_PASSWORD in .env

touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

### Verification Commands

```bash
php vendor/bin/pint --test
php artisan test
```

## Render.com Blueprint Deployment

This repository includes [`Dockerfile`](Dockerfile) and [`render.yaml`](render.yaml) for one-click Blueprint deployment on Render.com (`runtime: docker`, `plan: free`, `healthCheckPath: /healthz`).

Set the three secret/environment values marked `sync: false` in the Render dashboard before deploying:

| Variable | Notes |
|---|---|
| `APP_KEY` | Generate locally with `php artisan key:generate --show` (`base64:...` format). |
| `APP_URL` | Your Render service URL (e.g. `https://zamzam-portfolio.onrender.com`). |
| `ADMIN_PASSWORD` | Strong password (≥ 12 chars, mixed case, numbers, symbols) for the seeded admin user. |

> **Free-tier persistence note:** Render's free tier uses an ephemeral filesystem. On every container restart, `docker/entrypoint.sh` automatically runs migrations and idempotent seeders (`AdminUserSeeder` + `PortfolioContentSeeder`) so the canonical CV portfolio and bundled PDF download are always available.

## SDLC Documentation

- [`docs/01-project-plan.md`](docs/01-project-plan.md) — Phase 1: Project Plan & Scope
- [`docs/02-srs.md`](docs/02-srs.md) — Phase 2: Software Requirements Specification (`FR-01`–`FR-29`, `NFR-01`–`NFR-22`)
- [`docs/03-design.md`](docs/03-design.md) — Phase 3: System & UI Design Specification
- [`docs/04-test-report.md`](docs/04-test-report.md) — Phase 5: Testing & Quality Assurance Report
