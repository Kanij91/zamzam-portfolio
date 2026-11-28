# Phase 5 — Testing & Quality Assurance Report

**Project:** Zamzam Mohammed — ICT Professional Portfolio  
**Document ID:** `docs/04-test-report.md`  
**Version:** 1.0  
**Date:** 2026-11-28  
**SDLC Phase:** 5 of 7 — Testing & QA  
**Baseline Commit:** `c431af9` (`feat(phase-4c): add Filament 5 admin panel, Docker/Render blueprint, and admin tests`)  
**Inputs:** [`docs/01-project-plan.md`](01-project-plan.md) · [`docs/02-srs.md`](02-srs.md) · [`docs/03-design.md`](03-design.md)  
**Status:** Ready for Phase 6 (Deployment) pending stakeholder sign-off

---

## 1. Executive QA Summary

| Verification Gate | Result | Evidence / Metrics |
|---|---|---|
| **Automated PHPUnit Suite** | ✅ Passed | **35 passed (307 assertions)** against in-memory SQLite (`Model::shouldBeStrict()` active). |
| **Code Style (`pint --test`)** | ✅ Passed | `{"tool":"pint","result":"passed"}` — 0 PSR-12 / `declare(strict_types=1)` violations. |
| **Vite Production Build (`npm run build`)** | ✅ Passed | CSS `55.16 kB` (`12.03 kB` gzip) ≤ 30 kB target · JS `2.43 kB` (`0.91 kB` gzip) ≤ 50 kB target · self-hosted Inter font `68.33 kB` · built in `779 ms`. |
| **Container File & Line-Ending Audit** | ✅ Passed | `docker/entrypoint.sh`, `docker/nginx.conf`, `docker/php.ini`, `docker/supervisord.conf` all verified Unix **LF** (zero CRLF bytes). |
| **Live Browser QA (Manual Stakeholder)** | ✅ Passed | Stakeholder manually verified the live application on `http://127.0.0.1:8091`: public portfolio UI, referee privacy notice, theme toggle, CV download, `ContactForm` submission, and `/admin` login. *(Automated Chrome DevTools MCP subagent was blocked due to missing `DevToolsActivePort` and skipped per stakeholder direction.)* |
| **Docker Container Build & Smoke Test** | ⏳ Deferred to Pre-Deploy / Phase 6 | Local Docker Desktop daemon was not running (`docker info` returned client-only output). Deferred to pre-deploy local `docker build` (if Docker Desktop is started) and Render.com's remote Docker build in Phase 6. |

### Environment Notes
- **Runtime parity:** Local PHP `8.4.27` vs. production Docker `php:8.3-fpm-alpine`. `composer.json` pins `"config.platform.php": "8.3.0"` and Symfony packages are locked to `v7.4.*` (PHP 8.3 compatible).
- **Local database reset:** SQLite (`database/database.sqlite`) was freshly migrated and re-seeded (`php artisan migrate:fresh --seed`) at the end of Phase 5, confirming clean default state (`users: 1`, `profiles: 1`, `skills: 9`, `experiences: 1`, `education: 3`, `projects: 0`, `referees: 2`, `contact_messages: 0`).
- **Pre-deploy note:** Because Docker Desktop was stopped during Phase 5, full container startup (`entrypoint.sh` → `migrate --force` → `db:seed --force` → `model:prune` → `optimize` → Nginx/PHP-FPM) will be validated during the Phase 6 Docker build/Render deployment smoke test.

---

## 2. Requirements Traceability & Verification Matrix

### 2.1 Functional Requirements (`FR-01` – `FR-29`)

