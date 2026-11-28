# Phase 2 — Software Requirements Specification (SRS)

**Project:** Zamzam Mohammed — ICT Professional Portfolio
**Document ID:** `docs/02-srs.md`
**Version:** 1.0 (Approved)
**Date:** 2026-11-28
**SDLC Phase:** 2 of 7 — Requirements Analysis
**Source of truth:** [`docs/01-project-plan.md`](01-project-plan.md) (Phase 1, approved 2026-11-28; baseline commit `13104c8`)
**Status:** ✅ Approved by stakeholder on 2026-11-28, including all recorded design decisions and the defaults for OD-1 to OD-8

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Requirements](#2-requirements)
   - [2.1 User Personas & Roles](#21-user-personas--roles)
   - [2.2 Functional Requirements](#22-functional-requirements)
   - [2.3 Non-Functional Requirements](#23-non-functional-requirements)
   - [2.4 High-Level Conceptual Data Entities](#24-high-level-conceptual-data-entities)
   - [2.5 Acceptance Criteria & Traceability Matrix](#25-acceptance-criteria--traceability-matrix)
3. [Assumptions, Dependencies & Open Decisions](#3-assumptions-dependencies--open-decisions)
4. [Phase 2 Exit Criteria / Approval Gate](#4-phase-2-exit-criteria--approval-gate)

---

## 1. Introduction

### 1.1 Purpose

This SRS turns the approved Phase 1 scope into numbered, testable requirements. It is the contract for Phase 3 (Design), Phase 4 (Implementation) and Phase 5 (Testing). Every requirement here traces back to an in-scope item in the Project Plan §4.1. Nothing out of scope in Plan §4.2 is introduced.

### 1.2 Conventions

| Term | Meaning |
|---|---|
| **shall** | Mandatory requirement; failure blocks release. |
| **should** | Recommended; may be deferred only with recorded stakeholder approval. |
| **Priority** | MoSCoW: **M** = Must, **S** = Should, **C** = Could. |
| **Verification** | **PHPUnit** = automated test (unit/feature); **Browser QA** = manual or tool-assisted check in a real browser (Lighthouse, axe, DevTools); **Both** = both are required. |
| **Phase** | SDLC phase in which the requirement is verified (4 = developer tests during implementation, 5 = Testing & QA, 6 = Production verification). |

### 1.3 Glossary

| Term | Definition |
|---|---|
| **Owner / Admin** | Zamzam Mohammed (or a delegate) authenticated in the Filament `/admin` panel. |
| **Visitor** | Any unauthenticated user of the public site. |
| **Active CV** | The PDF served by the CV download endpoint: the admin-uploaded CV if one is present, otherwise the bundled default `assets/Zamzam_Mohammed_CV.pdf`. |
| **`ZM` monogram** | A generated placeholder showing the initials "ZM" on a brand-coloured background. Used when no profile photo or project image exists. |
| **Honeypot** | A hidden form field that humans never fill in. If it has a value, the submission came from a bot. |
| **KDPA** | Kenya Data Protection Act, 2019. |
| **Idempotent seeding** | Seeders that can run any number of times without creating duplicates or overwriting existing records. |

### 1.4 Route Inventory (proposed; finalised in Phase 3)

| Method | Path | Purpose | Auth |
|---|---|---|---|
| GET | `/` | Public portfolio (single page) | Public |
| GET | `/cv` | Download active CV PDF | Public |
| POST | `/contact` | Submit contact form | Public (CSRF, rate-limited) |
| GET | `/healthz` | Healthcheck for Render | Public, stateless |
| GET/POST | `/admin/*` | Filament 5 admin panel | Authenticated admin |

---

## 2. Requirements

### 2.1 User Personas & Roles

#### Role matrix

| Capability | Public Visitor / Recruiter | Portfolio Owner / Admin |
|---|---|---|
| View public portfolio `/` | ✅ | ✅ |
| Download active CV | ✅ | ✅ |
| Submit contact form | ✅ (rate-limited) | ✅ (rate-limited) |
| Access `/admin` | ❌ (redirected to `/admin/login`) | ✅ |
| Manage profile, CV, skills, experience, education, projects, referees | ❌ | ✅ |
| Read and manage contact messages | ❌ | ✅ |
| See private referee contact fields | ❌ (never rendered) | ✅ (admin only) |
| Register an account | ❌ (no public registration) | ❌ (single seeded admin) |

#### Persona P-1: Public Visitor / Recruiter (unauthenticated)

| Attribute | Description |
|---|---|
| **Who** | Recruiters, HR officers, IT managers, SMEs, schools, clinics and local businesses in the Mombasa region. |
| **Goals** | Assess Zamzam's ICT competence in under a minute, download the CV, and make contact. |
| **Context** | Mostly on mobile phones over 4G or mobile data; some on office desktops. |
| **Key needs** | Fast load, clear headline, categorised skills, credible experience and education, one-click CV, simple contact form. |
| **Restrictions** | Read-only access to public content. Can create only contact messages, subject to validation, honeypot and rate limiting. |

#### Persona P-2: Portfolio Owner / Admin (authenticated)

| Attribute | Description |
|---|---|
| **Who** | Zamzam Mohammed. One admin account only. |
| **Goals** | Keep the portfolio up to date without code changes. Replace the CV, add projects, read and handle enquiries. |
| **Context** | Desktop or mobile browser on `/admin`. Basic technical skills; not a developer. |
| **Access model** | Single admin user created by an idempotent seeder from environment variables (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`). **No public registration and no self-service password reset** (outbound email is out of scope, Plan §4.2). Panel access is limited to the configured admin account. |

---

### 2.2 Functional Requirements

#### A. Public Portfolio (`/`)

| ID | Requirement | Priority |
|---|---|---|
| **FR-01** | **Single-page layout & navigation.** The system shall serve the public portfolio at `GET /` as one page. Sections appear in this order: Hero → Profile → Skills → Experience → Projects → Education → Interests → Referees → Contact → Footer. A sticky header shall hold the owner's name or monogram, anchor links to each rendered section, a **Download CV** button and the theme toggle (FR-17). Anchor links shall scroll smoothly to their section, except when `prefers-reduced-motion` is set. | M |
| **FR-02** | **Hero & Quick Summary.** The hero shall show the owner's name (the page's only `<h1>`), professional title, location, a one- to two-sentence summary, and two CTAs: **Download CV** (FR-12) and **Contact Me** (scrolls to FR-10). If a profile photo has been uploaded, it shall be shown with descriptive `alt` text. Otherwise the system shall show the **`ZM` monogram fallback**, which must never appear as a broken image. All values come from the Profile entity. | M |
| **FR-03** | **Professional Profile (About).** The system shall show the owner's longer professional summary plus contact quick facts: location, email as a `mailto:` link and phone as a `tel:+254746666074` link. | M |
| **FR-04** | **Categorised Skills.** The system shall show skills grouped by category, in this default order: *Hardware & Software Support*, *Networking & Surveillance*, *Data & Information Systems*. Categories and items follow the admin-defined sort order. Only skills marked visible are shown, and a category with no visible skills is not rendered. | M |
| **FR-05** | **Practical Attachment Experience.** The system shall list visible Experience entries in the admin-defined order. Each shows role or title (e.g., "ICT Practical Attachment"), organisation and period (when provided) and a bulleted list of duties. If organisation or period is empty, that line shall be left out rather than shown as blank or "null". | M |
| **FR-06** | **Education Timeline.** The system shall show Education entries as a vertical timeline, newest first by default (admin-orderable). Each shows qualification, institution (when provided) and period or status (e.g., "2024 – Present", "Completed 2021"). | M |
| **FR-07** | **Projects Showcase (modular).** The system shall show **published** projects in the admin-defined order as cards: title, short description, technology or skill tags, optional external link and image. A project without an image shall show the **`ZM` monogram fallback**. External links shall open in a new tab with `rel="noopener noreferrer"`. **If there are no published projects, the Projects section and its nav link shall not be rendered**, so the page has no empty headings or placeholder cards. | M |
| **FR-08** | **Interests.** The system shall list the owner's interests (seeded: *Online research & emerging technology trends*, *Web design and development*, *Problem-solving and continuous reading*). They are stored on the Profile entity and edited in Profile management (FR-20). If the list is empty, the section and its nav link shall not be rendered. | M |
| **FR-09** | **Referees (privacy-restricted).** The system shall show the **name and title/organisation only** of each referee marked public (seeded: *Muniir Abubakar — IT Manager*; *Thomas Kombo — Kenya Coast National Polytechnic*), followed by this exact note: *"Direct contact details available upon request or via the downloadable CV."* plus a Download CV link. Referee phone numbers and emails **shall never** be included in any public response (HTML, JSON, meta tags, data attributes, Livewire payloads or the page source). If no referees are public, the section and its nav link shall not be rendered. | M |
| **FR-10** | **Contact Section.** The system shall show a Contact section with the owner's email (`mailto:`), phone (`tel:`) and location, the contact form (FR-13 to FR-16) and the KDPA data-minimisation notice (NFR-14). | M |
| **FR-11** | **Footer.** The system shall show a footer with © *current year* Zamzam Mohammed, repeated quick links to rendered sections, a Download CV link and a "Back to top" link. | M |

#### B. CV Download

| ID | Requirement | Priority |
|---|---|---|
| **FR-12** | **Active CV download endpoint.** `GET /cv` shall return the **active CV** as follows: (a) if the admin has uploaded a CV (FR-21) and that file exists in storage, serve it; (b) otherwise serve the bundled default `assets/Zamzam_Mohammed_CV.pdf`. The response shall be HTTP 200 with `Content-Type: application/pdf` and `Content-Disposition: attachment; filename="Zamzam_Mohammed_CV.pdf"`. If a recorded upload is missing from storage (e.g., after a Render free-tier restart), the system shall fall back silently to the bundled default and never return a 404 or 500 for this reason. | M |

#### C. Contact Form

| ID | Requirement | Priority |
|---|---|---|
| **FR-13** | **Contact form & server-side validation.** The form shall collect: **name** (required, 2–100 chars), **email** (required, valid email format, ≤ 255 chars), **subject** (optional, ≤ 150 chars) and **message** (required, 10–5,000 chars). Validation shall run on the server whatever the client does. Input is trimmed, and all output is escaped when rendered (public or admin). Submissions require a valid CSRF token. Errors appear inline next to each field and keep the visitor's input. | M |
| **FR-14** | **Spam honeypot.** The form shall include a visually hidden honeypot field, hidden from assistive technology (`aria-hidden`, `tabindex="-1"`, `autocomplete="off"`). If it holds any value, the system shall **discard the submission without saving it** and show the normal success message, so bots get no signal. | M |
| **FR-15** | **IP rate limiting.** The system shall accept at most **3 submissions per client IP per rolling 10-minute window**. Accepted submissions and honeypot-trapped submissions count toward the limit; submissions rejected by validation do not. Once the limit is reached, further submissions shall be rejected without saving and the visitor shall see an accessible message saying they can try again in *N* minutes. Non-JavaScript POSTs get HTTP **429**. Client IPs shall be resolved correctly behind Render's proxy (trusted proxies). | M |
| **FR-16** | **Persistence & feedback.** A valid, non-honeypot, non-rate-limited submission shall create **exactly one** `ContactMessage` record in SQLite with status *unread*. The visitor shall then see a success confirmation and the form shall be cleared. Success and error messages shall be announced to screen readers via an ARIA live region (NFR-08). | M |

#### D. Theme & Navigation

| ID | Requirement | Priority |
|---|---|---|
| **FR-17** | **Light/Dark theme toggle.** The system shall provide a theme toggle in the header. On first visit the theme follows `prefers-color-scheme`. Once the visitor picks a theme, it shall be saved in `localStorage` and applied before first paint on later visits, with no flash of the wrong theme. The toggle shall expose its state to assistive technology (`aria-pressed` or an equivalent accessible label). | M |
| **FR-18** | **Mobile navigation drawer.** Below the tablet breakpoint (< 768 px), the header links shall collapse behind a menu button that opens a navigation drawer. The drawer shall: show `aria-expanded` on its button, trap focus while open, close on Escape, on backdrop tap and on choosing a link, and return focus to the menu button when closed. | M |

#### E. Admin Panel (`/admin` — FilamentPHP 5 + Livewire 4)

| ID | Requirement | Priority |
|---|---|---|
| **FR-19** | **Admin authentication & access control.** `/admin` shall require login through Filament's login page. Unauthenticated requests to any `/admin` page shall redirect to `/admin/login`. Only the configured admin account may access the panel (`canAccessPanel`). Public registration and password reset shall be **disabled**. The admin shall be able to change their password from a profile page, validated with **`Password::defaults()`** (production rules: at least 12 characters, mixed case, numbers and symbols). The admin can log out, and sessions are invalidated on logout. | M |
| **FR-20** | **Profile management.** The admin shall be able to edit the single Profile record: name, title, location, email, phone, short summary (hero), long summary (about), interests (ordered list) and profile photo (upload, replace or remove; JPG/PNG/WebP, ≤ 2 MB). Removing the photo shall restore the `ZM` monogram fallback on the public site. A Profile record cannot be created or deleted from the UI. | M |
| **FR-21** | **CV management.** The admin shall be able to upload a replacement CV (PDF only, checked by MIME type and extension, ≤ 5 MB), see which CV is active (*Uploaded*, with upload date, or *Bundled default*) and **revert to the bundled default**. Once a new CV is uploaded, `GET /cv` (FR-12) shall serve it straight away. | M |
| **FR-22** | **Skills CRUD.** The admin shall be able to create, read, update, delete and reorder skills. Fields: category (from the three defined categories), name, sort order and a visibility toggle. List view is filterable by category. | M |
| **FR-23** | **Experience CRUD.** The admin shall be able to create, read, update, delete and reorder Experience entries. Fields: title or role, organisation (optional), period label or start/end (optional, with a "Present" option), ordered duty bullet points, sort order and visibility toggle. | M |
| **FR-24** | **Education CRUD.** The admin shall be able to create, read, update, delete and reorder Education entries. Fields: qualification, institution (optional), period or status label, sort order. | M |
| **FR-25** | **Projects CRUD.** The admin shall be able to create, read, update, delete and reorder projects. Fields: title, short description, tags, optional external URL (validated `http/https`), optional image (JPG/PNG/WebP, ≤ 2 MB), sort order and **published** toggle. Unpublished projects shall never appear publicly. | M |
| **FR-26** | **Referees CRUD with public visibility toggle.** The admin shall be able to create, read, update, delete and reorder referees. Fields: name, title/organisation, **private** phone and email (optional, shown in admin only), sort order and an **`is_public`** toggle. Only referees with `is_public = true` appear on the public site, and only their name and title/organisation (FR-09). | M |
| **FR-27** | **Contact Messages inbox.** The admin shall be able to: list messages newest first (columns: name, email, subject, received date, read status); search by name, email or subject; filter by read/unread; open a message to view it in full (opening marks it *read*); mark a message read or unread; and delete messages one at a time or in bulk, with a confirmation step. The admin navigation shall show a badge with the unread count. Messages cannot be created or edited in the admin. | M |

#### F. Operations & Discoverability

| ID | Requirement | Priority |
|---|---|---|
| **FR-28** | **Healthcheck endpoint.** `GET /healthz` shall return HTTP **200** with a JSON body such as `{"status":"ok","database":"ok","timestamp":"<ISO-8601>"}` when the app and its SQLite connection are working. If the database check fails it shall return HTTP **503** with `"status":"error"`. The endpoint shall not require authentication, start a session, set cookies or reveal environment details (versions, paths, stack traces). | M |
| **FR-29** | **SEO & social metadata.** The public page shall include a descriptive `<title>`, meta description, canonical URL, Open Graph and Twitter card tags (title, description, URL, image or monogram fallback), `lang="en"` and semantic HTML5. `/admin` shall send `noindex, nofollow`. | S |

---

### 2.3 Non-Functional Requirements

#### Performance

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-01** | **Mobile load performance.** The public page shall load in under 2 seconds on a 4G/mobile-data profile. | Lighthouse (mobile, simulated 4G throttling): **LCP ≤ 2.0 s**, **CLS ≤ 0.1**, **TBT ≤ 200 ms**, Performance score **≥ 85**. | M |
| **NFR-02** | **Optimised asset bundling.** Front-end assets shall be built with Vite in production mode: minified, content-hashed filenames, unused Tailwind classes purged, no render-blocking third-party scripts or CDN fonts (self-hosted fonts or system stack). | Public JS ≤ **50 KB** gzipped; CSS ≤ **30 KB** gzipped; total page weight ≤ **500 KB** excluding the CV PDF. `/build/*` assets get long-lived cache headers. | M |
| **NFR-03** | **Server responsiveness.** | Warm-instance TTFB for `/` ≤ **500 ms**; `/healthz` ≤ **200 ms**. Production uses config, route, view and Filament component caching. | S |

#### Responsiveness

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-04** | **Responsive layout, zero horizontal overflow.** The public site and the admin panel shall be usable at every common viewport size. | At **375 px** (mobile), **768 px** (tablet) and **1280 px+** (desktop), plus a 320 px minimum: `document.documentElement.scrollWidth ≤ clientWidth` (no horizontal scroll); touch targets ≥ **44 × 44 px** on mobile; text readable without zooming. | M |

#### Accessibility

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-05** | **WCAG 2.1 AA contrast in both themes.** | Text contrast ≥ **4.5:1** (large text ≥ 3:1); UI components and focus indicators ≥ **3:1**, in **both light and dark** modes. axe DevTools reports 0 contrast violations. | M |
| **NFR-06** | **Semantic structure & landmarks.** | One `<header>`, `<nav>` (labelled), `<main>` and `<footer>`; exactly one `<h1>`; no skipped heading levels; a "Skip to content" link as the first focusable element; meaningful `alt` text (decorative images use `alt=""`); `lang="en"`. | M |
| **NFR-07** | **Keyboard navigation & focus management.** | Every interactive element is reachable and usable by keyboard in a logical order; focus is always visible; the drawer meets FR-18; no keyboard traps outside the open drawer; animations respect `prefers-reduced-motion`. | M |
| **NFR-08** | **Accessible form feedback.** | Contact form results are announced through an ARIA live region (`role="status"` for success, `role="alert"` for errors); each field has a `<label>`; errors are linked with `aria-describedby` and `aria-invalid`. Lighthouse Accessibility **≥ 90** (target 95) in both themes. | M |

#### Security & Privacy

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-09** | **OWASP security headers.** Every web response shall include the headers listed in Plan §4.1-D. | `Content-Security-Policy` (nonce-based for inline theme script; Filament/Livewire allowances set in Phase 3), `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` / `frame-ancestors 'none'`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera, microphone, geolocation disabled), `Strict-Transport-Security` (production only, `max-age ≥ 31536000`). No `X-Powered-By` header. securityheaders.com grade **≥ A** in production. | M |
| **NFR-10** | **CSRF protection.** | Every state-changing web request (contact form, all admin actions) needs a valid CSRF token; a request without one is rejected (HTTP 419). `/healthz` is GET-only and stateless. | M |
| **NFR-11** | **Strict Eloquent mode & mass-assignment safety.** | `Model::shouldBeStrict()` on in local and testing (prevents lazy loading, silently discarded attributes and missing-attribute access). Lazy-loading violations are logged in production. Every model declares explicit `$fillable`. | M |
| **NFR-12** | **Rate limiting.** | Contact form: **3 per IP / 10 min** (FR-15). Admin login: **5 failed attempts per minute** per email + IP (Filament built-in throttling), with a lockout message. Tests confirm both limits. | M |
| **NFR-13** | **Referee phone-number redaction on public routes.** | No public route (`/`, `/cv` headers, `/healthz`, Livewire/JSON payloads, meta tags) contains any referee's phone or email. Referee phone numbers **are not seeded**. An automated test creates a referee with a known dummy phone and email and checks neither appears in the `/` response. | M |
| **NFR-14** | **KDPA data minimisation & notice.** | The form collects only name, email, optional subject and message. **IP address and user agent are not stored** with messages (the IP is used only in the transient rate-limit cache key). A short notice next to the submit button states: what is collected, why (to respond to the enquiry), that the data is not shared with third parties, and how to request deletion (email the owner). Default retention: delete when no longer needed, at most 12 months. | M |
| **NFR-15** | **Secrets, configuration & transport security.** | `APP_DEBUG=false` and `APP_ENV=production` in production; no secrets in Git (`.env`, `APP_KEY`, admin credentials come from Render environment variables); HTTPS forced behind Render's proxy; session cookies are `Secure`, `HttpOnly` and `SameSite=Lax`; no default admin password in production (admin creation is skipped with a logged warning if `ADMIN_PASSWORD` is unset). | M |
| **NFR-16** | **Secure file uploads.** | Uploads are validated by MIME type, extension and size (CV: PDF ≤ 5 MB; images: JPG/PNG/WebP ≤ 2 MB); stored under random filenames on a storage disk that is never executed as PHP; SVG and HTML uploads rejected. | M |

#### Maintainability & Build Parity

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-17** | **Runtime/build parity.** | `composer.json` declares `"php": "^8.3"` and **`config.platform.php = "8.3.0"`**, so local PHP 8.4 resolves the same dependencies as the PHP 8.3 Docker image. Docker build stage pinned to Node 20; `composer.lock` and `package-lock.json` committed; `.gitattributes` normalises line endings (LF) across Windows and Linux. | M |
| **NFR-18** | **PSR-12 code style via Laravel Pint.** | `pint.json` uses the `psr12` preset; `vendor/bin/pint --test` reports **0** violations before every phase-gate commit. | M |
| **NFR-19** | **Automated testing.** | PHPUnit feature and unit tests cover every FR marked *PHPUnit* or *Both* in §2.5. Suite runs against in-memory SQLite; **100% pass rate** required at the Phase 5 and Phase 6 gates. | M |
| **NFR-20** | **Browser support.** | Latest two stable versions of Chrome, Edge, Firefox, Safari (macOS/iOS) and Samsung Internet; Chrome for Android. | S |

#### Deployment & Persistence Resilience

| ID | Requirement | Measure / Threshold | Priority |
|---|---|---|---|
| **NFR-21** | **Idempotent startup migrations & conditional seeding.** On every container start the system shall run `migrate --force` and then **conditional** seeders that create default records **only if missing** (`firstOrCreate` semantics). It shall never truncate, drop or overwrite existing data. | Running migrate + seed twice in a row gives **no errors and no duplicate rows**, and keeps admin edits on persistent storage. After a Render free-tier restart (empty filesystem), the default Profile, Skills, Experience, Education, Interests, public Referees and admin user are recreated, and `GET /cv` serves the bundled default CV, so **default CV data is never lost**. *(Accepted limitation, Plan R-02: admin edits, uploads and contact messages made since the last restart are lost on the free tier.)* | M |
| **NFR-22** | **Observability & safe failure.** | Logs go to `stderr` for the Render log stream; production error pages never show stack traces or secrets; `/healthz` reflects database health (FR-28) so Render can restart unhealthy instances. | M |

---

### 2.4 High-Level Conceptual Data Entities

> [!NOTE]
> This is a **requirements-level** model: entities, required fields and rules only. Exact column types, indexes, migrations, ERD diagrams and wireframes are Phase 3 deliverables (`docs/03-design.md`). All entities include created/updated timestamps.

```mermaid
erDiagram
    USER ||--o{ PROFILE : "administers (single)"
    PROFILE ||--o{ SKILL : "displays"
    PROFILE ||--o{ EXPERIENCE : "displays"
    PROFILE ||--o{ EDUCATION : "displays"
    PROFILE ||--o{ PROJECT : "displays"
    PROFILE ||--o{ REFEREE : "displays"
    CONTACT_MESSAGE }o--|| USER : "read by"
```

*(The relationships are conceptual: in v1.0 there is a single owner, so foreign keys may be unnecessary. Phase 3 decides.)*

| # | Entity | Purpose | Required fields (requirements level) | Key rules |
|---|---|---|---|---|
| E-1 | **User** | Admin login identity. | name, email (unique), password (hashed), remember token | Exactly one admin, seeded from env vars; panel access limited to the configured admin email; no public registration (FR-19). |
| E-2 | **Profile** | Single record holding owner identity, public contact details, interests and active CV. | name, title, location, email, phone, short summary, long summary, interests (ordered list), photo path (nullable), uploaded CV path (nullable), CV uploaded-at (nullable) | Singleton (one row); null photo → `ZM` monogram; null or missing CV file → bundled default (FR-12, FR-20, FR-21). |
| E-3 | **Skill** | One competency within a category. | category (one of 3 defined), name, sort order, is visible | Grouped by category on the public page (FR-04, FR-22). |
| E-4 | **Experience** | Work or attachment entry. | title/role, organisation (nullable), period label or start/end (nullable, "Present" allowed), duties (ordered list), sort order, is visible | Empty optional fields left out when rendered (FR-05, FR-23). |
| E-5 | **Education** | Qualification on the timeline. | qualification, institution (nullable), period/status label, sort order | FR-06, FR-24. |
| E-6 | **Project** | Showcase item. | title, short description, tags (list), external URL (nullable), image path (nullable), sort order, is published | Only published projects shown; zero published → section hidden (FR-07, FR-25). |
| E-7 | **Referee** | Professional reference. | name, title/organisation, phone (nullable, **private**), email (nullable, **private**), sort order, is public | Public output limited to name + title/organisation; phone/email admin-only and not seeded (FR-09, FR-26, NFR-13). |
| E-8 | **ContactMessage** | Visitor enquiry. | name, email, subject (nullable), message, read at (nullable → unread) | No IP or user-agent stored (NFR-14); admin can view, toggle read status and delete only (FR-16, FR-27). |

**Seed data (default content, from Plan §5):** Profile (verified details), 9 Skills across 3 categories, 1 Experience (ICT Practical Attachment, 5 duties), 3 Education entries (Diploma in ICT 2024–Present; KCSE 2021; KCPE 2017), 3 Interests, 2 public Referees (names/titles only), 1 admin User (from env), **0 Projects** (unless supplied — see Open Decision OD-2).

---

### 2.5 Acceptance Criteria & Traceability Matrix

#### 2.5.1 Functional Requirements

| FR | Plan ref | Acceptance Criteria (PASS if all true; otherwise FAIL) | Verification | Phase | Phase 1 SC |
|---|---|---|---|---|---|
| FR-01 | §4.1-A | `GET /` returns 200; sections appear in the specified order; every nav anchor matches an existing section `id`; no nav link points to a hidden section. | Both | 4, 5 | SC-01 |
| FR-02 | §4.1-A | Hero contains name in the only `<h1>`, title, location, summary, CV and Contact CTAs. With no photo, the monogram element is present and there is no `<img>` with an empty or broken `src`. With a photo, an `<img>` with non-empty `alt` is present. | Both | 4, 5 | SC-01 |
| FR-03 | §4.1-A | Profile section shows long summary, location, `mailto:Zamzammoha100@gmail.com` and `tel:+254746666074`. | PHPUnit | 4, 5 | SC-01 |
| FR-04 | §4.1-A | The 3 categories render in default order with their seeded skills; a hidden skill is absent; a category with no visible skills is not rendered. | PHPUnit | 4, 5 | SC-01 |
| FR-05 | §4.1-A | Attachment entry renders with all 5 duties; with organisation/period empty, no blank line or "null" text appears; hidden entries are absent. | PHPUnit | 4, 5 | SC-01 |
| FR-06 | §4.1-A | 3 education entries render, newest first, with the correct period labels. | PHPUnit | 4, 5 | SC-01 |
| FR-07 | §4.1-A | With 0 published projects, neither the section nor its nav link is in the HTML. With 1 published and 1 unpublished, only the published one renders; an image-less project shows the monogram; external links carry `target="_blank" rel="noopener noreferrer"`. | Both | 4, 5 | SC-01 |
| FR-08 | §4.1-A | The 3 seeded interests render; with an empty list the section and nav link are absent. | PHPUnit | 4, 5 | SC-01 |
| FR-09 | §4.1-A, R-04 | Public referee names and titles render with the exact note text and a CV link; a non-public referee is absent; referee phone and email are absent from the response body (see NFR-13). | PHPUnit | 4, 5 | SC-05 |
| FR-10 | §4.1-A/B | Contact section has email, phone, location, the form and the KDPA notice. | PHPUnit | 4, 5 | SC-01 |
| FR-11 | §4.1-A | Footer shows the current year, quick links, CV link and back-to-top link. | PHPUnit | 4, 5 | SC-01 |
| FR-12 | §2.2 CTA-1 | (a) No upload: `GET /cv` → 200, `application/pdf`, attachment filename `Zamzam_Mohammed_CV.pdf`, body size = 50,167 bytes (bundled file). (b) After upload: serves the uploaded file. (c) Upload recorded but file deleted from storage: still 200 with the bundled default. | PHPUnit | 4, 5 | SC-02 |
| FR-13 | §4.1-B | Missing or invalid name/email/message, or values over length limits, produce field errors and no record; old input is kept; a request without a CSRF token → 419. | PHPUnit | 4, 5 | SC-03 |
| FR-14 | §4.1-B, R-03 | Submission with the honeypot filled → success response shown, **0** new records. Honeypot field has `aria-hidden="true"` and `tabindex="-1"`. | PHPUnit | 4, 5 | SC-03 |
| FR-15 | §4.1-B, R-03 | 3 valid submissions from one IP are accepted; the 4th within 10 minutes is rejected (429 for plain POST, or inline limit message) and creates no record; once the window passes (time travelled in test), submissions are accepted again; validation failures do not use up the quota. | PHPUnit | 4, 5 | SC-04 |
| FR-16 | §2.2 CTA-2 | A valid submission creates exactly 1 record with read-at null, shows a success message inside a live region, and clears the form. | Both | 4, 5 | SC-03 |
| FR-17 | §4.1-A | With no saved preference, the theme matches OS setting; toggling switches theme and persists across reload; no flash of incorrect theme on reload; toggle exposes state accessibly. | Browser QA | 5 | SC-11 |
| FR-18 | §4.1-A | At 375 px the menu button is visible and links are hidden; the drawer opens with `aria-expanded="true"`, traps focus, closes on Escape, backdrop and link click, and returns focus to the button. | Browser QA | 5 | SC-09 |
| FR-19 | §4.1-C, R-09 | Unauthenticated `GET /admin` → redirect to `/admin/login`; correct credentials → dashboard; a non-admin user is denied (403); `/admin/register` and password-reset routes → 404; a weak new password fails `Password::defaults()` validation; logout ends the session. | PHPUnit | 4, 5 | SC-06 |
| FR-20 | §4.1-C | Admin edits profile fields and they appear on `/`; uploading a photo replaces the monogram; removing it brings the monogram back; no create/delete action exists for Profile. | Both | 4, 5 | SC-06 |
| FR-21 | §4.1-C | Uploading a valid PDF makes `GET /cv` serve it; a non-PDF or > 5 MB file is rejected; "Revert to default" makes `GET /cv` serve the bundled file; active CV status is shown. | Both | 4, 5 | SC-02, SC-06 |
| FR-22 | §4.1-C | Admin can create, edit, reorder, hide and delete a skill; changes show on `/`. | PHPUnit | 4, 5 | SC-06 |
| FR-23 | §4.1-C | Admin can create, edit, reorder, hide and delete experience entries and duties; changes show on `/`. | PHPUnit | 4, 5 | SC-06 |
| FR-24 | §4.1-C | Admin can create, edit, reorder and delete education entries; changes show on `/`. | PHPUnit | 4, 5 | SC-06 |
| FR-25 | §4.1-C | Admin can create, edit, publish/unpublish, reorder and delete projects; invalid URL or image is rejected; publishing the first project makes the section appear on `/`. | Both | 4, 5 | SC-06 |
| FR-26 | §4.1-C, R-04 | Admin can CRUD referees, including private phone/email; toggling `is_public` off removes the referee from `/`; private fields are never shown on `/`. | PHPUnit | 4, 5 | SC-05, SC-06 |
| FR-27 | §4.1-C | Inbox lists messages newest first; search and filter work; viewing marks a message read; mark unread works; single and bulk delete (with confirmation) remove records; unread badge count is correct; no create/edit action exists. | Both | 4, 5 | SC-03, SC-06 |
| FR-28 | §4.1-D | `GET /healthz` → 200 JSON `status: ok`, `database: ok`, response has no `Set-Cookie` header; with the DB made unavailable in the test → 503 `status: error`; no version or path data in the body. | PHPUnit | 4, 5, 6 | SC-07 |
| FR-29 | §4.1-A | `/` has title, meta description, canonical URL, OG and Twitter tags, `lang="en"`; `/admin/login` sends `noindex`. | PHPUnit | 4, 5 | SC-01 |

#### 2.5.2 Non-Functional Requirements — Verification Summary

| NFR | Verification | Phase | Phase 1 SC / Risk |
|---|---|---|---|
| NFR-01 | Browser QA (Lighthouse mobile, 4G throttling) | 5, 6 | SC-10 |
| NFR-02 | Browser QA (Network panel, build output sizes) | 5 | SC-10 |
| NFR-03 | Browser QA / curl timing | 6 | SC-07 |
| NFR-04 | Browser QA (DevTools device modes 320/375/768/1280) | 5 | SC-09 |
| NFR-05 | Browser QA (axe DevTools, both themes) | 5 | SC-09 |
| NFR-06 | Both (PHPUnit HTML assertions + axe) | 4, 5 | SC-09 |
| NFR-07 | Browser QA (keyboard-only walkthrough) | 5 | SC-09 |
| NFR-08 | Both (PHPUnit attribute assertions + screen-reader spot check + Lighthouse) | 4, 5 | SC-09 |
| NFR-09 | Both (PHPUnit header assertions + securityheaders.com) | 4, 5, 6 | SC-08 |
| NFR-10 | PHPUnit | 4, 5 | SC-03 |
| NFR-11 | PHPUnit (strict mode active in test env) | 4, 5 | SC-12 |
| NFR-12 | PHPUnit | 4, 5 | SC-04, R-03, R-09 |
| NFR-13 | PHPUnit | 4, 5 | SC-05, R-04 |
| NFR-14 | Both (schema/record assertions + notice text visible) | 4, 5 | R-04 |
| NFR-15 | Both (config tests + production env review) | 5, 6 | SC-15, R-09, R-11 |
| NFR-16 | PHPUnit (fake uploads) | 4, 5 | R-09 |
| NFR-17 | Inspection (`composer.json`, Dockerfile, lockfiles) + Docker build | 4, 6 | R-06, R-07 |
| NFR-18 | Tooling (`pint --test`) | 4, 5 | SC-12 |
| NFR-19 | Tooling (`php artisan test`) | 4, 5, 6 | SC-12 |
| NFR-20 | Browser QA (cross-browser smoke test) | 5 | SC-09 |
| NFR-21 | Both (PHPUnit: seed twice, assert counts; container restart test) | 4, 5, 6 | SC-13, R-02 |
| NFR-22 | Both (log channel config + forced-error check in production) | 5, 6 | SC-14 |

#### 2.5.3 Coverage Check

- Every in-scope item in Plan §4.1 (A–D) maps to at least one FR or NFR. ✅
- Every Phase 1 success criterion (SC-01 to SC-15) is covered by at least one FR or NFR. ✅
- No out-of-scope item from Plan §4.2 (email notifications, CAPTCHA, multi-admin, blog, i18n, analytics, payments, external DB) is required by this SRS. ✅

---

## 3. Assumptions, Dependencies & Open Decisions

### 3.1 Assumptions

- Verified CV details (Plan §5) are approved for public display, except referee contact details.
- Interests are managed as part of the Profile (FR-08, FR-20). This meets the Plan §4.1-C "Interests" admin requirement without a separate entity.
- Filament 5's built-in login throttling meets NFR-12 for `/admin/login`.

### 3.2 Dependencies

- Laravel 13, FilamentPHP 5 and Livewire 4 stable releases are available through Composer from this network (Plan R-01, R-06).
- Docker Desktop daemon running before Phase 4 container work (Plan R-08).

### 3.3 Open Decisions (resolved)

> **Resolution (2026-11-28):** The stakeholder accepted the **default** for every decision below (OD-1 to OD-8). These defaults are now binding v1.0 requirements.

| ID | Decision | Default (✅ accepted) |
|---|---|---|
| **OD-1** | **Email notifications for new contact messages?** This is **out of scope** in Plan §4.2 (no SMTP provider, no cost). Adding it needs a recorded change request, a mail provider (e.g., Resend, Mailgun, Gmail SMTP app password) and new FR/NFR items. | **No.** Messages are saved and viewed in `/admin` only. |
| **OD-2** | **Initial projects to seed?** For each: title, short description, tags, optional link or image. | **None.** Projects section hidden until the owner publishes one (FR-07). |
| **OD-3** | **Practical Attachment details:** organisation name and period (dates) for the ICT Practical Attachment. | Show "ICT Practical Attachment" with duties only; organisation/period left out (FR-05). |
| **OD-4** | **KCSE/KCPE school names** for the Education timeline. | Institution left out; qualification and year shown (FR-06). |
| **OD-5** | **Profile summary wording:** approve a short (hero) and long (about) summary drafted from the CV in Phase 3, or provide your own text. | Draft text written in Phase 3 for your approval. |
| **OD-6** | **Profile photo:** supply a professional photo now, or launch with the `ZM` monogram. | Launch with the monogram; photo can be uploaded via `/admin` any time. |
| **OD-7** | **Admin email:** which email address the seeded admin account should use (`ADMIN_EMAIL`). | `Zamzammoha100@gmail.com`; password set only via env var. |
| **OD-8** | **Message retention period** for the KDPA notice. | At most 12 months (NFR-14). |

> [!NOTE]
> **Document naming:** The Phase 3 deliverable is **`docs/03-design.md`**. The Plan §10 roadmap reference has been updated to match (previously `docs/03-system-design.md`).

---

## 4. Phase 2 Exit Criteria / Approval Gate

| # | Exit Criterion | Status |
|---|---|---|
| 1 | Phase 1 baseline committed (`13104c8` — `docs(phase-1): initialize workspace, CV asset, and project plan`). | ✅ Done |
| 2 | Personas and role matrix defined (§2.1). | ✅ Done |
| 3 | Functional requirements numbered and testable (**FR-01 to FR-29**). | ✅ Done |
| 4 | Non-functional requirements with measurable thresholds (**NFR-01 to NFR-22**). | ✅ Done |
| 5 | Conceptual data entities defined (**8 entities**). | ✅ Done |
| 6 | Acceptance criteria and traceability matrix complete (§2.5). | ✅ Done |
| 7 | Open decisions OD-1 to OD-8 answered or defaults accepted. | ✅ Defaults accepted 2026-11-28 |
| 8 | Stakeholder approval to proceed to **Phase 3: System & UI Design** (`docs/03-design.md`). | ✅ Approved 2026-11-28 |

---

*End of Phase 2 Software Requirements Specification.*
