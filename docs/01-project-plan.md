# Phase 1 — Project Plan

**Project:** Zamzam Mohammed — ICT Professional Portfolio
**Document ID:** `docs/01-project-plan.md`
**Version:** 1.0.1 (Approved; Phase 3 filename reference synced)
**Date:** 2026-11-28
**SDLC Phase:** 1 of 7 — Planning
**Status:** ✅ Approved by stakeholder on 2026-11-28

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Objectives & Primary Calls-to-Action](#2-objectives--primary-calls-to-action)
3. [Target Audience](#3-target-audience)
4. [Scope Definition (v1.0)](#4-scope-definition-v10)
5. [Content Inventory (Verified CV Data)](#5-content-inventory-verified-cv-data)
6. [Approved Technology Stack & Environment](#6-approved-technology-stack--environment)
7. [Feasibility Assessment](#7-feasibility-assessment)
8. [Risk Register](#8-risk-register)
9. [Measurable Success Criteria](#9-measurable-success-criteria)
10. [SDLC Phase Roadmap (Phases 1–7)](#10-sdlc-phase-roadmap-phases-17)
11. [Roles, Governance & Change Control](#11-roles-governance--change-control)
12. [Assumptions & Constraints](#12-assumptions--constraints)
13. [Phase 1 Exit Criteria / Approval Gate](#13-phase-1-exit-criteria--approval-gate)

---

## 1. Project Overview

The **Zamzam Mohammed — ICT Professional Portfolio** is a production-grade personal portfolio web application that presents Zamzam Mohammed's ICT skills, practical experience, education, and interests to recruiters and prospective clients.

The application consists of three surfaces:

| Surface | Route | Purpose |
|---|---|---|
| **Public Portfolio** | `/` | Responsive, single-page portfolio with light/dark mode, CV download, and a contact form. |
| **Admin CMS** | `/admin` | FilamentPHP 5 panel allowing the owner to manage profile, skills, projects/experience, the uploaded CV file, and incoming contact messages — without code changes. |
| **Health Endpoint** | `/healthz` | Lightweight liveness/readiness endpoint used by Render.com's healthcheck. |

The technology stack intentionally mirrors the **Bulkstream Cargo System** (Laravel + Filament + Livewire + SQLite + Docker on Render) so that conventions, deployment patterns, and tooling are reused.

---

## 2. Objectives & Primary Calls-to-Action

### 2.1 Business Objectives

| ID | Objective |
|---|---|
| OBJ-1 | Establish a credible, professional online presence for Zamzam Mohammed as an ICT support professional in Mombasa, Kenya. |
| OBJ-2 | Convert visitors into contacts (recruiters, employers, clients) through two clear CTAs. |
| OBJ-3 | Allow the owner to keep content current via a secure admin panel, with no developer dependency. |
| OBJ-4 | Demonstrate secure-by-default engineering (OWASP headers, rate limiting, privacy-respecting referee display). |
| OBJ-5 | Deploy reproducibly via Docker to Render.com with automated health monitoring. |

### 2.2 Primary Calls-to-Action

| CTA | Description | Placement |
|---|---|---|
| **CTA-1: Download CV** | Downloads the current CV PDF (admin-replaceable; defaults to `assets/Zamzam_Mohammed_CV.pdf`). | Hero section, navbar, Referees section, footer. |
| **CTA-2: Contact Me** | Database-backed contact form (name, email, subject, message). Submissions stored in SQLite and viewable/manageable in `/admin`. Validated, CSRF-protected, honeypot-guarded, and rate-limited. | Dedicated Contact section; hero secondary button scrolls to it. |

Secondary contact links: `mailto:Zamzammoha100@gmail.com` and `tel:+254746666074`.

---

## 3. Target Audience

| Segment | Needs | What the site must provide |
|---|---|---|
| **Recruiters & HR officers** | Quickly assess qualifications and get a CV. | Clear headline, skills summary, education timeline, one-click CV download. |
| **ICT / IT managers & hiring supervisors** | Verify hands-on technical competence. | Detailed skill groups, practical attachment duties, referee names/titles. |
| **SMEs, schools, clinics & local businesses (Mombasa region)** | Find someone for hardware repair, networking, CCTV, or records/system support. | Service-oriented skill descriptions, location, easy contact form & phone link. |
| **Academic institution / supervisors** | Track progress of a current diploma student. | Education section showing Diploma in ICT (2024 – Present). |
| **Site owner (Zamzam)** | Update content without editing code. | Secure Filament `/admin` CMS. |

Accessibility & device considerations: majority mobile traffic expected (Kenyan market) → mobile-first design, low page weight, fast load on 3G/4G.

---

## 4. Scope Definition (v1.0)

### 4.1 In-Scope

#### A. Public Portfolio (`/`)

- Responsive single-page layout (mobile-first) built with Blade + Tailwind CSS via Vite.
- Light/dark mode toggle (respects `prefers-color-scheme`, persisted in `localStorage`).
- Sections: **Hero** → **About** → **Skills** (3 groups) → **Experience** (ICT Practical Attachment) → **Projects** (admin-managed; may be empty initially) → **Education** (timeline) → **Interests** → **Referees** (names/titles only) → **Contact** → **Footer**.
- `ZM` monogram fallback wherever a profile photo or project image is absent.
- CV download link (served from admin-uploaded file, falling back to the bundled PDF).
- Basic SEO: `<title>`, meta description, Open Graph tags, canonical URL, semantic HTML.

#### B. Contact Form

- Fields: name, email, subject (optional), message.
- Server-side validation, CSRF protection, honeypot field.
- Rate limiting (planned: **3 submissions per IP per 10 minutes**, exact value confirmed in SRS).
- Persist submissions to SQLite (`contact_messages` table) with read/unread status.
- Success/error flash feedback to the visitor.

#### C. Admin CMS (`/admin` — FilamentPHP 5 + Livewire 4)

- Authenticated access (single admin user seeded from environment variables).
- Resources/pages to manage:
  - **Profile** (name, title, location, email, phone, summary, photo).
  - **Skills** (skill groups and items, ordering).
  - **Experience** (entries and duty bullet points).
  - **Projects** (title, description, tech tags, optional image/link, ordering, visibility).
  - **Education** (qualification, institution, period, ordering).
  - **Interests** and **Referees** (name, title/organisation; private contact fields never rendered publicly).
  - **CV File** (upload/replace PDF, size/MIME validated).
  - **Contact Messages** (list, view, mark read/unread, delete).

#### D. Platform & Operations

- `/healthz` endpoint returning HTTP 200 + JSON (app & DB status), excluded from session/CSRF middleware.
- OWASP-recommended security headers middleware: `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` (or CSP `frame-ancestors`), `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Strict-Transport-Security` (production only).
- SQLite database with **idempotent seeders** executed on every container start (migrate + seed using `updateOrCreate` / `firstOrCreate` semantics).
- Multi-stage Dockerfile (Node 20 asset build stage → PHP 8.3 runtime stage).
- Render.com deployment (`render.yaml` blueprint) with healthcheck path `/healthz`.
- PHPUnit feature/unit tests; Laravel Pint (PSR-12) code style.
- Git/GitHub version control with meaningful commits per phase.

### 4.2 Out-of-Scope (v1.0)

| Item | Rationale / Future consideration |
|---|---|
| Blog / articles module | Not required for initial launch; candidate for v1.x. |
| Multi-language (Swahili/English) i18n | Deferred; English only for v1.0. |
| Multiple admin users / roles & permissions | Single owner; deferred. |
| Email notifications for contact messages (SMTP/transactional mail) | Messages stored in DB only; mail integration deferred to avoid provider setup & cost. |
| CAPTCHA / third-party anti-bot services | Honeypot + rate limiting deemed sufficient for v1.0. |
| Online booking, payments, or e-commerce | Not relevant to portfolio goals. |
| Analytics dashboards / third-party tracking scripts | Privacy-first; optional privacy-friendly analytics may be added later. |
| Managed external database (PostgreSQL/MySQL) or persistent disk | Render free tier constraints; SQLite + seeding chosen. Paid disk is a v1.x option. |
| Custom domain & email hosting | Uses Render-provided `*.onrender.com` subdomain unless supplied. |
| Native mobile apps / PWA offline mode | Responsive web only. |
| Public display of referee phone numbers/emails | Explicitly prohibited by privacy rule. |
| Automated CI/CD pipelines beyond Render auto-deploy | GitHub Actions may be added in v1.x. |

---

## 5. Content Inventory (Verified CV Data)

> Source: `assets/Zamzam_Mohammed_CV.pdf` (verified present, 50,167 bytes). Data below has been verified by the stakeholder and will be used for seeders.

| Field | Value |
|---|---|
| **Name** | Zamzam Mohammed |
| **Title** | ICT Professional \| Computer Hardware, Software & Network Support |
| **Location** | Mombasa, Kenya |
| **Email** | Zamzammoha100@gmail.com |
| **Phone** | 0746 666 074 (international: +254 746 666 074) |

### 5.1 Core Skills

| Group | Items |
|---|---|
| **Hardware & Software Support** | Computer repair & hardware maintenance · Software installation & troubleshooting · System diagnostics & restoration |
| **Networking & Surveillance** | Networking fundamentals & system support · Connectivity diagnostics & maintenance · CCTV installation, maintenance & support |
| **Data & Information Systems** | SHA (Social Health Authority) system software operation · Data entry & records management · Confidential information handling |

### 5.2 Practical Experience — ICT Practical Attachment

- Hardware/software troubleshooting and system restoration.
- Network diagnostics and information systems maintenance.
- CCTV installation and uptime support.
- SHA records management.
- Confidential data handling.

### 5.3 Education

| Qualification | Institution | Period |
|---|---|---|
| Diploma in Information Communication Technology | Kenya Coast National Polytechnic | 2024 – Present |
| Kenya Certificate of Secondary Education (KCSE) | — | Completed 2021 |
| Kenya Certificate of Primary Education (KCPE) | — | Completed 2017 |

### 5.4 Interests

Online research & emerging technology trends · Web design and development · Problem-solving and continuous reading.

### 5.5 Referees (Privacy Rule Applies)

| Name | Title / Organisation |
|---|---|
| Muniir Abubakar | IT Manager |
| Thomas Kombo | Kenya Coast National Polytechnic |

Public note displayed: *"Direct contact details available upon request or via the downloadable CV."*

> [!IMPORTANT]
> Referee phone numbers must **never** be rendered in HTML, JSON, meta tags, or seeded into publicly reachable fields. If stored at all, they are admin-only.

---

## 6. Approved Technology Stack & Environment

### 6.1 Application Stack

| Layer | Technology | Version (target) |
|---|---|---|
| Language | PHP | 8.3 (runtime in Docker) |
| Framework | Laravel | 13.x |
| Admin panel | FilamentPHP | 5.x |
| Reactive components | Livewire | 4.x |
| Frontend build | Vite | Latest compatible with Laravel 13 |
| CSS | Tailwind CSS | Version bundled with Laravel 13 / Filament 5 tooling |
| JS runtime (build) | Node.js | 20 LTS (Docker build stage) |
| Database | SQLite | 3.x (file-based, `database/database.sqlite`) |
| Testing | PHPUnit | Version bundled with Laravel 13 |
| Code style | Laravel Pint | PSR-12 preset |
| Containerisation | Docker | Multi-stage build |
| Hosting | Render.com | Web Service (Docker runtime), healthcheck `/healthz` |
| Version control | Git / GitHub | — |

### 6.2 Environments

| Environment | Description | Database | Notes |
|---|---|---|---|
| **Local (Dev)** | Windows PC (Laragon PHP, Composer, Node, Git). | Local SQLite file | `php artisan serve` + `npm run dev`. |
| **Local (Container)** | Docker Desktop build/run to replicate production. | SQLite inside container | Validates Dockerfile before deploying. |
| **Production** | Render.com Docker Web Service. | Ephemeral SQLite, rebuilt via idempotent migrate + seed on start | `APP_ENV=production`, `APP_DEBUG=false`, HTTPS enforced. |

### 6.3 Environment Feasibility Check Results (2026-11-28)

| Tool | Detected Version | Target | Status |
|---|---|---|---|
| PHP | 8.4.27 (Laragon, ZTS x64) | 8.3+ | ✅ Compatible (local 8.4; production image pinned to 8.3) |
| PHP extensions | pdo_sqlite, sqlite3, intl, zip, mbstring, openssl, fileinfo, gd, curl, xml, bcmath, tokenizer | Laravel + Filament requirements | ✅ All required extensions loaded |
| Composer | 2.8.12 | 2.x | ✅ Ready |
| Node.js | v26.5.0 | 20 LTS (Docker) | ⚠️ Works locally; production build stage pinned to Node 20 |
| npm | 11.17.0 | 10+ | ✅ Ready |
| Docker | CLI 29.5.3 | Multi-stage builds | ⚠️ CLI installed; daemon not reachable at check time (Docker Desktop not running) |
| Git | 2.52.0.windows.1 | 2.x | ✅ Ready (repo initialised on `master`; no commits, no remote, `user.name`/`user.email` not set) |

---

## 7. Feasibility Assessment

| Dimension | Assessment | Verdict |
|---|---|---|
| **Technical** | Stack is proven in the Bulkstream Cargo System. All core tooling and PHP extensions present locally. Docker daemon must be started before Phase 4 container work. | ✅ Feasible |
| **Operational** | Filament CMS lets a non-developer owner maintain content. Single-admin model keeps operations simple. | ✅ Feasible |
| **Economic** | Open-source stack; Render free tier; no paid third-party services in v1.0. | ✅ Feasible (zero recurring cost) |
| **Schedule** | Small, well-bounded scope across 7 SDLC phases. | ✅ Feasible |
| **Legal / Privacy** | Personal data limited to owner's own details (consented) and referee names/titles. Contact submissions stored with minimal fields. | ✅ Feasible with privacy controls (see R-04) |

---

## 8. Risk Register

**Scoring:** Likelihood (L) and Impact (I) on a 1–5 scale; Score = L × I. 🔴 ≥ 12 · 🟠 6–11 · 🟢 ≤ 5.

| ID | Risk | L | I | Score | Mitigation | Owner | Contingency |
|---|---|---|---|---|---|---|---|
| **R-01** | **Workplace proxy/firewall** blocks Composer, npm, Docker Hub, or GitHub traffic during scaffolding/builds. | 4 | 4 | 🔴 16 | Verify connectivity early in Phase 4; configure `HTTP(S)_PROXY` / Composer & npm proxy settings via sanctioned IT channels; commit `composer.lock` & `package-lock.json` for reproducibility. | Developer | Run installs on an approved network (e.g., home/mobile hotspot); rely on Render's cloud build. |
| **R-02** | **SQLite data loss on Render free tier** — ephemeral filesystem resets on each deploy/restart, wiping admin edits and contact messages. | 5 | 3 | 🔴 15 | Idempotent `migrate --force` + `db:seed --force` on container start using `updateOrCreate`; canonical CV content lives in seeders; document limitation for owner. | Developer | Upgrade to Render persistent disk or managed DB in v1.x; periodic export of messages from admin. |
| **R-03** | **Contact form spam / abuse** (bots, flooding). | 4 | 3 | 🔴 12 | Laravel `RateLimiter` per IP (≈3 per 10 min), honeypot field, strict validation & length limits, CSRF, output escaping. | Developer | Add CAPTCHA or temporary form disable via admin toggle. |
| **R-04** | **Referee privacy breach** — phone numbers exposed in HTML, JSON, logs, or Git history. | 2 | 5 | 🟠 10 | Do not seed referee phone numbers; public view renders name/title only; feature test asserts no phone patterns in rendered page; code review checklist. | Developer | Immediate hotfix + history scrub if ever leaked. |
| **R-05** | **Missing profile photo / project visuals** produces broken or empty UI. | 4 | 2 | 🟠 8 | `ZM` monogram fallback component (initials on gradient/brand colour, light/dark aware) for avatar and project cards; graceful empty state for Projects section. | Developer | Owner uploads photo via `/admin` when available. |
| **R-06** | **Version compatibility** — Laravel 13 / Filament 5 / Livewire 4 ecosystem changes or package incompatibility. | 3 | 3 | 🟠 9 | Pin versions in `composer.json`; follow official install docs; run full test suite after each dependency change. | Developer | Fall back to latest stable compatible minor versions. |
| **R-07** | **Local vs. production runtime drift** (local PHP 8.4 / Node 26 vs. Docker PHP 8.3 / Node 20). | 3 | 2 | 🟠 6 | Set `"php": "^8.3"` in Composer; avoid 8.4-only syntax; validate with local Docker build before deploy. | Developer | Install PHP 8.3 in Laragon if issues arise. |
| **R-08** | **Docker daemon unavailable** locally (Docker Desktop not running / permissions). | 3 | 2 | 🟠 6 | Start Docker Desktop before Phase 4 container tasks; confirm `docker info` succeeds. | Developer | Rely on Render's remote Docker build for validation. |
| **R-09** | **Admin account compromise** (weak or default credentials). | 2 | 5 | 🟠 10 | Admin credentials from environment variables only (never committed); strong password; login throttling; HTTPS only. | Owner / Developer | Rotate credentials via Render env vars & redeploy. |
| **R-10** | **Render free-tier cold starts** cause slow first load (~30–60 s). | 4 | 2 | 🟠 8 | Lightweight image, cached config/routes/views on boot, fast `/healthz`. | Developer | Upgrade plan or external uptime ping (within provider ToS). |
| **R-11** | **Secret leakage** (`.env`, `APP_KEY`) committed to GitHub. | 2 | 5 | 🟠 10 | Comprehensive `.gitignore` (done in Phase 1); secrets set in Render dashboard; review `git status` before each commit. | Developer | Rotate keys immediately. |

---

## 9. Measurable Success Criteria

| ID | Criterion | Target / Measurement | Verified in |
|---|---|---|---|
| SC-01 | Public portfolio renders all verified CV content correctly. | 100% of Section 5 fields present; content review sign-off. | Phase 5 |
| SC-02 | CV download works. | `GET` CV link returns HTTP 200, `Content-Type: application/pdf`, size > 0. Automated feature test. | Phase 5 |
| SC-03 | Contact form persists valid submissions. | Valid POST creates exactly one `contact_messages` row; visible in `/admin`. Feature test. | Phase 5 |
| SC-04 | Contact form is rate-limited. | 4th submission from same IP within window returns HTTP 429 (or validation error). Feature test. | Phase 5 |
| SC-05 | Referee privacy enforced. | Rendered `/` HTML contains referee names/titles and contains **no** referee phone numbers. Feature test. | Phase 5 |
| SC-06 | Admin CMS secured. | Unauthenticated `GET /admin` redirects to login; authenticated admin can CRUD all resources. | Phase 5 |
| SC-07 | Health endpoint operational. | `GET /healthz` returns HTTP 200 with JSON status in < 200 ms (warm). | Phase 5 & 6 |
| SC-08 | Security headers present. | All OWASP headers listed in §4.1-D present on `/` responses; securityheaders.com grade **A** or better in production. | Phase 5 & 6 |
| SC-09 | Responsive & accessible. | No horizontal scroll at 320 px, 768 px, 1280 px; Lighthouse Accessibility ≥ 90. | Phase 5 |
| SC-10 | Performance. | Lighthouse Performance ≥ 85 (mobile) on public page; total page weight < 500 KB (excluding CV). | Phase 6 |
| SC-11 | Light/dark mode. | Toggle switches theme, persists across reloads, respects OS preference on first visit. | Phase 5 |
| SC-12 | Code quality. | `vendor/bin/pint --test` passes with zero violations; PHPUnit suite 100% passing. | Phase 4 & 5 |
| SC-13 | Idempotent seeding. | Running migrate + seed twice yields no duplicates and no errors. Automated test. | Phase 5 |
| SC-14 | Successful deployment. | Render deploy succeeds; healthcheck green; public URL reachable over HTTPS. | Phase 6 |
| SC-15 | No secrets in repository. | `.env`, SQLite DB, and keys absent from Git history. | Every phase |

---

## 10. SDLC Phase Roadmap (Phases 1–7)

```mermaid
flowchart LR
    P1["1. Planning"] --> P2["2. Requirements Analysis"]
    P2 --> P3["3. System & UI Design"]
    P3 --> P4["4. Implementation"]
    P4 --> P5["5. Testing & QA"]
    P5 --> P6["6. Deployment"]
    P6 --> P7["7. Maintenance & Review"]
```

| Phase | Name | Key Activities | Deliverables | Exit Gate |
|---|---|---|---|---|
| **1** | **Planning** *(current)* | Scope, stack, feasibility, risks, success criteria, environment checks, repo hygiene. | `docs/01-project-plan.md`, `.gitignore`, verified CV asset, environment report. | Stakeholder approval. |
| **2** | **Requirements Analysis** | Functional & non-functional requirements, user stories, use cases, acceptance criteria, data/privacy requirements. | `docs/02-srs.md` (Software Requirements Specification). | SRS approved. |
| **3** | **System & UI Design** | Architecture, ERD/data model, route map, UI wireframes & design system (colours, typography, `ZM` monogram), security design, Docker/Render topology. | `docs/03-design.md` (+ diagrams). | Design approved. |
| **4** | **Implementation** | Scaffold Laravel 13, install Filament 5 / Livewire 4, migrations, models, idempotent seeders, public Blade/Tailwind UI, contact form, admin resources, `/healthz`, security headers, Dockerfile, `render.yaml`. | Working source code in Git; `docs/04-implementation-notes.md`. | Builds locally & in Docker; Pint clean. |
| **5** | **Testing & QA** | PHPUnit unit/feature tests, manual cross-device testing, accessibility & Lighthouse audits, security header checks, privacy assertions. | `docs/05-test-report.md`; passing test suite. | All SC-01 … SC-13 met. |
| **6** | **Deployment** | Push to GitHub, configure Render service & env vars, deploy, verify healthcheck, HTTPS, headers. | Live URL; `docs/06-deployment-guide.md`. | SC-14 met; production smoke test passes. |
| **7** | **Maintenance & Review** | Owner handover & admin guide, monitoring, backlog of v1.x enhancements, retrospective. | `docs/07-maintenance-and-handover.md`. | Project closure sign-off. |

---

## 11. Roles, Governance & Change Control

| Role | Responsibility |
|---|---|
| **Project Owner / Stakeholder** (Zamzam Mohammed, represented by the requesting user) | Provides content, approves each phase gate, owns admin credentials. |
| **Developer / AI Engineering Assistant** | Produces phase deliverables, implements, tests, and deploys per approved documents. |

**Change control:** Any change to scope (§4) after Phase 1 approval is recorded as a change request in the relevant phase document, with impact on risks and success criteria noted, and requires stakeholder approval.

**Phase gating:** No phase begins until the previous phase's deliverable is explicitly approved.

---

## 12. Assumptions & Constraints

### Assumptions

- CV details in §5 are accurate and approved for public display (except referee contact details).
- No professional profile photo or project imagery is currently available → `ZM` monogram fallback is used.
- Render.com free tier is acceptable for v1.0, including ephemeral storage behaviour.
- A GitHub repository will be created/provided by the owner before Phase 6.

### Constraints

- Work is confined to the `zamzam-portfolio` workspace.
- Development PC may be behind a workplace proxy/firewall (R-01).
- Production runtime pinned to PHP 8.3 and Node 20 regardless of local versions.
- No paid third-party services in v1.0.

---

## 13. Phase 1 Exit Criteria / Approval Gate

| # | Exit Criterion | Status |
|---|---|---|
| 1 | CV asset verified present and non-empty (`assets/Zamzam_Mohammed_CV.pdf`, 50,167 bytes). | ✅ Done |
| 2 | Git repository initialised and status checked. | ✅ Done (`master`, no commits yet) |
| 3 | `.gitignore` configured for OS, editor, Laravel, PHP, Vite, and SQLite artefacts. | ✅ Done |
| 4 | Project Plan (this document) completed. | ✅ Done |
| 5 | Environment feasibility checks performed and recorded (§6.3). | ✅ Done |
| 6 | Stakeholder approval to proceed to **Phase 2: Requirements Analysis** (`docs/02-srs.md`). | ✅ Approved 2026-11-28 |

---

*End of Phase 1 Project Plan.*