| ID | Requirement Summary | Verification Method | Evidence / Test Coverage | Status |
|---|---|---|---|---|
| **FR-01** | Single-page layout, section order, nav anchors match rendered sections | PHPUnit + Manual Browser | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`; manual browser check | ✅ Verified |
| **FR-02** | Hero `<h1>`, title, location, summary, CTAs, `ZM` monogram fallback | PHPUnit + Manual Browser | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`; manual browser check | ✅ Verified |
| **FR-03** | Professional Profile long summary, `mailto:` and `tel:` E.164 links | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`, `PhoneNumberTest::test_converts_local_kenyan_number_to_e164` | ✅ Verified |
| **FR-04** | Categorised skills grouped in order; hidden skills/empty categories omitted | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`, `test_hidden_skills_and_null_experience_metadata_are_handled_cleanly` | ✅ Verified |
| **FR-05** | Practical attachment duties; null organisation/period omitted cleanly | PHPUnit | `PortfolioPageTest::test_hidden_skills_and_null_experience_metadata_are_handled_cleanly` | ✅ Verified |
| **FR-06** | Education timeline with qualification, optional institution, period | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`, `PortfolioResourcesTest::test_education_resource_crud` | ✅ Verified |
| **FR-07** | Projects hidden when 0 published; published cards + safe external links | PHPUnit | `ProjectsVisibilityTest::test_projects_section_and_nav_link_are_hidden_when_no_published_projects_exist`, `test_only_published_projects_render_with_monogram_fallback_and_safe_links` | ✅ Verified |
| **FR-08** | Interests list on Profile; hidden when empty | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics` | ✅ Verified |
| **FR-09** | Public referees (name/position only) + privacy note + CV link | PHPUnit + Manual Browser | `RefereePrivacyTest::test_public_page_renders_public_referees_without_private_email`; manual browser check | ✅ Verified |
| **FR-10** | Contact section with direct links, form, and KDPA notice | PHPUnit + Manual Browser | `ContactFormTest::test_contact_messages_table_stores_no_ip_or_user_agent_and_renders_kdpa_notice`; manual browser check | ✅ Verified |
| **FR-11** | Footer with current year, quick links, CV link, back-to-top | PHPUnit | `PortfolioPageTest` (`portfolio/sections/footer.blade.php` rendered in `GET /` response) | ✅ Verified |
| **FR-12** | `GET /cv/download` serves upload or falls back silently to bundled PDF; `/cv` 301 | PHPUnit + Manual Browser | `CvDownloadTest` (all 4 test methods); manual browser check | ✅ Verified |
| **FR-13** | Server-side validation, input preservation, CSRF protection | PHPUnit | `ContactFormTest::test_livewire_contact_form_validates_without_consuming_rate_limit`, `test_non_js_fallback_endpoint_persists_and_enforces_429_rate_limit` | ✅ Verified |
| **FR-14** | Honeypot silently discards without DB write while counting toward quota | PHPUnit | `ContactFormTest::test_honeypot_silently_discards_message_while_counting_toward_rate_limit` | ✅ Verified |
| **FR-15** | IP rate limit (3 per 10 min); validation failures excluded; 429 non-JS | PHPUnit | `ContactFormTest` (Livewire + non-JS fallback + time-travel reset tests) | ✅ Verified |
| **FR-16** | Valid submission creates 1 unread `ContactMessage`, clears form, live region | PHPUnit + Manual Browser | `ContactFormTest`; manual browser check | ✅ Verified |
| **FR-17** | Light/dark theme toggle + `localStorage` persistence + FOUC-free head script | Manual Browser | Stakeholder manual browser verification (`resources/js/theme.js` + nonce'd `<head>` script) | ✅ Verified |
| **FR-18** | Mobile navigation drawer (`< 768 px`), `aria-expanded`, focus trap, Esc/backdrop | Code Inspection | Implemented in `resources/js/nav-drawer.js` & `resources/views/components/nav-drawer.blade.php` *(automated mobile drawer QA skipped; spot-check in Phase 6)* | ⚠️ Verified by inspection |
| **FR-19** | `/admin` auth gate, no register/reset, mixed-case email login, password defaults | PHPUnit + Manual Browser | `AdminAccessTest` (all 4 test methods); manual `/admin` login check | ✅ Verified |
| **FR-20** | `ManageProfile` edits profile fields reflected on `/` | PHPUnit | `ManageProfileTest::test_admin_can_update_profile_upload_cv_and_revert_to_bundled_cv` | ✅ Verified |
| **FR-21** | CV PDF upload, validation, active status display, revert to bundled default | PHPUnit | `ManageProfileTest::test_admin_can_update_profile_upload_cv_and_revert_to_bundled_cv` | ✅ Verified |
| **FR-22** | `SkillResource` CRUD, category filter, visibility toggle | PHPUnit | `PortfolioResourcesTest::test_skill_resource_crud` | ✅ Verified |
| **FR-23** | `ExperienceResource` CRUD with `duties` repeater | PHPUnit | `PortfolioResourcesTest::test_experience_resource_crud` | ✅ Verified |
| **FR-24** | `EducationResource` CRUD | PHPUnit | `PortfolioResourcesTest::test_education_resource_crud` | ✅ Verified |
| **FR-25** | `ProjectResource` CRUD & `is_published` toggle controlling `/` | PHPUnit | `PortfolioResourcesTest::test_project_resource_publish_toggle_controls_public_visibility` | ✅ Verified |
| **FR-26** | `RefereeResource` CRUD with `is_public` toggle & admin-only `private_email` | PHPUnit | `PortfolioResourcesTest::test_referee_resource_saves_private_email_without_leaking_publicly` | ✅ Verified |
| **FR-27** | `ContactMessageResource` unread badge, view marks read, toggle, delete, no create/edit | PHPUnit | `ContactMessageResourceTest::test_contact_message_inbox_badge_view_marks_read_toggle_and_delete` | ✅ Verified |
| **FR-28** | `GET /healthz` stateless 200 JSON (`ok`) & 503 JSON (`error`) without leaks | PHPUnit | `HealthCheckTest::test_healthcheck_returns_stateless_ok_json`, `test_healthcheck_returns_503_when_database_probe_fails` | ✅ Verified |
| **FR-29** | SEO title/description/canonical/OG/Twitter tags; `/admin` `noindex, nofollow` | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics`, `AdminAccessTest::test_authenticated_admin_can_access_dashboard_and_widgets` | ✅ Verified |

### 2.2 Non-Functional Requirements (`NFR-01` – `NFR-22`)

| ID | Requirement Summary | Verification Method | Evidence / Notes | Status |
|---|---|---|---|---|
| **NFR-01** | Mobile load performance (LCP ≤ 2.0 s, Perf ≥ 85) | Phase 6 Lighthouse | Deferred to live Render HTTPS URL in Phase 6 | ⏳ Phase 6 |
| **NFR-02** | Vite production bundle sizes (CSS ≤ 30 KB, JS ≤ 50 KB gzipped) | Vite Build Output | `app.css` **12.03 kB** gzip; `app.js` **0.91 kB** gzip | ✅ Verified |
| **NFR-03** | Server responsiveness & production caching | Phase 6 + Inspection | `docker/entrypoint.sh` runs `optimize` & `filament:optimize`; TTFB measured in Phase 6 | ⏳ Phase 6 |
| **NFR-04** | Responsive layout across mobile/tablet/desktop | Manual Browser + Code Inspection | Tailwind responsive grid/flex utilities; manual UI verified locally; formal `scrollWidth` & 320 px check in Phase 6 | ⚠️ Partial (Phase 6 audit) |
| **NFR-05** | WCAG 2.1 AA contrast in light & dark modes | Design Tokens + Phase 6 axe | Palette contrast ratios computed in `docs/03-design.md` §3.5.2; axe audit on live URL in Phase 6 | ⚠️ Partial (Phase 6 audit) |
| **NFR-06** | Semantic HTML landmarks, single `<h1>`, skip link, `lang="en"` | PHPUnit | `PortfolioPageTest::test_public_portfolio_renders_seeded_content_and_semantics` | ✅ Verified |
| **NFR-07** | Keyboard navigation, focus rings, reduced motion | Code Inspection + Phase 6 | `:focus-visible` ring & `prefers-reduced-motion` rules in `resources/css/app.css` | ⚠️ Partial (Phase 6 audit) |
| **NFR-08** | Accessible form feedback (`role="status"`, `role="alert"`, `aria-describedby`) | PHPUnit + Manual Browser | `contact-form.blade.php` live regions & labels; manual form test passed | ✅ Verified |
| **NFR-09** | OWASP security headers & two-profile CSP | PHPUnit + Phase 6 | `SecurityHeadersTest` (all 3 tests); `securityheaders.com` scan in Phase 6 | ✅ Local / ⏳ Prod |
| **NFR-10** | CSRF protection | Code Inspection + Laravel Web Group | Web & Filament routes protected by `PreventRequestForgery`; `/healthz` stateless | ✅ Verified |
| **NFR-11** | `Model::shouldBeStrict(!prod)` & explicit `$fillable` | PHPUnit + Code Inspection | Enabled in `AppServiceProvider`; entire 35-test suite runs under strict mode | ✅ Verified |
| **NFR-12** | Contact & admin login rate limiting | PHPUnit | `ContactFormTest` (3/10 min); Filament `Login` built-in `rateLimit(5)` | ✅ Verified |
| **NFR-13** | Zero referee phone numbers (no column in v1.0) & private email redaction | PHPUnit + Manual Browser | `RefereePrivacyTest` (`Schema::hasColumn` false + redaction); `PortfolioResourcesTest` | ✅ Verified |
| **NFR-14** | KDPA data minimisation (no IP/UA columns, 12-month `MassPrunable`, notice) | PHPUnit + Manual Browser | `ContactFormTest::test_contact_messages_table_stores_no_ip_or_user_agent_and_renders_kdpa_notice`, `ContactMessagePruningTest` | ✅ Verified |
| **NFR-15** | Production secrets via env, HTTPS scheme, secure cookies | Code Inspection + Phase 6 | `.env` gitignored; `URL::forceScheme('https')` in prod; Render env vars in `render.yaml` | ✅ Local / ⏳ Prod |
| **NFR-16** | Secure file uploads (PDF ≤ 5 MB private disk; images ≤ 2 MB) | PHPUnit + Code Inspection | `ManageProfileTest`; MIME/size rules on `ManageProfile` & `ProjectResource` | ✅ Verified |
| **NFR-17** | PHP 8.3 platform pin (`8.3.0`), Node 20 Docker stage, LF `.gitattributes` | Inspection | `composer.json`, `composer.lock`, `Dockerfile`, `.gitattributes`, `docker/*` LF check | ✅ Verified |
| **NFR-18** | PSR-12 + `declare_strict_types` via Laravel Pint | Tooling | `php vendor/bin/pint --test` → `passed` (0 violations) | ✅ Verified |
| **NFR-19** | PHPUnit automated test suite (100% pass) | Tooling | `php artisan test` → **35 passed (307 assertions)** | ✅ Verified |
| **NFR-20** | Cross-browser support | Phase 6 Browser Spot Check | To be spot-checked against live Render HTTPS URL | ⏳ Phase 6 |
| **NFR-21** | Idempotent migrations & conditional seeding | PHPUnit + CLI | `IdempotentSeedingTest`; CLI double-seed check passed | ✅ Verified |
| **NFR-22** | Stderr logging, safe error views, `/healthz` DB readiness | PHPUnit + Config Inspection | `HealthCheckTest` (200 & 503), themed `errors/{404,429,500,503}.blade.php`, `render.yaml` `LOG_CHANNEL=stderr` | ✅ Verified |

---

## 3. Defects Found & Resolved Log

| ID | Phase / Stage | Defect Description | Root Cause & Resolution | Status |
|---|---|---|---|---|
| **DEF-01** | 4B Verification | Non-JS `POST /contact` redirected to `http://localhost#contact` instead of `http://localhost/#contact`. | `route('home')` omitted the trailing slash. Updated `ContactController` to redirect to `url('/#contact')`. | ✅ Resolved |
| **DEF-02** | 4B Verification | `PortfolioPageTest` `assertDontSee('null')` matched Livewire's serialized `"status":null` JSON snapshot. | Scoped the assertion directly to the rendered `<section id="experience">…</section>` HTML fragment. | ✅ Resolved |
| **DEF-03** | 4C Verification | Fatal PHP error on `ContactMessageResource::$navigationBadgeTooltip` property type. | Filament 5.12 `Resource` declares `string\|Htmlable\|null`. Updated property type to `string\|Htmlable\|null`. | ✅ Resolved |
| **DEF-04** | 4C Verification | `ExperienceResource` Livewire CRUD test failed validation on `data.duties.0.duty`. | Filament 5 `Repeater::simple()` hydrates nested `['duty' => '...']` items in raw Livewire state before dehydrating back to a flat string array. Updated `PortfolioResourcesTest` `fillForm` payload and added flat-array DB assertion. | ✅ Resolved |

**Open Defects:** **0** (all automated tests and Pint checks pass after the final edits).

---

## 4. Phase 6 Production Readiness Checklist

1. **Commit & Push to GitHub:**
   - Commit Phase 5 deliverables (`docs/04-test-report.md` and new Phase 5 regression tests) on `main`.
   - Confirm `.env` and `database/database.sqlite` remain untracked (`git status` clean) and push `main` to the remote GitHub repository.
2. **Pre-Deploy Container Check (Recommended if Docker Desktop is started):**
   - Run `docker build -t zamzam-portfolio:qa .` and smoke-test `/healthz`, `/`, `/cv/download`, and `/admin/login` on port `8088:8080`.
3. **Render.com Blueprint Deployment (`render.yaml`):**
   - Connect the GitHub repository on Render.com using `render.yaml` (`runtime: docker`, `plan: free`, `region: frankfurt`, `healthCheckPath: /healthz`).
   - Set the three `sync: false` secrets in the Render dashboard:
     - `APP_KEY`: valid Laravel `base64:...` key (`php artisan key:generate --show`).
     - `APP_URL`: assigned `https://<service>.onrender.com` URL.
     - `ADMIN_PASSWORD`: strong password (≥ 12 chars, mixed case, numbers, symbols).
4. **Post-Deploy Production Smoke & Audit Checks:**
   - Verify `GET /healthz` returns `200 OK` JSON (`{"status":"ok","database":"ok",...}`).
   - Verify `GET /` renders over HTTPS, theme toggle persists, `GET /cv/download` downloads `Zamzam_Mohammed_CV.pdf`, and `/admin` login works.
   - Run Lighthouse (mobile) and `securityheaders.com` against the live HTTPS URL to close `NFR-01`, `NFR-03`, `NFR-04`, `NFR-05`, `NFR-07`, `NFR-09`, and `NFR-20`.

---

*End of Phase 5 Testing & Quality Assurance Report.*
