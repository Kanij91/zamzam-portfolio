# Phase 3 — System & UI Design Specification

**Project:** Zamzam Mohammed — ICT Professional Portfolio
**Document ID:** `docs/03-design.md`
**Version:** 1.0 (Draft for approval)
**Date:** 2026-11-28
**SDLC Phase:** 3 of 7 — System & UI Design
**Inputs:** [`docs/01-project-plan.md`](01-project-plan.md) (approved) · [`docs/02-srs.md`](02-srs.md) (approved, commit `816aaf9`)
**Status:** Awaiting stakeholder approval (including OD-5 profile copy, §3.5.6) before Phase 4 (Development)

---

## Table of Contents

- [3.0 Design Decisions & SRS Deltas](#30-design-decisions--srs-deltas)
- [3.1 System Architecture & Request Flow](#31-system-architecture--request-flow)
- [3.2 Database Schema & Eloquent Models (SQLite)](#32-database-schema--eloquent-models-sqlite)
- [3.3 Route Map, Controllers & Livewire Components](#33-route-map-controllers--livewire-components)
- [3.4 FilamentPHP 5 Admin Panel Design](#34-filamentphp-5-admin-panel-design-admin)
- [3.5 Visual Design System & Responsive Wireframes](#35-visual-design-system--responsive-wireframes)
- [3.6 Security, Testing & Docker/Render Deployment Blueprint](#36-security-testing--dockerrender-deployment-blueprint)
- [3.7 Phase 4 Implementation Sequence](#37-phase-4-implementation-sequence)
- [3.8 Phase 3 Exit Criteria / Approval Gate](#38-phase-3-exit-criteria--approval-gate)

---

## 3.0 Design Decisions & SRS Deltas

The SRS left several implementation choices to Phase 3. They are settled below. None of them adds scope beyond Plan §4.1.

| ID | Decision | SRS ref | Rationale |
|---|---|---|---|
| **DD-01** | CV download route finalised as **`GET /cv/download`** (name `cv.download`). `GET /cv` stays as a **301 redirect** to it. | FR-12, SRS §1.4 | Matches the Phase 3 brief. The redirect keeps the SRS-documented `/cv` working. |
| **DD-02** | `referees` has **no phone-number column in v1.0** (privacy hardening over FR-26). It keeps only a nullable, admin-only `private_email` column (in `$hidden`, excluded from the public query scope by an explicit `select()`, and **never seeded**). Referee phone numbers are neither stored in the database nor seeded nor rendered on any route in v1.0. | FR-26, NFR-13 | Privacy defence in depth: no phone column in schema + hidden attribute + column-restricted public query + seeder exclusion + automated test. |
| **DD-03** | **Two-tier conditional seeding.** Singletons (admin `User`, `Profile`) use `firstOrCreate` on a natural key. Collections (skills, experiences, education, referees) are seeded **only when their table is empty**. | NFR-21 | Never overwrites admin edits or brings back individually deleted items on persistent storage. On an empty (fresh) Render filesystem, all defaults return. |
| **DD-04** | Profile copy split into `headline` (title), `hero_tagline` (sub-headline), `hero_lead` (lead paragraph) and `about_summary` (Professional Profile). | FR-02, FR-03, OD-5 | Matches the OD-5 copy structure so each block can be edited separately in `/admin`. |
| **DD-05** | Skill **category order is fixed** by the `SkillCategory` backed enum. **Items** are admin-ordered (`sort_order`). | FR-04, FR-22 | FR-22 limits categories to three defined values, so admin category ordering adds no value in v1.0. |
| **DD-06** | Experience and education periods are stored as a free-text **`period_label`** (e.g., `2024 – Present`). | FR-05, FR-06, FR-23 | The SRS allowed "label or start/end". A label covers "Completed 2021" and "Present" without date logic. |
| **DD-07** | **Two CSP profiles.** Public pages get a nonce-based `script-src` (no `'unsafe-inline'`). `/admin/*` gets a relaxed policy allowing `'unsafe-inline'` for Filament's inline scripts. Both allow `'unsafe-eval'`, which Alpine.js (bundled with Livewire 4) needs. | NFR-09 | Filament/Livewire need these allowances. Admin is authentication-protected. Tightening is a v1.x backlog item (§3.6.1). |
| **DD-08** | KDPA retention (OD-8) enforced by **`MassPrunable`** on `ContactMessage` (`created_at ≤ now − 12 months`). Runs at every container start (`model:prune`) and also scheduled daily in `routes/console.php`. | NFR-14, OD-8 | The Render free tier has no cron. Pruning at boot covers this because the free tier restarts frequently. The schedule covers future paid or persistent setups. |
| **DD-09** | Contact form is a **Livewire 4 component** with a **progressive-enhancement fallback** (`POST /contact`). Both paths share one action class (`SubmitContactMessage`). | FR-13 to FR-16 | Same validation, honeypot and rate-limit logic in both paths. The non-JS path returns HTTP 429 when limited (FR-15). |
| **DD-10** | Uploaded CV stored on the **private `local` disk** (`storage/app/private/cv`) and served only via `/cv/download`. Avatar and project images go on the **`public` disk**. | FR-12, FR-21, NFR-16 | One controlled download endpoint for the CV; images can be served statically. |
| **DD-11** | Admin login email is **lower-cased** on seed and at login (custom Filament `Login` page). | FR-19, OD-7 | SQLite `=` comparisons are case-sensitive. `Zamzammoha100@gmail.com` must work however it is typed. |
| **DD-12** | Runtime: single container running **Nginx + PHP 8.3-FPM under Supervisor**, listening on Render's `$PORT`. | Plan §6 | Production-grade PHP serving (not `artisan serve`), and Bulkstream-aligned. |

---

## 3.1 System Architecture & Request Flow

### 3.1.1 Architecture Overview

```text
                               ┌──────────────────────────────────────────┐
   Public Visitor / Recruiter  │            Render.com (Docker)           │
   (mobile / desktop browser)  │  Free Web Service · region: Frankfurt    │
            │                  │  healthCheckPath: /healthz · HTTPS/TLS   │
            │ HTTPS            │                                          │
            ▼                  │  ┌────────────────────────────────────┐  │
   ┌─────────────────┐  proxy  │  │ Nginx  (listen $PORT, gzip,        │  │
   │ Render Edge/TLS │─────────┼─▶│  /build/* immutable cache,         │  │
   │ X-Forwarded-*   │         │  │  /storage/* static, deny dotfiles) │  │
   └─────────────────┘         │  └───────────────┬────────────────────┘  │
            ▲                  │                  │ FastCGI 127.0.0.1:9000│
            │ HTTPS            │  ┌───────────────▼────────────────────┐  │
   Portfolio Owner / Admin     │  │ PHP 8.3-FPM · Laravel 13           │  │
   (/admin)                    │  │ declare(strict_types=1) everywhere │  │
                               │  │                                    │  │
                               │  │ Global middleware                  │  │
                               │  │  TrustProxies(at:'*') →            │  │
                               │  │  SecurityHeaders (CSP nonce, HSTS…)│  │
                               │  │                                    │  │
                               │  │ ┌──────────── HTTP layer ────────┐ │  │
                               │  │ │ web group (session, CSRF)      │ │  │
                               │  │ │  GET  /           Portfolio    │ │  │
                               │  │ │  GET  /cv/download CvDownload  │ │  │
                               │  │ │  POST /contact    Contact (NJS)│ │  │
                               │  │ │  POST /livewire/update         │ │  │
                               │  │ │       └ Livewire\ContactForm   │ │  │
                               │  │ │  /admin/*  Filament 5 Panel    │ │  │
                               │  │ │       (Livewire 4, auth)       │ │  │
                               │  │ │ stateless (no session/cookies) │ │  │
                               │  │ │  GET  /healthz  HealthCheck    │ │  │
                               │  │ └──────────────┬─────────────────┘ │  │
                               │  │ ┌──────── Domain / Services ─────┐ │  │
                               │  │ │ PortfolioContent (read model)  │ │  │
                               │  │ │ ActiveCvResolver (CV fallback) │ │  │
                               │  │ │ SubmitContactMessage (action)  │ │  │
                               │  │ │ Eloquent models                │ │  │
                               │  │ │  Model::shouldBeStrict(!prod)  │ │  │
                               │  │ │  DB::prohibitDestructive(prod) │ │  │
                               │  │ └───────┬───────────────┬────────┘ │  │
                               │  └─────────┼───────────────┼──────────┘  │
                               │            ▼               ▼             │
                               │  ┌────────────────┐ ┌──────────────────┐ │
                               │  │ SQLite         │ │ Filesystem       │ │
                               │  │ database/      │ │ storage/app/     │ │
                               │  │ database.sqlite│ │  private/cv/*.pdf│ │
                               │  │ (app tables,   │ │  public/avatars  │ │
                               │  │ sessions,cache,│ │  public/projects │ │
                               │  │ rate limits)   │ │ assets/Zamzam_   │ │
                               │  └────────────────┘ │  Mohammed_CV.pdf │ │
                               │   ephemeral on free │  (bundled, RO    │ │
                               │   tier → rebuilt by │  fallback)       │ │
                               │   entrypoint seed   └──────────────────┘ │
                               │                                          │
                               │  docker/entrypoint.sh (every start):     │
                               │  dirs → sqlite touch → storage:link →    │
                               │  migrate --force → db:seed --force →     │
                               │  model:prune → optimize → supervisord    │
                               └──────────────────────────────────────────┘
```

### 3.1.2 Layer Responsibilities

| Layer | Components | Rules |
|---|---|---|
| **Edge** | Render TLS termination, Nginx | HTTPS only; static asset caching; body size limit 8 MB. |
| **HTTP** | Controllers (thin, invokable where possible), Blade + Tailwind CSS views, Livewire `ContactForm`, Filament 5 panel | No business logic in controllers or views; validation via shared rule class. |
| **Domain / Services** | `PortfolioContent`, `ActiveCvResolver`, `SubmitContactMessage`, `PhoneNumber` value helper | `declare(strict_types=1);`, `final` classes, constructor injection, typed returns. |
| **Persistence** | Eloquent models, migrations, seeders | Strict mode outside production; explicit `$fillable`; `$casts` for JSON/bool/datetime. |
| **Storage** | `local` (private) and `public` disks; bundled CV under `base_path('assets')` | Bundled CV is read-only and never deleted by the app. |

### 3.1.3 Key Request Flows

**A. Public page (`GET /`)**
`TrustProxies → SecurityHeaders (nonce) → web group → PortfolioController → PortfolioContent::load() → Blade view (sections conditionally rendered) → HTML with CSP + security headers`.

**B. Contact submission (Livewire path; the non-JS path is the same from the action onward)**

```mermaid
sequenceDiagram
    participant V as Visitor
    participant LW as Livewire ContactForm
    participant A as SubmitContactMessage
    participant RL as RateLimiter (cache)
    participant DB as SQLite
    V->>LW: submit (name, email, subject, message, honeypot)
    LW->>A: handle(data, ip)
    A->>RL: tooManyAttempts("contact:{sha1(ip)}", 3)?
    alt limit reached
        A-->>LW: throw ContactRateLimitExceeded(availableIn)
        LW-->>V: role=alert "Try again in N minutes"
    else honeypot filled
        A->>RL: hit(key, 600s)
        A-->>LW: Result::Discarded (no DB write)
        LW-->>V: role=status success (identical to real success)
    else validation fails
        A-->>LW: ValidationException (no hit)
        LW-->>V: inline field errors, input preserved
    else valid
        A->>RL: hit(key, 600s)
        A->>DB: INSERT contact_messages (read_at NULL)
        A-->>LW: Result::Stored
        LW-->>V: role=status success, form reset
    end
```

**C. CV download (`GET /cv/download`)**
`CvDownloadController → ActiveCvResolver::resolve()`. If `profiles.cv_path` is set **and** `Storage::disk('local')->exists(cv_path)`, it returns that file. Otherwise it returns `base_path('assets/Zamzam_Mohammed_CV.pdf')`. The response is a `BinaryFileResponse` (attachment).

**D. Healthcheck (`GET /healthz`)**
Registered outside the `web` group, so there is no session, no cookies and no CSRF. Flow: `HealthCheckController → DB::select('select 1')` → 200 JSON, or 503 JSON on `Throwable`.

---

## 3.2 Database Schema & Eloquent Models (SQLite)

### 3.2.1 Conventions

- SQLite 3 file at `database/database.sqlite` (`DB_DATABASE` absolute path in production); `DB_FOREIGN_KEYS=true`.
- All tables include `id` (`INTEGER PRIMARY KEY AUTOINCREMENT`, via `$table->id()`) and `created_at` / `updated_at` (nullable `datetime`, via `$table->timestamps()`) unless stated otherwise.
- JSON columns are stored as `TEXT` in SQLite and cast to `array` in Eloquent. Defaults are set in the model (`$attributes`) rather than as DB defaults.
- Booleans are stored as `INTEGER` 0/1 and cast to `bool`.
- Every model: `declare(strict_types=1);`, `final class`, explicit `$fillable`, `casts()` method, and `HasFactory` for tests.

```mermaid
erDiagram
    users {
        int id PK
        string name
        string email UK
        datetime email_verified_at
        string password
        string remember_token
    }
    profiles {
        int id PK
        string full_name
        string headline
        string hero_tagline
        text hero_lead
        text about_summary
        string location
        string email
        string phone
        json interests
        string avatar_path
        string cv_path
        string cv_original_name
        datetime cv_uploaded_at
    }
    skills {
        int id PK
        string category
        string name
        int sort_order
        bool is_visible
    }
    experiences {
        int id PK
        string title
        string organisation
        string period_label
        json duties
        int sort_order
        bool is_visible
    }
    education {
        int id PK
        string qualification
        string institution
        string period_label
        int sort_order
    }
    projects {
        int id PK
        string title
        text description
        json tags
        string url
        string image_path
        int sort_order
        bool is_published
    }
    referees {
        int id PK
        string name
        string position
        string private_email
        int sort_order
        bool is_public
    }
    contact_messages {
        int id PK
        string name
        string email
        string subject
        text message
        datetime read_at
    }
```

*(v1.0 tables are independent: single-owner content needs no foreign keys.)*

### 3.2.2 Table Definitions

#### `users` (Laravel default, unchanged)

| Column | Blueprint | Null | Default | Constraints |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| name | `string('name')` | no | — | — |
| email | `string('email')` | no | — | **UNIQUE**; stored lower-case (DD-11) |
| email_verified_at | `timestamp()` | yes | NULL | unused in v1.0 |
| password | `string('password')` | no | — | bcrypt hash (`'hashed'` cast) |
| remember_token | `rememberToken()` | yes | NULL | — |
| created_at / updated_at | `timestamps()` | yes | NULL | — |

Framework tables kept from the Laravel 13 skeleton: `password_reset_tokens` (unused; reset disabled), `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

#### `profiles` (singleton)

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK; app treats row 1 as the only profile |
| full_name | `string('full_name', 100)` | no | — | Hero `<h1>` |
| headline | `string('headline', 150)` | no | — | Professional title |
| hero_tagline | `string('hero_tagline', 200)` | no | — | Hero sub-headline |
| hero_lead | `text('hero_lead')` | no | — | Hero lead paragraph (validated ≤ 600 chars) |
| about_summary | `text('about_summary')` | no | — | Professional Profile (validated ≤ 3,000 chars; paragraphs split on blank lines) |
| location | `string('location', 100)` | no | — | — |
| email | `string('email')` | no | — | Public contact email |
| phone | `string('phone', 30)` | no | — | Display format `0746 666 074`; `tel:` link derived as E.164 `+254746666074` by `PhoneNumber::toE164()` |
| interests | `json('interests')` | no | model: `[]` | Ordered array of strings |
| avatar_path | `string('avatar_path')` | yes | NULL | `public` disk path; NULL → `ZM` monogram |
| cv_path | `string('cv_path')` | yes | NULL | `local` (private) disk path; NULL or missing file → bundled CV |
| cv_original_name | `string('cv_original_name')` | yes | NULL | Shown in admin only |
| cv_uploaded_at | `timestamp('cv_uploaded_at')` | yes | NULL | Set when `cv_path` changes |
| created_at / updated_at | `timestamps()` | yes | NULL | — |

**Model `Profile`:** `casts: interests → array, cv_uploaded_at → immutable_datetime`. `static current(): self` returns `static::query()->orderBy('id')->firstOrFail()`. Accessors: `avatarUrl(): ?string`, `telHref(): string`, `aboutParagraphs(): array`, `hasUploadedCv(): bool`.

#### `skills`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| category | `string('category', 50)` | no | — | Backed enum `SkillCategory`: `hardware_software`, `networking_surveillance`, `data_information_systems` |
| name | `string('name', 150)` | no | — | — |
| sort_order | `unsignedInteger('sort_order')` | no | `0` | — |
| is_visible | `boolean('is_visible')` | no | `true` | — |
| timestamps | `timestamps()` | yes | NULL | — |
| | | | | **UNIQUE** (`category`, `name`); **INDEX** (`category`, `sort_order`) |

**Model `Skill`:** `casts: category → SkillCategory, is_visible → bool`. Scope `visible()` and `ordered()`. `SkillCategory` enum provides `label()` and `order()`, and implements Filament `HasLabel`.

| Enum case | Value | Label | Display order |
|---|---|---|---|
| `HardwareSoftware` | `hardware_software` | Hardware & Software Support | 1 |
| `NetworkingSurveillance` | `networking_surveillance` | Networking & Surveillance | 2 |
| `DataInformationSystems` | `data_information_systems` | Data & Information Systems | 3 |

#### `experiences`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| title | `string('title', 150)` | no | — | e.g., "ICT Practical Attachment" |
| organisation | `string('organisation', 150)` | yes | NULL | Omitted from render when NULL (OD-3 default) |
| period_label | `string('period_label', 60)` | yes | NULL | Omitted from render when NULL |
| duties | `json('duties')` | no | model: `[]` | Ordered array of strings (1–15 items, each ≤ 200 chars) |
| sort_order | `unsignedInteger('sort_order')` | no | `0` | **INDEX** |
| is_visible | `boolean('is_visible')` | no | `true` | — |
| timestamps | `timestamps()` | yes | NULL | — |

#### `education`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| qualification | `string('qualification', 200)` | no | — | — |
| institution | `string('institution', 200)` | yes | NULL | Omitted when NULL (OD-4 default) |
| period_label | `string('period_label', 60)` | no | — | e.g., `2024 – Present`, `Completed 2021` |
| sort_order | `unsignedInteger('sort_order')` | no | `0` | **INDEX**; 1 = newest |
| timestamps | `timestamps()` | yes | NULL | — |

**Model `Education`:** `protected $table = 'education';` (set explicitly rather than relying on the pluralizer).

#### `projects`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| title | `string('title', 150)` | no | — | — |
| description | `text('description')` | no | — | Validated ≤ 500 chars |
| tags | `json('tags')` | no | model: `[]` | Array of strings (≤ 8 tags, each ≤ 30 chars) |
| url | `string('url', 2048)` | yes | NULL | Validated `url:http,https` |
| image_path | `string('image_path')` | yes | NULL | `public` disk; NULL → monogram |
| sort_order | `unsignedInteger('sort_order')` | no | `0` | — |
| is_published | `boolean('is_published')` | no | `false` | — |
| timestamps | `timestamps()` | yes | NULL | — |
| | | | | **INDEX** (`is_published`, `sort_order`) |

#### `referees`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| name | `string('name', 100)` | no | — | Public |
| position | `string('position', 150)` | no | — | Public title/organisation |
| private_email | `string('private_email')` | yes | NULL | **Admin-only. Never seeded. In `$hidden`.** |
| sort_order | `unsignedInteger('sort_order')` | no | `0` | — |
| is_public | `boolean('is_public')` | no | `true` | — |
| timestamps | `timestamps()` | yes | NULL | — |
| | | | | **INDEX** (`is_public`, `sort_order`) |

> [!IMPORTANT]
> **No phone-number column exists on `referees` in v1.0.** Referee phone numbers are never stored, seeded, or exposed on any public route.

**Model `Referee`:** `$hidden = ['private_email']`. The public listing uses `scopePublicListing()` = `where('is_public', true)->orderBy('sort_order')->select(['id', 'name', 'position'])`, so private columns are **never loaded** on public routes (strict mode would throw if a view tried to read them).

#### `contact_messages`

| Column | Blueprint | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | `id()` | no | auto | PK |
| name | `string('name', 100)` | no | — | — |
| email | `string('email')` | no | — | — |
| subject | `string('subject', 150)` | yes | NULL | — |
| message | `text('message')` | no | — | ≤ 5,000 chars |
| read_at | `timestamp('read_at')` | yes | NULL | NULL = unread; **INDEX** |
| created_at / updated_at | `timestamps()` | yes | NULL | **INDEX** on `created_at` (prune + sort) |

> [!IMPORTANT]
> **No `ip_address`, `user_agent` or any other tracking column exists** (NFR-14). A schema test checks the exact column list.

**Model `ContactMessage`:** `use MassPrunable;`

```php
public function prunable(): Builder
{
    return static::query()->where('created_at', '<=', now()->subMonths(12)); // OD-8
}
```

Helpers: `markAsRead(): void`, `markAsUnread(): void`, `isRead(): bool`; scopes `unread()` and `latestFirst()`.

### 3.2.3 Idempotent Seeding Strategy

```text
DatabaseSeeder::run()
 ├─ AdminUserSeeder      (singleton · firstOrCreate by lower(email))
 ├─ ProfileSeeder        (singleton · firstOrCreate by id = 1)
 ├─ SkillSeeder          (collection · only if skills table is empty)
 ├─ ExperienceSeeder     (collection · only if experiences table is empty)
 ├─ EducationSeeder      (collection · only if education table is empty)
 └─ RefereeSeeder        (collection · only if referees table is empty; names/positions ONLY)
   (no ProjectSeeder: OD-2 default = 0 projects)
```

**`AdminUserSeeder`** reads from `config/portfolio.php` (never `env()` directly, so it keeps working with `config:cache`):

```php
// config/portfolio.php
'admin' => [
    'name'     => env('ADMIN_NAME', 'Zamzam Mohammed'),
    'email'    => strtolower((string) env('ADMIN_EMAIL', 'Zamzammoha100@gmail.com')),
    'password' => env('ADMIN_PASSWORD'),
],
'cv' => [
    'default_path'      => base_path('assets/Zamzam_Mohammed_CV.pdf'),
    'download_filename' => 'Zamzam_Mohammed_CV.pdf',
],
```

| Situation | Behaviour |
|---|---|
| User with admin email **exists** | Do nothing. Name and password are **not** overwritten, so admin edits are kept. |
| User missing, `ADMIN_PASSWORD` set | Create user with hashed password. |
| User missing, password unset, **production** | Skip creation and `Log::warning('ADMIN_PASSWORD not set; admin user not created.')`. No default credentials (NFR-15). |
| User missing, password unset, **local/testing** | Create with a random 20-char password and print it once to the console. |

**Default seed content** (Plan §5; all approved defaults):

| Seeder | Records |
|---|---|
| Profile | full_name `Zamzam Mohammed`; headline `ICT Professional \| Computer Hardware, Software & Network Support`; hero_tagline / hero_lead / about_summary = **OD-5 copy (§3.5.6)**; location `Mombasa, Kenya`; email `Zamzammoha100@gmail.com`; phone `0746 666 074`; interests = [`Online research & emerging technology trends`, `Web design and development`, `Problem-solving and continuous reading`]; avatar_path NULL; cv_path NULL |
| Skills (9) | **hardware_software:** Computer repair & hardware maintenance · Software installation & troubleshooting · System diagnostics & restoration. **networking_surveillance:** Networking fundamentals & system support · Connectivity diagnostics & maintenance · CCTV installation, maintenance & support. **data_information_systems:** SHA (Social Health Authority) system software operation · Data entry & records management · Confidential information handling |
| Experience (1) | title `ICT Practical Attachment`; organisation NULL; period_label NULL; duties = [`Hardware and software troubleshooting and system restoration`, `Network diagnostics and information systems maintenance`, `CCTV installation and uptime support`, `SHA (Social Health Authority) records management`, `Confidential data handling`] |
| Education (3) | 1 · Diploma in Information Communication Technology — Kenya Coast National Polytechnic — `2024 – Present`; 2 · Kenya Certificate of Secondary Education (KCSE) — NULL — `Completed 2021`; 3 · Kenya Certificate of Primary Education (KCPE) — NULL — `Completed 2017` |
| Referees (2) | 1 · Muniir Abubakar — `IT Manager` — public; 2 · Thomas Kombo — `Kenya Coast National Polytechnic` — public. **private_email not set; no phone-number column exists in v1.0.** |

Seeders wrap writes in `DB::transaction()`. Running `db:seed --force` repeatedly causes **no errors and no duplicates** (tested; NFR-21).

---

## 3.3 Route Map, Controllers & Livewire Components

### 3.3.1 Route Table

| Method | URI | Name | Handler | Middleware stack (in order) | Response |
|---|---|---|---|---|---|
| GET | `/` | `home` | `PortfolioController` (invokable) | global → `web` | 200 HTML |
| GET | `/cv` | `cv` | `Route::permanentRedirect('/cv', '/cv/download')` | global → `web` | 301 |
| GET | `/cv/download` | `cv.download` | `CvDownloadController` (invokable) | global → `web` → `throttle:cv-download` (30/min/IP) | 200 PDF attachment |
| POST | `/contact` | `contact.store` | `ContactController@store` (non-JS fallback) | global → `web` (CSRF) → `throttle:contact-flood` (20/min/IP coarse guard) | 303 redirect `/#contact` + flash, or **429** HTML |
| POST | `/livewire-{hash}/update` | — | Livewire 4 (`ContactForm`, Filament) | global → `web` | Livewire JSON |
| GET | `/healthz` | `healthz` | `HealthCheckController` (invokable) | global **only** (no session, cookies or CSRF) | 200 / 503 JSON |
| * | `/admin`, `/admin/*` | `filament.admin.*` | Filament 5 panel | global → Filament panel stack (`EncryptCookies`, `StartSession`, `AuthenticateSession`, `VerifyCsrfToken`, `SubstituteBindings`, `DisableBladeIconComponents`, `DispatchServingFilamentEvent`) → `Authenticate` | HTML / Livewire |
| * | (fallback) | — | `errors/404` view | global → `web` | 404 HTML |

**`bootstrap/app.php` (design):**

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            Route::get('/healthz', HealthCheckController::class)->name('healthz'); // outside "web"
        },
    ) // default "health: '/up'" removed; /healthz replaces it
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'company_website']);
    })->create();
```

### 3.3.2 Rate Limiters (`AppServiceProvider::boot`)

| Limiter | Rule | Key | Applies to |
|---|---|---|---|
| `cv-download` | `Limit::perMinute(30)` | IP | `GET /cv/download` |
| `contact-flood` | `Limit::perMinute(20)` | IP | `POST /contact` (coarse guard against floods of invalid posts) |
| **Contact quota** (in `SubmitContactMessage`) | **3 per 600 s** via `RateLimiter::tooManyAttempts()` / `hit()` | `contact:` + `sha1(ip)` | Livewire + non-JS paths (FR-15). Counts accepted + honeypot submissions only. |
| Admin login | Filament built-in: **5 attempts / 60 s** | email + IP | `/admin/login` (NFR-12) |

The cache store for rate limits is `database` (SQLite) in production and `array` in tests.

### 3.3.3 Controllers & Services

| Class | Responsibility | Key details |
|---|---|---|
| `Http\Controllers\PortfolioController` | Render `/` | `__invoke(PortfolioContent $content): View` → `view('portfolio.index', $content->load())`. |
| `Services\PortfolioContent` | Read model for the public page | Returns readonly DTO `PortfolioData { Profile $profile; Collection $skillsByCategory; Collection $experiences; Collection $education; Collection $projects; Collection $referees; array $interests; array $sections }`. `$sections` lists the rendered section IDs (drives nav + hidden sections for FR-01/07/08/09). |
| `Http\Controllers\CvDownloadController` | Serve active CV | `ActiveCvResolver::resolve()` → `response()->download($absPath, 'Zamzam_Mohammed_CV.pdf', [...])`. |
| `Services\ActiveCvResolver` | CV fallback logic | Returns readonly `ActiveCv { string $absolutePath; bool $isUploaded; ?CarbonImmutable $uploadedAt }`. Never throws if the bundled file exists; throws a fatal error at boot (logged) only if the bundled file is missing (build defect). |
| `Http\Controllers\ContactController` | Non-JS contact fallback | `store(Request $request, SubmitContactMessage $action)` delegates directly to `$action->handle($request->all(), (string) $request->ip())` so rate-limit and honeypot checks run **before** validation on both paths. Success → `redirect()->to(route('home').'#contact')->with('contact_status', 'sent')` (303). `ValidationException` → `302` back with errors and old input (excluding honeypot). `ContactRateLimitExceeded` → `response()->view('errors.429', ['retryMinutes' => …], 429)` with a `Retry-After` header. |
| `Actions\Contact\SubmitContactMessage` | Single source of contact logic | `handle(array $input, string $ip): ContactResult` (enum `Stored` / `Discarded`). Order: rate-limit check → honeypot → validate → hit + persist. Throws `ContactRateLimitExceeded` or `ValidationException`. |
| `Support\ContactMessageRules` | Shared rules | `name: required,string,min:2,max:100` · `email: required,string,email:rfc,max:255` · `subject: nullable,string,max:150` · `message: required,string,min:10,max:5000` · `company_website: nullable` (honeypot; checked before validation). Inputs trimmed by Laravel's `TrimStrings`. |
| `Http\Controllers\HealthCheckController` | Liveness/readiness | See §3.3.5. |
| `Http\Middleware\SecurityHeaders` | OWASP headers + CSP nonce | See §3.6.1. |

### 3.3.4 Livewire Components

| Component | Class / View | Public properties | Actions | Behaviour |
|---|---|---|---|---|
| **`ContactForm`** | `App\Livewire\ContactForm` / `resources/views/livewire/contact-form.blade.php` (class-based component, supported in Livewire 4) | `string $name = ''`, `string $email = ''`, `string $subject = ''`, `string $message = ''`, `string $company_website = ''` (honeypot), `?string $status = null` (`sent` / `limited`), `int $retryMinutes = 0` | `submit(SubmitContactMessage $action): void` | Form tag includes `action="{{ route('contact.store') }}" method="POST"` + `@csrf`, so it still works without JS. `wire:submit="submit"` overrides it when JS is available. On `Stored`/`Discarded` → `reset([...fields])`, `$status = 'sent'`. On a rate limit → `$status = 'limited'`. Validation errors map to `$errors`. Live regions: `<div role="status" aria-live="polite">` and `<div role="alert">`. `wire:loading` disables the submit button and shows "Sending…". |

No other Livewire components on the public page: the theme toggle and nav drawer use small vanilla JS modules (§3.5.4) so the UI does not depend on Livewire hydration.

### 3.3.5 Response Formats

**`GET /healthz`**

```http
HTTP/1.1 200 OK
Content-Type: application/json
Cache-Control: no-store
(+ security headers; no Set-Cookie)

{"status":"ok","database":"ok","timestamp":"2026-11-28T08:45:00+03:00"}
```

On database failure: `HTTP/1.1 503 Service Unavailable` with `{"status":"error","database":"error","timestamp":"…"}`. The exception is logged to stderr and never included in the body.

**`GET /cv/download`**

```http
HTTP/1.1 200 OK
Content-Type: application/pdf
Content-Disposition: attachment; filename=Zamzam_Mohammed_CV.pdf
Cache-Control: no-cache, private
X-Content-Type-Options: nosniff
Content-Length: 50167          (bundled default)
```

**`POST /contact` (non-JS)**: `303 See Other` → `/#contact` with a session flash. Validation failure → `302` back with errors and old input. Rate-limited → `429` with `Retry-After: <seconds>` and the themed `errors/429` page.

---

## 3.4 FilamentPHP 5 Admin Panel Design (`/admin`)

### 3.4.1 Panel Configuration (`App\Providers\Filament\AdminPanelProvider`)

| Setting | Value |
|---|---|
| ID / path | `admin` / `/admin` |
| Default | `->default()` |
| Auth | `->login(App\Filament\Pages\Auth\Login::class)` (lower-cases email, DD-11) · `->profile(isSimple: false)` (change name/email/password; password rule = `Password::defaults()`) |
| **Disabled** | **No `->registration()`, no `->passwordReset()`, no `->emailVerification()`** → those routes do not exist (404). |
| Access gate | `User implements FilamentUser`; `canAccessPanel(Panel $panel): bool` → `strtolower($this->email) === config('portfolio.admin.email')` |
| Branding | `->brandName('Zamzam Mohammed · Admin')`, `->favicon(asset('favicon.svg'))` (ZM monogram SVG), `->brandLogoHeight('2rem')` |
| Colours | `->colors(['primary' => Color::Teal, 'gray' => Color::Slate, 'danger' => Color::Red, 'success' => Color::Emerald, 'warning' => Color::Amber, 'info' => Color::Sky])` |
| Theme | `->darkMode(true)` (follows OS, user-toggleable); default Filament theme (no custom theme build in v1.0) |
| Layout | `->sidebarCollapsibleOnDesktop()`, `->maxContentWidth(Width::SevenExtraLarge)` |
| Navigation groups | `Inbox` (icon `heroicon-o-inbox`), `Portfolio Content` (icon `heroicon-o-rectangle-stack`) |
| Extra links | User-menu item "View public site" → `/` (new tab) |
| SEO | Panel render hook adds `<meta name="robots" content="noindex, nofollow">` (FR-29) |
| Uploads | Livewire temporary upload rules set to `['required', 'file', 'max:5120']`; final rules per field |

### 3.4.2 Navigation Structure

```text
Dashboard
Inbox
  └─ Contact Messages            [badge: unread count, warning colour]
Portfolio Content
  ├─ Profile & CV Settings       (custom page, singleton)
  ├─ Skills
  ├─ Experience
  ├─ Education
  ├─ Projects
  └─ Referees
```

### 3.4.3 Dashboard Widgets

| Widget | Type | Content |
|---|---|---|
| `AccountWidget` | Filament built-in | Greeting + logout |
| `PortfolioStatsOverview` | `StatsOverviewWidget` | **Unread Messages** (count; colour warning if > 0; links to inbox filtered by unread) · **Messages (last 30 days)** · **Published Projects** (`n` published / `m` total) · **Visible Skills** (`n` across 3 categories) · **Active CV** ("Uploaded · 28 Nov 2026" or "Bundled default") |
| `LatestContactMessages` | `TableWidget` (full width) | 5 most recent messages: read icon, name, subject, received (relative); row click opens the view modal |

### 3.4.4 Page & Resource Blueprints

Resources follow the Filament 4/5 domain folder layout (`Resources/{Plural}/{Model}Resource.php`, `Schemas/*Form.php`, `Tables/*Table.php`, `Pages/*`). Skills, Education and Referees are **simple (modal) resources** (`Manage*` page). Experience and Projects use full create/edit pages for their longer forms.

#### A. Profile & CV Settings — `App\Filament\Pages\ManageProfile` (custom page, `Profile::current()`)

| Section | Fields (component · rules) |
|---|---|
| **Identity** | `full_name` TextInput · required, max 100 · `headline` TextInput · required, max 150 |
| **Hero** | `hero_tagline` TextInput · required, max 200 · `hero_lead` Textarea (rows 3) · required, max 600, character counter |
| **Professional Profile** | `about_summary` Textarea (rows 8) · required, max 3000 · helper: "Separate paragraphs with a blank line." |
| **Contact (public)** | `location` TextInput · required, max 100 · `email` TextInput email · required · `phone` TextInput tel · required, regex `^(\+254\s?\|0)\d{3}\s?\d{3}\s?\d{3}$` |
| **Interests** | `interests` TagsInput · reorderable, max 10 items, each ≤ 80 chars |
| **Profile Photo** | `avatar_path` FileUpload · `image()`, disk `public`, directory `avatars`, `acceptedFileTypes(['image/jpeg','image/png','image/webp'])`, `maxSize(2048)`, `imageEditor()`, `imageCropAspectRatio('1:1')`, removable · helper: "Leave empty to show the ZM monogram." |
| **Curriculum Vitae** | Read-only `TextEntry` "Active CV": *Uploaded — {cv_original_name}, {cv_uploaded_at}* or *Bundled default (Zamzam_Mohammed_CV.pdf)* · `cv_path` FileUpload · disk `local`, directory `cv`, `visibility('private')`, `acceptedFileTypes(['application/pdf'])`, `maxSize(5120)`, `storeFileNamesIn('cv_original_name')` |

**Header actions:** `Save` (primary) · `Download active CV` (link to `/cv/download`, new tab) · **`Revert to bundled CV`** (danger, `requiresConfirmation()`, deletes the uploaded file from the `local` disk and nulls `cv_path` / `cv_original_name` / `cv_uploaded_at`; hidden when no upload).

**Save hook:** if `cv_path` changed, set `cv_uploaded_at = now()` and delete the previous file. If `avatar_path` changed, delete the previous image. Success notification: "Profile updated."

No create or delete for Profile (FR-20).

#### B. Skills — `SkillResource` (simple)

| Area | Design |
|---|---|
| Nav | Group *Portfolio Content*, icon `heroicon-o-wrench-screwdriver`, sort 2 |
| Form | `category` Select (enum options, required, native) · `name` TextInput (required, max 150, `unique` scoped to category, ignoring current record) · `is_visible` Toggle (default on) |
| Table | `->reorderable('sort_order')`, default sort `sort_order`; columns: `name` (searchable), `category` (badge, enum label), `is_visible` ToggleColumn, `updated_at` (since, toggleable hidden) |
| Filters | SelectFilter `category` · TernaryFilter `is_visible` |
| Actions | Edit (modal) · Delete (confirm) · Bulk: Delete, Show, Hide |

#### C. Experience — `ExperienceResource`

| Area | Design |
|---|---|
| Nav | icon `heroicon-o-briefcase`, sort 3 |
| Form | `title` (required, max 150) · `organisation` (nullable, max 150) · `period_label` (nullable, max 60, placeholder "e.g. Jan 2025 – Apr 2025") · `duties` **Repeater `->simple(TextInput::make('duty')->required()->maxLength(200))`**, reorderable, min 1, max 15, item label "Duty" · `is_visible` Toggle |
| Table | reorderable; columns: `title`, `organisation` (placeholder "—"), `period_label`, duties count, `is_visible` ToggleColumn |
| Actions | Edit · Delete (confirm) · Bulk delete |

#### D. Education — `EducationResource` (simple)

| Area | Design |
|---|---|
| Nav | icon `heroicon-o-academic-cap`, sort 4, label "Education" (plural "Education") |
| Form | `qualification` (required, max 200) · `institution` (nullable, max 200) · `period_label` (required, max 60) |
| Table | reorderable (`sort_order`, 1 = newest); columns: qualification, institution, period_label |
| Actions | Edit (modal) · Delete (confirm) · Bulk delete |

#### E. Projects — `ProjectResource`

| Area | Design |
|---|---|
| Nav | icon `heroicon-o-squares-2x2`, sort 5; badge = published count (gray) |
| Form | `title` (required, max 150) · `description` Textarea (required, max 500, counter) · `tags` TagsInput (max 8, each ≤ 30) · `url` TextInput `url()` (nullable, `http/https` only, max 2048) · `image_path` FileUpload (`image()`, disk `public`, dir `projects`, JPG/PNG/WebP, ≤ 2 MB, `imageCropAspectRatio('16:9')`) · `is_published` Toggle (default **off**) with helper "The Projects section appears on the public site only when at least one project is published." |
| Table | reorderable; ImageColumn (`defaultImageUrl` = monogram SVG), `title`, `tags` (badges), `is_published` ToggleColumn, `updated_at` |
| Filters | TernaryFilter `is_published` |
| Actions | Edit · Delete (confirm; deletes image file) · Bulk: Publish, Unpublish, Delete |
| Empty state | Heading "No projects yet" · description "Add your first project; it stays hidden until published." · Create action |

#### F. Referees — `RefereeResource` (simple)

| Area | Design |
|---|---|
| Nav | icon `heroicon-o-user-group`, sort 6 |
| Form | Section **Public details**: `name` (required, max 100), `position` (required, max 150, label "Title / Organisation"), `is_public` Toggle (default on, helper "Only the name and title are ever shown publicly"). Section **Private contact (admin only, never shown on the public site)**: `private_email` email (nullable, helper "Referee phone numbers are intentionally omitted in v1.0.") |
| Table | reorderable; columns: `name`, `position`, `is_public` ToggleColumn. Private fields are **not** shown in the table. |
| Actions | Edit (modal) · Delete (confirm) |

#### G. Contact Messages — `ContactMessageResource`

| Area | Design |
|---|---|
| Nav | Group *Inbox*, icon `heroicon-o-envelope`, sort 1; **badge** = `ContactMessage::unread()->count()`, colour `warning`, tooltip "Unread messages"; hidden when 0 |
| Capabilities | `canCreate(): false`; no edit page; pages: `ListContactMessages` only |
| Table | default sort `created_at desc`; columns: `read_at` IconColumn (`heroicon-s-envelope` unread / `heroicon-o-envelope-open` read; unread rows **bold**), `name` (searchable), `email` (searchable, copyable), `subject` (searchable, limit 50, placeholder "(no subject)"), `created_at` (`since()`, tooltip full date) |
| Filters | TernaryFilter **Read status** (`read_at` nullable: Read / Unread / All) |
| Record actions | **View** (`ViewAction` **slide-over modal** with infolist: name, email (`mailto:` link), subject, message (preserved line breaks), received at; `mountUsing` → `markAsRead()`) · **Mark as unread / Mark as read** (toggle action) · **Reply by email** (url action `mailto:{email}?subject=Re: {subject}`) · **Delete** (`requiresConfirmation()`) |
| Bulk actions | Mark as read · Mark as unread · **Delete** (`requiresConfirmation()`, "Delete selected messages permanently?") |
| Empty state | "No messages yet" · "Messages from the contact form on your portfolio appear here." |
| Retention hint | Table description: "Messages are deleted automatically after 12 months (KDPA retention policy)." |

> [!NOTE]
> **Confirmed:** public registration, password reset and email verification are **disabled** (not registered on the panel). `/admin/register` and `/admin/password-reset/*` return 404, and FR-19 tests check this.

---

## 3.5 Visual Design System & Responsive Wireframes

### 3.5.1 Design Principles

Clean, calm, technical: a **slate** neutral base with a **teal** accent ("network/connectivity" feel). Mobile-first, content-first, no decorative images, fast.

### 3.5.2 Colour Tokens (Tailwind CSS v4 `@theme` + CSS variables)

Dark mode is class-based: `@custom-variant dark (&:where(.dark, .dark *));`. Tokens are CSS custom properties switched under `.dark`.

| Semantic token | Usage | Light | Dark |
|---|---|---|---|
| `--color-bg` | Page background | `#FFFFFF` (white) | `#020617` (slate-950) |
| `--color-surface` | Alternating section bg | `#F8FAFC` (slate-50) | `#0F172A` (slate-900) |
| `--color-surface-raised` | Cards, drawer, inputs | `#FFFFFF` | `#1E293B` (slate-800) |
| `--color-border` | Card/input borders, dividers | `#E2E8F0` (slate-200) | `#334155` (slate-700) |
| `--color-text` | Body & headings | `#0F172A` (slate-900) | `#F8FAFC` (slate-50) |
| `--color-text-muted` | Secondary text, meta | `#475569` (slate-600) | `#94A3B8` (slate-400) |
| `--color-primary` | Links, primary buttons, accents | `#0F766E` (teal-700) | `#2DD4BF` (teal-400) |
| `--color-primary-hover` | Hover/active | `#115E59` (teal-800) | `#5EEAD4` (teal-300) |
| `--color-on-primary` | Text on primary buttons | `#FFFFFF` | `#020617` (slate-950) |
| `--color-primary-subtle` | Chips/badges bg, timeline dots halo | `#F0FDFA` (teal-50) | `#134E4A` (teal-900) |
| `--color-focus` | Focus ring | `#0D9488` (teal-600) | `#5EEAD4` (teal-300) |
| `--color-success` | Form success text/icon | `#15803D` (green-700) | `#4ADE80` (green-400) |
| `--color-danger` | Form errors | `#B91C1C` (red-700) | `#F87171` (red-400) |
| Monogram gradient | `ZM` avatar/project fallback | `#0F766E → #1E293B` with white text | `#2DD4BF → #0F766E` with slate-950 text |

**Contrast check (computed WCAG 2.1 ratios, to be re-verified with axe in Phase 5):**

| Pair | Ratio | Requirement | Result |
|---|---|---|---|
| Light: text `#0F172A` on `#FFFFFF` | ≈ 17.9 : 1 | 4.5 | ✅ |
| Light: muted `#475569` on `#F8FAFC` | ≈ 7.3 : 1 | 4.5 | ✅ |
| Light: primary link `#0F766E` on `#FFFFFF` | ≈ 5.5 : 1 | 4.5 | ✅ |
| Light: `#FFFFFF` on primary button `#0F766E` | ≈ 5.5 : 1 | 4.5 | ✅ |
| Light: focus ring `#0D9488` vs `#FFFFFF` | ≈ 3.7 : 1 | 3.0 (UI) | ✅ |
| Light: danger `#B91C1C` on `#FFFFFF` | ≈ 6.5 : 1 | 4.5 | ✅ |
| Dark: text `#F8FAFC` on `#020617` | ≈ 19.3 : 1 | 4.5 | ✅ |
| Dark: muted `#94A3B8` on `#1E293B` (cards) | ≈ 5.7 : 1 | 4.5 | ✅ |
| Dark: primary `#2DD4BF` on `#0F172A` | ≈ 9.6 : 1 | 4.5 | ✅ |
| Dark: `#020617` on primary button `#2DD4BF` | ≈ 10.9 : 1 | 4.5 | ✅ |
| Dark: danger `#F87171` on `#0F172A` | ≈ 6.4 : 1 | 4.5 | ✅ |

### 3.5.3 Typography, Spacing, Shape & Focus

| Aspect | Specification |
|---|---|
| Font | **Inter Variable** (latin subset, self-hosted woff2 ≈ 48 KB, `font-display: swap`, preloaded); fallback `ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`. Monospace accents (tags): `ui-monospace, "Cascadia Code", Menlo, monospace`. |
| Type scale | **Display/H1** `clamp(2.25rem, 5vw + 1rem, 3.5rem)` / 1.1 / 800 · **H2** 1.875rem (mobile 1.5rem) / 1.2 / 700 · **H3** 1.25rem / 1.4 / 600 · **Lead** 1.125rem–1.25rem / 1.7 / 400 · **Body** 1rem / 1.75 / 400 · **Small/meta** 0.875rem / 1.5 / 500 · **Eyebrow** 0.75rem uppercase, tracking 0.12em, 600 |
| Measure | Body text max width `65ch` |
| Spacing rhythm | 4 px base (Tailwind scale). Section padding `py-16` (mobile) / `py-24` (≥ 1024 px). Container `max-w-6xl` (72 rem) with `px-4 sm:px-6 lg:px-8`. Card padding `p-6`. Grid gaps `gap-6` / `gap-8`. Header height 64 px; `scroll-margin-top: 80px` on sections. |
| Shape | Cards `rounded-2xl`, buttons & inputs `rounded-lg`, chips `rounded-full`, monogram `rounded-3xl` (hero) / `rounded-xl` (project) |
| Elevation | Light: `shadow-sm` on cards, `shadow-lg` on drawer. Dark: no shadows; border `--color-border` instead |
| Buttons | Primary: `bg-primary text-on-primary hover:bg-primary-hover` · Secondary: `border border-border text-text hover:border-primary`. Min height 44 px; horizontal padding 20 px. Icons: inline Heroicons SVG (no icon font). |
| **Focus ring** | All interactive elements: `focus-visible:outline-2 focus-visible:outline-offset-[3px] focus-visible:outline-[--color-focus]`; never `outline: none` without a replacement. Skip link visible on focus at top-left. |
| Motion | 150–200 ms colour/transform transitions; drawer slide 200 ms; all disabled under `prefers-reduced-motion: reduce` (`motion-safe:` variants). |

### 3.5.4 Components (Blade)

| Component | File | Notes |
|---|---|---|
| Public layout | `components/layouts/public.blade.php` | `<html lang="en">`; inline nonce'd theme-init script in `<head>` (prevents a flash of the wrong theme); `@vite(['resources/css/app.css','resources/js/app.js'])`; `@livewireStyles` / `@livewireScripts` with nonce; SEO/OG meta |
| Monogram | `components/monogram.blade.php` | Props `size` (`hero`/`card`/`nav`), `label`. Renders `<div role="img" aria-label="Zamzam Mohammed monogram">ZM</div>` with gradient; also exported as `public/favicon.svg` and `public/images/og-monogram.png` (1200×630) |
| Section heading | `components/section-heading.blade.php` | Eyebrow + H2 + optional intro |
| Theme toggle | `components/theme-toggle.blade.php` + `resources/js/theme.js` | Button `aria-pressed`, sun/moon icons, `aria-label="Toggle dark mode"`; stores `localStorage.theme = 'light' \| 'dark'` |
| Nav drawer | `components/nav-drawer.blade.php` + `resources/js/nav-drawer.js` | `<dialog>`-like panel; focus trap; Esc/backdrop/link close; returns focus (FR-18) |
| Chip | `components/chip.blade.php` | Skill/tag pill |
| Timeline item | `components/timeline-item.blade.php` | Used by Experience & Education |

### 3.5.5 Responsive Wireframes

Breakpoints: `sm` 640 · `md` 768 (drawer → inline nav) · `lg` 1024 · `xl` 1280.

#### Desktop (≥ 1280 px)

```text
┌──────────────────────────────────────────────────────────────────────────────────┐
│ [ZM] Zamzam Mohammed    About Skills Experience Education Contact  [☾] [⬇ CV]    │ ← sticky header 64px, blur bg
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ICT PROFESSIONAL · MOMBASA, KENYA                       ┌────────────────────┐  │
│  Zamzam Mohammed                       (H1)              │                    │  │
│  Keeping computers, networks and information             │        Z M         │  │ ← photo OR ZM monogram
│  systems running reliably — in Mombasa and beyond.       │   (gradient card)  │  │   card 320×320, rounded-3xl
│                                                          │                    │  │
│  Lead paragraph (≤ 65ch) …                               └────────────────────┘  │
│                                                          📍 Mombasa, Kenya        │
│  [ ⬇ Download CV ]  [ ✉ Contact Me ]                     🎓 Diploma in ICT (2024–) │
│                                                                                  │
├──────────────────────── surface bg ──────────────────────────────────────────────┤
│  ABOUT · Professional Profile                                                    │
│  ┌──────────────────────────────────────────────┐  ┌──────────────────────────┐  │
│  │ Profile summary paragraphs (65ch)            │  │ Quick facts card         │  │
│  │ …                                            │  │ 📍 Mombasa, Kenya        │  │
│  │ …                                            │  │ ✉ Zamzammoha100@gmail…   │  │
│  └──────────────────────────────────────────────┘  │ ☎ 0746 666 074           │  │
│                                                    └──────────────────────────┘  │
├──────────────────────────────────────────────────────────────────────────────────┤
│  SKILLS · Core Competencies                                                      │
│  ┌────────────────────────┐ ┌────────────────────────┐ ┌────────────────────────┐│
│  │ 🛠 Hardware & Software  │ │ 🌐 Networking &         │ │ 🗂 Data & Information   ││
│  │    Support             │ │    Surveillance        │ │    Systems             ││
│  │ • Computer repair …    │ │ • Networking fund. …   │ │ • SHA system software… ││
│  │ • Software install …   │ │ • Connectivity diag. … │ │ • Data entry & records ││
│  │ • System diagnostics … │ │ • CCTV installation …  │ │ • Confidential info …  ││
│  └────────────────────────┘ └────────────────────────┘ └────────────────────────┘│
├──────────────────────── surface bg ──────────────────────────────────────────────┤
│  EXPERIENCE · Practical Experience                                               │
│   ●── ICT Practical Attachment                       [org · period if provided]  │
│   │   • Hardware and software troubleshooting and system restoration             │
│   │   • Network diagnostics and information systems maintenance                  │
│   │   • CCTV installation and uptime support                                     │
│   │   • SHA (Social Health Authority) records management                         │
│   │   • Confidential data handling                                               │
├──────────────────────────────────────────────────────────────────────────────────┤
│  PROJECTS  (rendered ONLY if ≥ 1 published project; nav link hidden otherwise)   │
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐                              │
│  │ [img or ZM]  │ │ [img or ZM]  │ │ [img or ZM]  │   3-col grid, 16:9 media     │
│  │ Title        │ │ Title        │ │ Title        │                              │
│  │ desc…  #tags │ │ desc…  #tags │ │ desc…  #tags │   [View project ↗]           │
│  └──────────────┘ └──────────────┘ └──────────────┘                              │
├──────────────────────── surface bg ──────────────────────────────────────────────┤
│  EDUCATION                                  │  INTERESTS                         │
│   ●── Diploma in ICT                         │  ┌───────────────────────────────┐│
│   │   Kenya Coast National Polytechnic       │  │ 🔭 Online research & emerging ││
│   │   2024 – Present                         │  │    technology trends          ││
│   ●── KCSE · Completed 2021                  │  │ 💻 Web design & development   ││
│   ●── KCPE · Completed 2017                  │  │ 🧩 Problem-solving & reading  ││
│                    (7/12 cols)               │  └───────────────────────────────┘│
├──────────────────────────────────────────────────────────────────────────────────┤
│  REFEREES                                                                        │
│  ┌──────────────────────────┐ ┌──────────────────────────┐                       │
│  │ Muniir Abubakar          │ │ Thomas Kombo             │                       │
│  │ IT Manager               │ │ Kenya Coast National     │                       │
│  └──────────────────────────┘ │ Polytechnic              │                       │
│                               └──────────────────────────┘                       │
│  ⓘ Direct contact details available upon request or via the downloadable CV.    │
│     [⬇ Download CV]                                                              │
├──────────────────────── surface bg ──────────────────────────────────────────────┤
│  CONTACT · Let's work together                                                   │
│  ┌──────────────────────────┐  ┌───────────────────────────────────────────────┐ │
│  │ ✉ Zamzammoha100@gmail.com│  │ Name*            [__________________]         │ │
│  │ ☎ 0746 666 074           │  │ Email*           [__________________]         │ │
│  │ 📍 Mombasa, Kenya         │  │ Subject          [__________________]         │ │
│  │                          │  │ Message*         [__________________]         │ │
│  │ Typically replies within │  │                  [__________________]         │ │
│  │ 2 business days.         │  │ ⓘ Privacy notice (KDPA) – small muted text    │ │
│  └──────────────────────────┘  │ [ Send message ]   ← role=status/alert region │ │
│        (5/12 cols)             └───────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────────────────────────────────────┤
│ © 2026 Zamzam Mohammed · About · Skills · Experience · Contact · ⬇ CV · ↑ Top    │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Mobile (375 px)

```text
┌─────────────────────────────────┐        ┌─────────────────────────────────┐
│ [ZM] Zamzam M.      [☾]  [☰]   │        │ ░░░░░░░ backdrop ░░┌───────────┐│
├─────────────────────────────────┤        │ ░░░░░░░░░░░░░░░░░░│ Menu   [✕]││ ← drawer (right, 80vw)
│        ┌───────────────┐        │        │ ░░░░░░░░░░░░░░░░░░│ About     ││   focus-trapped,
│        │      Z M      │        │        │ ░░░░░░░░░░░░░░░░░░│ Skills    ││   Esc / backdrop /
│        │  (160×160)    │        │        │ ░░░░░░░░░░░░░░░░░░│ Experience││   link closes
│        └───────────────┘        │        │ ░░░░░░░░░░░░░░░░░░│ Education ││
│  ICT PROFESSIONAL · MOMBASA     │        │ ░░░░░░░░░░░░░░░░░░│ Referees  ││
│  Zamzam Mohammed       (H1)     │        │ ░░░░░░░░░░░░░░░░░░│ Contact   ││
│  Keeping computers, networks    │        │ ░░░░░░░░░░░░░░░░░░│───────────││
│  and information systems …      │        │ ░░░░░░░░░░░░░░░░░░│[⬇ CV]     ││
│  Lead paragraph …               │        │ ░░░░░░░░░░░░░░░░░░│[☾ Theme]  ││
│  [ ⬇ Download CV ] (full width) │        │ ░░░░░░░░░░░░░░░░░░└───────────┘│
│  [ ✉ Contact Me  ] (full width) │        └─────────────────────────────────┘
├─────────────────────────────────┤
│ ABOUT                           │
│ Summary paragraphs …            │
│ ┌─ Quick facts ───────────────┐ │
│ │ 📍 ✉ ☎ (tap-to-call/email)  │ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ SKILLS  (cards stacked 1-col)   │
│ ┌─ Hardware & Software ───────┐ │
│ │ • … • … • …                 │ │
│ └─────────────────────────────┘ │
│ ┌─ Networking & Surveillance ─┐ │
│ └─────────────────────────────┘ │
│ ┌─ Data & Information Systems ┐ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ EXPERIENCE (timeline, 1-col)    │
│ ●─ ICT Practical Attachment     │
│ │  • 5 duty bullets             │
├─────────────────────────────────┤
│ PROJECTS (only if published;    │
│ 1-col cards)                    │
├─────────────────────────────────┤
│ EDUCATION (timeline)            │
│ INTERESTS (chips, wrap)         │
├─────────────────────────────────┤
│ REFEREES (stacked cards)        │
│ ⓘ Direct contact details …      │
├─────────────────────────────────┤
│ CONTACT                         │
│ ✉ ☎ 📍                          │
│ Name*    [___________________]  │
│ Email*   [___________________]  │
│ Subject  [___________________]  │
│ Message* [___________________]  │
│ ⓘ Privacy notice (KDPA)         │
│ [   Send message (full width) ] │
├─────────────────────────────────┤
│ © 2026 Zamzam Mohammed          │
│ Links · ⬇ CV · ↑ Top            │
└─────────────────────────────────┘
```

**Tablet (768 px):** inline nav replaces the drawer; hero becomes 2 columns (text 7/12, monogram 5/12, 240 px); Skills 2-col (third card spans 2); Projects 2-col; Education/Interests stacked; Contact info above form.

### 3.5.6 OD-5 Draft Profile Copy (for stakeholder sign-off)

> [!IMPORTANT]
> This copy is drafted **only** from verified CV facts (Plan §5). Phrases marked *[tone]* are wording choices, not factual claims. Please approve or edit them.

| Block | Field | Proposed text |
|---|---|---|
| Eyebrow | (derived) | **ICT Professional · Mombasa, Kenya** |
| **Hero headline (H1)** | `full_name` | **Zamzam Mohammed** |
| Title line | `headline` | ICT Professional \| Computer Hardware, Software & Network Support |
| **Sub-headline** | `hero_tagline` | Keeping computers, networks and information systems running reliably — in Mombasa and beyond. |
| **Lead paragraph** | `hero_lead` | I'm an ICT professional and Diploma in ICT student at Kenya Coast National Polytechnic, with hands-on experience in hardware repair, software troubleshooting, network diagnostics, CCTV installation and SHA records management. I help teams stay productive by resolving technical issues quickly *[tone]* and handling their data responsibly. |
| **Professional Profile — ¶1** | `about_summary` | I am a dedicated *[tone]* ICT professional based in Mombasa, Kenya, currently pursuing a Diploma in Information Communication Technology at Kenya Coast National Polytechnic (2024 – Present). My work centres on three areas: computer hardware and software support, networking and surveillance systems, and data and information systems. |
| **Professional Profile — ¶2** | `about_summary` | During my ICT practical attachment, I troubleshot hardware and software faults and restored systems to working order, carried out network diagnostics and information systems maintenance, installed and supported CCTV systems to keep them running, and managed records on the Social Health Authority (SHA) system — always handling confidential information with care. |
| **Professional Profile — ¶3** | `about_summary` | Outside of day-to-day support, I enjoy researching emerging technology trends, exploring web design and development, and sharpening my problem-solving through continuous reading. I'm keen to bring this curiosity and practical experience to a team that values reliable, well-supported technology. *[tone]* |
| Contact intro | (view copy) | Have a role, project or IT support need? Send a message and I'll get back to you. |
| Contact aside | (view copy) | Typically replies within 2 business days. *[tone; remove if you prefer no commitment]* |
| Meta description | (SEO) | Zamzam Mohammed, ICT professional in Mombasa, Kenya: hardware & software support, networking, CCTV and SHA records management. Download CV or get in touch. |

**KDPA notice (shown under the contact form, NFR-14):**

> *Privacy notice:* I collect only your name, email address, optional subject and message so that I can reply to your enquiry. Your details are not shared with third parties and are deleted within 12 months, in line with the Kenya Data Protection Act, 2019. To have them deleted sooner, email Zamzammoha100@gmail.com.

**Referee note (exact, FR-09):** *Direct contact details available upon request or via the downloadable CV.*

---

## 3.6 Security, Testing & Docker/Render Deployment Blueprint

### 3.6.1 OWASP Security Headers Middleware (`App\Http\Middleware\SecurityHeaders`)

Executed globally (appended). Calls `Vite::useCspNonce()` **before** the response is built so `@vite`, Livewire scripts and the theme-init script share one nonce. Headers are set on the response afterwards.

| Header | Value | Scope |
|---|---|---|
| `Content-Security-Policy` (public) | `default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'nonce-{N}' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; manifest-src 'self'; upgrade-insecure-requests` | All non-`/admin` routes |
| `Content-Security-Policy` (admin) | Same, except `script-src 'self' 'unsafe-inline' 'unsafe-eval'` (**no nonce**, because a nonce would make browsers ignore `'unsafe-inline'`) | `/admin/*`, `/livewire*` requests from admin |
| CSP in local dev | If `Vite::isRunningHot()`, add the Vite dev origin (read from `public/hot`) and its `ws://` origin to `script-src`, `style-src` and `connect-src`; omit `upgrade-insecure-requests` | `APP_ENV=local` only |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` | Production + HTTPS only |
| `X-Frame-Options` | `DENY` | All |
| `X-Content-Type-Options` | `nosniff` | All (Nginx also adds it for static files) |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | All |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()` | All |
| `Cross-Origin-Opener-Policy` | `same-origin` | All |
| `Cross-Origin-Resource-Policy` | `same-origin` | All |
| `X-Powered-By` / `Server` | Removed (`expose_php=Off`, `header_remove`, Nginx `server_tokens off`) | All |

**Notes:** `'unsafe-eval'` is needed by Alpine.js expressions used by Livewire/Filament. `style-src 'unsafe-inline'` covers Alpine `x-show` style attributes and Filament inline styles. **v1.x hardening backlog:** evaluate Livewire's CSP-safe Alpine build for public pages so `'unsafe-eval'` can be removed there.

**Other application security controls**

| Control | Implementation |
|---|---|
| HTTPS | `URL::forceScheme('https')` in production; `SESSION_SECURE_COOKIE=true`; trusted proxies |
| Sessions | `database` driver, `http_only=true`, `same_site=lax`, `lifetime=120`; regenerated on login, invalidated on logout |
| CSRF | Laravel `ValidateCsrfToken` (web group) and Filament panel middleware |
| Strict Eloquent | `Model::shouldBeStrict(! app()->isProduction())`; production: `Model::handleLazyLoadingViolationUsing(fn ($m, $r) => Log::warning(...))` |
| Destructive commands | `DB::prohibitDestructiveCommands(app()->isProduction())` (blocks `migrate:fresh`, `db:wipe`, `migrate:reset` in production) |
| Passwords | `Password::defaults(fn () => app()->isProduction() ? Password::min(12)->letters()->mixedCase()->numbers()->symbols() : Password::min(8))` |
| Output escaping | Blade `{{ }}` only; no `{!! !!}` with user data; `about_summary` paragraphs rendered as escaped text in `<p>` elements |
| Honeypot | Field `company_website` in a wrapper `<div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">` with `tabindex="-1" autocomplete="off"` and label "Leave this field empty". Not `display:none` (some bots skip hidden inputs). Filled → silent discard (FR-14), excluded from flash/old input. |
| Uploads | MIME + extension + size validation; random filenames (Livewire/Filament default); SVG/HTML not accepted; CV on private disk; Nginx `location ~ ^/storage/.*\.php$ { deny all; }` |
| Error handling | `APP_DEBUG=false`; themed `errors/404`, `429`, `500`, `503` views; logs to stderr |
| Dependencies | `composer audit` and `npm audit --omit=dev` run before each phase-gate commit (Phase 4+) |

### 3.6.2 Planned Directory Tree

```text
zamzam-portfolio/
├── app/
│   ├── Actions/Contact/SubmitContactMessage.php
│   ├── Enums/{SkillCategory.php, ContactResult.php}
│   ├── Exceptions/ContactRateLimitExceeded.php
│   ├── Filament/
│   │   ├── Pages/{ManageProfile.php, Auth/Login.php}
│   │   ├── Resources/
│   │   │   ├── ContactMessages/{ContactMessageResource.php, Pages/, Schemas/, Tables/}
│   │   │   ├── Education/{EducationResource.php, Pages/, Schemas/, Tables/}
│   │   │   ├── Experiences/{ExperienceResource.php, Pages/, Schemas/, Tables/}
│   │   │   ├── Projects/{ProjectResource.php, Pages/, Schemas/, Tables/}
│   │   │   ├── Referees/{RefereeResource.php, Pages/, Schemas/, Tables/}
│   │   │   └── Skills/{SkillResource.php, Pages/, Schemas/, Tables/}
│   │   └── Widgets/{PortfolioStatsOverview.php, LatestContactMessages.php}
│   ├── Http/
│   │   ├── Controllers/{PortfolioController, CvDownloadController, ContactController, HealthCheckController}.php
│   │   └── Middleware/SecurityHeaders.php
│   ├── Livewire/ContactForm.php
│   ├── Models/{User, Profile, Skill, Experience, Education, Project, Referee, ContactMessage}.php
│   ├── Providers/{AppServiceProvider.php, Filament/AdminPanelProvider.php}
│   ├── Services/{PortfolioContent.php, ActiveCvResolver.php, Data/PortfolioData.php, Data/ActiveCv.php}
│   └── Support/{ContactMessageRules.php, PhoneNumber.php, Csp/ContentSecurityPolicy.php}
├── assets/Zamzam_Mohammed_CV.pdf                  (bundled default CV, read-only)
├── bootstrap/app.php
├── config/{portfolio.php, …Laravel defaults}
├── database/
│   ├── factories/{User, Profile, Skill, Experience, Education, Project, Referee, ContactMessage}Factory.php
│   ├── migrations/  (0001_… Laravel defaults + 2026_11_28_0000xx_create_{profiles,skills,experiences,education,projects,referees,contact_messages}_table.php)
│   └── seeders/{DatabaseSeeder, AdminUserSeeder, ProfileSeeder, SkillSeeder, ExperienceSeeder, EducationSeeder, RefereeSeeder}.php
├── docker/
│   ├── entrypoint.sh
│   ├── nginx/default.conf.template
│   ├── php/{php.ini, opcache.ini, www.conf}
│   └── supervisord.conf
├── docs/{01-project-plan.md, 02-srs.md, 03-design.md, …}
├── public/{favicon.svg, images/og-monogram.png, robots.txt}
├── resources/
│   ├── css/app.css                                (Tailwind v4 @theme tokens, dark variant)
│   ├── fonts/inter-latin-var.woff2
│   ├── js/{app.js, theme.js, nav-drawer.js}
│   └── views/
│       ├── components/{layouts/public, monogram, section-heading, theme-toggle, nav-drawer, chip, timeline-item}.blade.php
│       ├── livewire/contact-form.blade.php
│       ├── portfolio/index.blade.php
│       ├── portfolio/sections/{hero, profile, skills, experience, projects, education, interests, referees, contact, footer}.blade.php
│       └── errors/{404, 429, 500, 503}.blade.php
├── routes/{web.php, console.php}
├── tests/
│   ├── Feature/{Public/, Contact/, Cv/, Admin/, Ops/, Security/, Database/}
│   ├── Unit/{Models/, Services/, Support/}
│   └── TestCase.php
├── .dockerignore  .editorconfig  .env.example  .gitattributes  .gitignore
├── composer.json  composer.lock  package.json  package-lock.json
├── Dockerfile  render.yaml  phpunit.xml  pint.json  vite.config.js
└── artisan
```

### 3.6.3 Build Parity Configuration

```jsonc
// composer.json (excerpt)
{
  "require": {
    "php": "^8.3",
    "laravel/framework": "^13.0",
    "filament/filament": "^5.0",
    "livewire/livewire": "^4.0"
  },
  "require-dev": { "laravel/pint": "^1.0", "phpunit/phpunit": "*", "mockery/mockery": "^1.6", "fakerphp/faker": "^1.23" },
  "config": {
    "platform": { "php": "8.3.0" },      // NFR-17: local PHP 8.4 resolves as 8.3
    "optimize-autoloader": true, "sort-packages": true
  },
  "scripts": {
    "lint": "pint", "lint:test": "pint --test",
    "test": "@php artisan test"
  }
}
```

```json
// pint.json
{ "preset": "psr12", "rules": { "declare_strict_types": true } }
```

```gitattributes
# .gitattributes
* text=auto eol=lf
*.bat text eol=crlf
*.pdf binary
*.png binary
*.woff2 binary
*.sqlite binary
```

`package.json`: `"engines": { "node": ">=20 <27" }`. `.nvmrc` = `20`. Exact versions are pinned in the lockfiles.

### 3.6.4 Multi-Stage Dockerfile Architecture

```dockerfile
# syntax=docker/dockerfile:1.7
############################ 1. php-base ############################
FROM php:8.3-fpm-alpine AS php-base
RUN apk add --no-cache icu-libs libzip sqlite-libs \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev sqlite-dev \
 && docker-php-ext-install -j"$(nproc)" intl zip bcmath opcache pdo_sqlite \
 && apk del .build-deps
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

############################ 2. vendor ##############################
FROM php-base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
 && php artisan filament:assets            # publishes Filament JS/CSS to public/

############################ 3. assets (Node 20) ####################
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /var/www/html/vendor ./vendor   # only needed if a Filament theme is added later
RUN npm run build                                   # → public/build (hashed, minified)

############################ 4. runtime #############################
FROM php-base AS runtime
RUN apk add --no-cache nginx supervisor gettext \
 && rm /usr/bin/composer
COPY docker/php/php.ini        /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/opcache.ini    /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/www.conf       /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf   /etc/supervisord.conf
COPY docker/entrypoint.sh      /usr/local/bin/entrypoint.sh
COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build
RUN chmod +x /usr/local/bin/entrypoint.sh
ENV PORT=10000 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=3s --start-period=40s \
  CMD wget -qO- "http://127.0.0.1:${PORT}/healthz" || exit 1
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
```

| Runtime config | Key settings |
|---|---|
| `php.ini` | `expose_php=Off`, `memory_limit=256M`, `upload_max_filesize=6M`, `post_max_size=8M`, `max_execution_time=30`, `date.timezone=Africa/Nairobi` |
| `opcache.ini` | `opcache.enable=1`, `opcache.validate_timestamps=0`, `opcache.memory_consumption=128`, `opcache.max_accelerated_files=20000` |
| `www.conf` | `listen=127.0.0.1:9000`, `pm=dynamic`, `pm.max_children=5`, `pm.start_servers=2`, `clear_env=no` (pass Render env vars) |
| Nginx template | `listen ${PORT}`; `root /var/www/html/public`; `client_max_body_size 8m`; `server_tokens off`; gzip for text/css/js/json/svg; `location /build/ { expires 1y; add_header Cache-Control "public, immutable"; }`; `location ~ /\.(?!well-known) { deny all; }`; deny `*.php` under `/storage`; `try_files $uri $uri/ /index.php?$query_string`; FastCGI to `127.0.0.1:9000` |
| Supervisor | Programs `php-fpm -F` and `nginx -g 'daemon off;'`, logs to stdout/stderr, `nodaemon=true` |
| `.dockerignore` | `.git`, `node_modules`, `vendor`, `public/build`, `public/hot`, `storage/logs/*`, `database/*.sqlite`, `.env*`, `tests`, `docs` (keeps `assets/`) |

### 3.6.5 Idempotent `docker/entrypoint.sh`

```sh
#!/bin/sh
set -eu
cd /var/www/html

: "${APP_KEY:?APP_KEY must be set (php artisan key:generate --show)}"   # fail fast

# 1. Writable dirs (ephemeral FS on Render free tier)
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/app/public storage/app/private/cv bootstrap/cache database
# 2. SQLite file
DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
[ -f "$DB_FILE" ] || touch "$DB_FILE"
chown -R www-data:www-data storage bootstrap/cache database

# 3. Public storage symlink (idempotent)
php artisan storage:link --force >/dev/null 2>&1 || true
# 4. Schema (never destructive; destructive commands are prohibited in production)
php artisan migrate --force --no-interaction
# 5. Conditional seeding (singleton firstOrCreate + seed-if-empty collections)
php artisan db:seed --force --no-interaction
# 6. KDPA retention (OD-8)
php artisan model:prune --model="App\\Models\\ContactMessage" --no-interaction
# 7. Production caches (runtime env vars are now available)
php artisan optimize
php artisan filament:optimize
# Re-ensure ownership after artisan boot commands (SQLite journals/cache/logs)
chown -R www-data:www-data storage bootstrap/cache database

# 8. Render nginx config with $PORT and hand over to supervisor (PID 1)
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf
exec /usr/bin/supervisord -c /etc/supervisord.conf
```

**Idempotency guarantees:** each step can run on every start. `migrate` applies only pending migrations, seeders create only missing defaults, `storage:link --force` replaces the link, and `optimize` rebuilds caches. A restart with an empty filesystem rebuilds the full default site, including CV availability through the bundled fallback.

### 3.6.6 `render.yaml` & Environment Checklist

```yaml
services:
  - type: web
    name: zamzam-portfolio
    runtime: docker
    plan: free
    region: frankfurt            # closest Render region to East Africa
    branch: main
    dockerfilePath: ./Dockerfile
    healthCheckPath: /healthz
    autoDeploy: true
    envVars:
      - { key: APP_NAME,               value: "Zamzam Mohammed — ICT Portfolio" }
      - { key: APP_ENV,                value: production }
      - { key: APP_DEBUG,              value: "false" }
      - { key: APP_KEY,                sync: false }   # paste output of: php artisan key:generate --show
      - { key: APP_URL,                sync: false }   # e.g. https://zamzam-portfolio.onrender.com
      - { key: APP_TIMEZONE,           value: Africa/Nairobi }
      - { key: LOG_CHANNEL,            value: stderr }
      - { key: LOG_LEVEL,              value: info }
      - { key: DB_CONNECTION,          value: sqlite }
      - { key: DB_DATABASE,            value: /var/www/html/database/database.sqlite }
      - { key: SESSION_DRIVER,         value: database }
      - { key: SESSION_SECURE_COOKIE,  value: "true" }
      - { key: CACHE_STORE,            value: database }
      - { key: QUEUE_CONNECTION,       value: sync }
      - { key: FILESYSTEM_DISK,        value: local }
      - { key: MAIL_MAILER,            value: log }    # OD-1: no outbound email
      - { key: ADMIN_NAME,             value: Zamzam Mohammed }
      - { key: ADMIN_EMAIL,            value: zamzammoha100@gmail.com }
      - { key: ADMIN_PASSWORD,         sync: false }   # strong secret, set in dashboard
```

| # | Env var | Source | Required | Notes |
|---|---|---|---|---|
| 1 | `APP_KEY` | Dashboard (secret) | ✅ | Must be `base64:…` format. Render's `generateValue` is **not** compatible with Laravel's key format. |
| 2 | `APP_URL` | Dashboard | ✅ | Used for canonical/OG URLs |
| 3 | `ADMIN_PASSWORD` | Dashboard (secret) | ✅ | ≥ 12 chars, mixed case, number, symbol (meets `Password::defaults()`) |
| 4 | `ADMIN_EMAIL` | Blueprint | ✅ | Lower-cased automatically |
| 5 | Others | Blueprint | ✅ | As listed above |

### 3.6.7 Test Configuration & Matrix

**`phpunit.xml` env:** `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, `BCRYPT_ROUNDS=4`, `ADMIN_EMAIL=admin@example.test`, `ADMIN_PASSWORD=Test-Passw0rd!`. Tests use `RefreshDatabase`, `Storage::fake('local')` / `Storage::fake('public')`, `$this->travel()` for rate-limit windows and pruning, `Livewire::test()` and Filament's `livewire()` helpers.

> [!NOTE]
> Laravel skips CSRF verification while running unit tests. **NFR-10** tests use a test-only subclass of `ValidateCsrfToken` that overrides `runningUnitTests()` to return `false`, so they can assert HTTP 419.

**PHPUnit / tooling matrix**

| Test class / tool | Covers | Key assertions |
|---|---|---|
| `Feature/Public/PortfolioPageTest` | FR-01, FR-02, FR-03, FR-04, FR-05, FR-06, FR-08, FR-10, FR-11, FR-29, NFR-06 | Section order; nav anchors ↔ section IDs; single `<h1>`; monogram vs `<img alt>`; `mailto:`/`tel:+254746666074`; skill grouping & hidden items; null org/period omitted; education order; interests hidden when empty; footer year; meta/OG/canonical; skip link & landmarks |
| `Feature/Public/ProjectsVisibilityTest` | FR-07 | 0 published → no section and no nav link; published vs unpublished; monogram fallback; `rel="noopener noreferrer"` |
| `Feature/Public/RefereePrivacyTest` | FR-09, FR-26, NFR-13 | `Schema::hasColumn('referees', 'phone')` and `Schema::hasColumn('referees', 'private_phone')` are `false`; exact note text renders; non-public referee absent; dummy `private_email` and phone patterns **absent** from `/` body and the Livewire snapshot |
| `Feature/Cv/CvDownloadTest` | FR-12, FR-21 | Bundled default (200, `application/pdf`, attachment filename, 50,167 bytes); uploaded file served; recorded-but-missing upload → bundled; `/cv` → 301 |
| `Feature/Contact/ContactFormTest` (Livewire) | FR-13, FR-14, FR-16, NFR-08 | Validation errors per field & input kept; honeypot → success + 0 rows; valid → 1 row `read_at` null, form reset, `role="status"` |
| `Feature/Contact/ContactRateLimitTest` | FR-15, NFR-12 | 3 accepted, 4th rejected (Livewire `limited`; non-JS 429 + `Retry-After`); validation failures don't count; reset after `travel(10)->minutes()` |
| `Feature/Contact/ContactFallbackControllerTest` | FR-13, FR-15, FR-16 | Non-JS 303 redirect + flash; 429 page |
| `Feature/Contact/ContactDataMinimisationTest` | NFR-14 | `Schema::getColumnListing('contact_messages')` equals the expected list (no IP/UA); KDPA notice text present |
| `Unit/Models/ContactMessagePruningTest` | NFR-14, OD-8 | Records > 12 months pruned; ≤ 12 months kept |
| `Feature/Admin/AdminAccessTest` | FR-19, NFR-12 | Guest → `/admin/login`; admin → 200; non-admin → 403; register/reset → 404; mixed-case email login; 6th failed login throttled; weak password rejected on profile page |
| `Feature/Admin/ManageProfileTest` | FR-20, FR-21, NFR-16 | Field updates reflected on `/`; avatar upload/remove; CV upload (PDF ≤ 5 MB accepted; non-PDF / oversize rejected); revert to bundled |
| `Feature/Admin/SkillResourceTest` | FR-22 | CRUD, reorder, visibility, unique per category |
| `Feature/Admin/ExperienceResourceTest` | FR-23 | CRUD, duties repeater, visibility |
| `Feature/Admin/EducationResourceTest` | FR-24 | CRUD, reorder |
| `Feature/Admin/ProjectResourceTest` | FR-25, NFR-16 | CRUD, publish toggle, invalid URL/image rejected |
| `Feature/Admin/RefereeResourceTest` | FR-26 | CRUD, `is_public` toggle, `private_email` saved (never rendered publicly) |
| `Feature/Admin/ContactMessageResourceTest` | FR-27 | List order, search, read filter, view marks read, mark unread, single + bulk delete, badge count, no create |
| `Feature/Ops/HealthCheckTest` | FR-28, NFR-22 | 200 JSON shape; no `Set-Cookie`; 503 when DB unavailable; no sensitive data |
| `Feature/Security/SecurityHeadersTest` | NFR-09 | All headers on `/`, `/healthz`, `/admin/login`; public CSP has nonce and no `'unsafe-inline'` in `script-src`; HSTS only in production + HTTPS |
| `Feature/Security/CsrfProtectionTest` | NFR-10 | POST `/contact` without token → 419 |
| `Feature/Security/ProductionHardeningTest` | NFR-15 | Secure-cookie config; admin seeder skips with no password in production; destructive commands prohibited |
| `Unit/Models/StrictModeTest` | NFR-11 | Lazy loading / missing attribute throws in testing; `$fillable` defined on all models |
| `Feature/Database/IdempotentSeedingTest` | NFR-21 | Seed ×2 → identical counts; admin password unchanged on reseed; edited profile kept; deleting one skill then reseeding does not restore it; empty DB → full defaults |
| `Unit/Services/ActiveCvResolverTest` | FR-12, FR-21 | Resolution branches |
| `Unit/Support/PhoneNumberTest` | FR-03 | `0746 666 074` → `+254746666074` |
| `vendor/bin/pint --test` | NFR-18 | 0 violations (PSR-12 + strict types) |
| `php artisan test` | NFR-19 | 100% pass |
| `composer.json` / lockfile / Dockerfile inspection + `docker build` | NFR-17 | Platform 8.3.0; Node 20 stage |

**Browser QA matrix (Phase 5/6)**

| Check | Covers | Tool / Method |
|---|---|---|
| Theme toggle, OS preference, persistence, no flash of wrong theme | FR-17 | Chrome/Firefox, DevTools rendering emulation |
| Drawer focus trap, Esc/backdrop/link close, focus return | FR-18, NFR-07 | Keyboard-only at 375 px |
| Admin UX walkthrough (all resources, modals, uploads) | FR-20, FR-21, FR-25, FR-27 | Manual |
| LCP ≤ 2.0 s, CLS ≤ 0.1, TBT ≤ 200 ms, Perf ≥ 85 | NFR-01 | Lighthouse mobile (4G throttling) |
| Bundle sizes, page weight, cache headers | NFR-02 | Vite build output, DevTools Network |
| TTFB / healthz timing | NFR-03 | `curl -w` against production |
| Zero overflow at 320/375/768/1280 | NFR-04 | DevTools device mode + `scrollWidth` check |
| Contrast in both themes | NFR-05 | axe DevTools |
| Landmarks, heading order, live regions | NFR-06, NFR-08 | axe + NVDA/TalkBack spot check; Lighthouse a11y ≥ 90 |
| Header grade | NFR-09 | securityheaders.com (production) |
| Cross-browser smoke | NFR-20 | Chrome, Edge, Firefox, Safari/iOS, Samsung Internet |
| Restart resilience | NFR-21 | Manual Render restart → defaults + CV present |
| Log stream & error pages | NFR-22 | Render logs; forced 404/500 |

**Coverage:** FR-01 to FR-29 and NFR-01 to NFR-22 each map to at least one row above. ✅

---

## 3.7 Phase 4 Implementation Sequence

`composer create-project` needs an empty directory. Phase 4 will therefore scaffold into a temporary subfolder **inside this workspace** (`./_scaffold`), move the skeleton into the root (keeping `assets/`, `docs/` and the merged `.gitignore`), and delete the temporary folder.

| Step | Work | Commit (Conventional Commits) |
|---|---|---|
| 4.1 | Scaffold Laravel 13; `.gitattributes`, `.editorconfig`, `pint.json`, Composer platform pin; SQLite config | `chore(phase-4): scaffold Laravel 13 with build-parity config` |
| 4.2 | Migrations, models, enums, factories, idempotent seeders + tests | `feat(db): schema, models and idempotent seeders` |
| 4.3 | Security headers, trusted proxies, strict mode, rate limiters, `/healthz` + tests | `feat(security): OWASP headers, rate limiters and healthcheck` |
| 4.4 | Public layout, design tokens, sections, monogram, theme toggle, drawer, CV download + tests | `feat(public): portfolio page, theme toggle and CV download` |
| 4.5 | Contact action, Livewire form, non-JS fallback, pruning + tests | `feat(contact): rate-limited contact form with KDPA notice` |
| 4.6 | Filament 5 panel, Profile & CV page, resources, widgets + tests | `feat(admin): Filament admin panel and resources` |
| 4.7 | Dockerfile, `docker/*`, `render.yaml`, `.dockerignore`; local `docker build` + run | `build(docker): multi-stage image and Render blueprint` |

Each step ends with `pint --test` and `php artisan test` passing.

---

## 3.8 Phase 3 Exit Criteria / Approval Gate

| # | Exit Criterion | Status |
|---|---|---|
| 1 | Phase 2 committed; Plan Phase 3 filename synced (`816aaf9`). | ✅ Done |
| 2 | Architecture & request flows (§3.1). | ✅ Done |
| 3 | Exact schema for 8 entities, models, seeding strategy (§3.2). | ✅ Done |
| 4 | Route map, middleware, Livewire component, response formats (§3.3). | ✅ Done |
| 5 | Filament panel, widgets, 1 page + 6 resource blueprints; registration/reset disabled (§3.4). | ✅ Done |
| 6 | Design tokens (AA-checked), typography, wireframes desktop/mobile (§3.5). | ✅ Done |
| 7 | **OD-5 profile copy approved** (§3.5.6). | ⏳ Pending |
| 8 | Security headers, directory tree, Dockerfile, entrypoint, Render blueprint, test matrix (§3.6). | ✅ Done |
| 9 | Stakeholder approval → commit `docs/03-design.md` and proceed to **Phase 4: Development**. | ⏳ Pending |

---

*End of Phase 3 System & UI Design Specification.*
