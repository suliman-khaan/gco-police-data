# GCO Police Data — Development Plan

> Execution plan for the build described in [GCO-Police-Data-Plugin-Plan.md](GCO-Police-Data-Plugin-Plan.md) (the agreed spec, "the spec" below).
> The spec says **what** we build; this file says **in what order, on which branch, and when it's done**.
> Status: **draft for review** · created 2026-11-16

---

## 1. Repository & branching

| Branch | Purpose | Contains dev/AI files? |
|---|---|---|
| `main` | Release-only. Every commit is a tagged release (`vX.Y.Z`). This is what gets zipped and deployed to IONOS. | **Never** |
| `development` | Integration branch. All work lands here first. | Yes |
| `feature/<milestone>-<topic>` | One per task group below, cut from `development`, merged back with `--no-ff`. | Yes |

**Rules**
- Nothing is ever committed directly on `main`. Releases go through `bash dev/scripts/release.sh X.Y.Z`, which merges `development` and strips every path in [`.release-exclude`](../../.release-exclude) (`dev/`, `.claude/`, `CLAUDE.md`, `AGENTS.md`, `tests/`, composer/phpcs config, …).
- A local `pre-commit` / `pre-merge-commit` hook blocks dev-only files on `main` even if someone merges by hand. Install once per clone: `bash dev/scripts/install-hooks.sh`. (Hooks are local only — if we add a GitHub remote, add the same check as a CI job / branch protection.)
- **Never merge `main` into `development`** — `main`'s history deletes the dev files, so that merge would delete them on `development`. Hotfixes are made on `development` (or `hotfix/*` cut from it) and released as a patch version.
- Repo root **is** the plugin root, so a release zip is just `git archive --prefix=gco-police-data/ -o gco-police-data-X.Y.Z.zip vX.Y.Z`.
- Versions: `0.x` during the build; `1.0.0` = go-live.

## 2. Environment & tooling (Milestone 0)

| Item | Choice | Notes |
|---|---|---|
| Local WordPress | LocalWP (or `wp-env` if Docker is available) | PHP 8.1, WordPress 7.1, WooCommerce, Porto + WPBakery (licensed copies from the client) |
| Staging | IONOS staging or a clone of the live site | Needed for the page migration and client sign-off — **confirm with client** |
| Coding standard | PHPCS + WordPress Coding Standards (`composer` dev dependency, dev-only) | `gco_pd_` prefix, text domain `gco-police-data` |
| Tests | PHPUnit for the pure classes (Validator, Calculator, Importer mapping, SVG chart); manual QA checklist (spec §12) for UI | Fixtures built from the real template: Derbyshire FOI row + 43-force NPCC 2025/26 Q4 |
| XLSX | SimpleXLSX (MIT), vendored in `includes/lib/` with its licence file | Not via composer at runtime — main must work with no `vendor/` |

**Pre-flight checks on the live host (before Milestone 1 ends):** PHP ≥ 8.1, `zip` + `simplexml` extensions, `max_input_vars`, which page cache is active (WP Rocket? IONOS cache?), which SEO plugin is active (FAQ schema duplication — see §5).

## 3. Milestones

Each milestone = one or more feature branches → merged to `development` → tagged release to `main` where it's worth deploying to staging.

### M0 — Project setup · `feature/m0-setup` · ½ day
- [ ] Plugin bootstrap `gco-police-data.php` (header, constants, PHP/WP version guard with admin notice, autoloader, main instance)
- [ ] `uninstall.php` skeleton (respects "delete all data" setting)
- [ ] composer dev deps (PHPCS/WPCS, PHPUnit), `phpcs.xml.dist`, `tests/bootstrap.php`
- [ ] Local site running with Porto/WPBakery/WooCommerce; copy of the live portal + 2–3 force pages for reference
- **Done when:** plugin activates/deactivates cleanly on PHP 8.1 with no notices; `phpcs` and `phpunit` run.

### M1 — Data layer · `feature/m1-schema` · 1–1.5 days
- [ ] `class-install.php`: 5 tables via `dbDelta()`, `gco_pd_db_version` + upgrade routine, `gco_manage_police_data` capability → administrators
- [ ] Seed 43 forces from the template's `Forces` sheet (slug, name, country, NPCC name → `aliases`, plus GMP / TVP / Met etc.); auto-link `page_id` by slug match
- [ ] `class-repository.php`: all reads/writes via `$wpdb->prepare()`; referential checks in code (dbDelta does not create foreign keys)
- [ ] `class-validator.php`: value/status pairing, round label `^\d{4}-(0[1-9]|1[0-2])$`, NPCC label `^\d{4}/\d{2} Q[1-4]$`, ranges, `completed_in_sla ≤ apps_completed_12m`
- [ ] Unit tests for the validator
- **Done when:** fresh activation creates tables + 43 forces; re-activation is idempotent; validator tests green.

### M2 — Admin, import & export · `feature/m2-admin`, `feature/m2-import` · 2.5–3 days
- [ ] Admin menu **Police Data** (cap-checked): Rounds, NPCC Quarters, Forces, Import, Settings
- [ ] Rounds / Quarters list: create, draft ↔ published, delete (draft only)
- [ ] Round editor grid (43 rows): value + status per metric, FOI ref, response date, PDF picker; live validation in `admin.js`. **Save per row / as one JSON field** so ~730 inputs don't hit `max_input_vars` (default 1000)
- [ ] Forces screen: name, slug, aliases, linked page dropdown, active
- [ ] Importer (`.xlsx` + `.csv`): detect `FOI Data` / `NPCC Data` sheets; map by exact header; skip blank pre-formatted rows; convert Excel serial dates; case-insensitive statuses (`Actual` / `Estimate` / `Not provided`); match force by name or alias; match `PDF File Name` against the media library; ignore the `% Completed Within SLA` column (recalculated — optionally warn if it disagrees)
- [ ] Preview table: new / changed / unchanged / error per row; duplicate force in a round rejected; commit writes to **draft** only
- [ ] Upload hardening per spec §8 (type check, 2 MB, 1,000 data rows, temp file only)
- [ ] Exporter: round(s) / quarter(s) → same template format; CSV-injection-safe
- [ ] Settings: show PDF link publicly (off), delete data on uninstall (off)
- **Done when:** the template round-trips (import → export → re-import = "unchanged"); NPCC Q4 import matches all 43 forces; non-admin gets no access to any screen or handler.

### M3 — Calculations & cache · `feature/m3-calculator` · 1.5 days
- [ ] `class-calculator.php`: ranks (ties share, `not_provided` unranked), leaderboard (% within SLA desc, tie → more completed), top/bottom 5 per metric, national stats (NPCC + FOI), force rank, NPCC change vs previous quarter, change vs previous round, trend series, coverage
- [ ] `class-cache.php`: snapshot storage, versioned cache key, page-cache purge (`rocket_clean_post` / `rocket_clean_domain` when present) for the portal + linked force pages
- [ ] Rebuild on publish/unpublish of **either** an FOI round or an NPCC quarter, and on force edits
- [ ] Unit tests against fixtures: national % within SLA = **70.67%**, holders = **476,079**; ties; fewer than 43 forces; missing-latest-round fallback
- **Done when:** all calculator tests green; publishing shows the summary ("38 of 43 forces, 6 figures not provided").

### M4 — Shortcodes & front-end components · `feature/m4-shortcodes` · 2 days
- [ ] `class-shortcodes.php`: the 11 shortcodes from spec §7, reading the snapshot only (max one `get_option` per view)
- [ ] Templates in `templates/`, overridable from `{theme}/gco-police-data/`
- [ ] `front.css` (~6 KB) / `front.js` (~3 KB, no jQuery): live search with inline JSON + aliases, tabs, A–Z filter; enqueued only when a shortcode renders
- [ ] `class-svg-chart.php`: inline SVG trend chart + accessible table fallback
- [ ] Badges & empty states: Actual / Estimate / Not provided — never "0"
- [ ] *(Recommended, small)* register the shortcodes as WPBakery elements (`vc_map`) so the client can place them without typing shortcodes
- **Done when:** every shortcode renders on a test page with fixture data, on desktop and mobile, with no PHP notices and nothing enqueued on non-police pages.

### M5 — Portal page rebuild · `feature/m5-portal` · 1.5–2 days
- [x] New **draft** page built in WPBakery, matching the client mockup section by section (spec §7 order); live `/police-firearms-licensing` untouched — draft page ID 9795, slug `police-firearms-licensing-draft`
- [x] Reuse the blog template's carousel for Applications & Install posts — `porto_tb_posts`, pinned to the category's current 2 posts by ID; switch to the `tax`/`terms` filter once there are more
- [x] FAQs + FAQPage schema (only if the SEO plugin doesn't already output it) — confirmed Yoast only emits FAQ schema for its own block, not `vc_toggle`; added `[gco_police_faq_schema]`
- [x] Placeholder copy where the client hasn't supplied intro / "How we research" / FAQs — marked inline with `<!-- GCO Police Data: placeholder copy, pending client review -->`
- **Done when:** client signs off the draft on staging — **open**, needs staging access and client review (§7.5).

### M6 — Force page template & migration · `feature/m6-force-pages` · 4–5 days (was 2)

**Decision (16 Nov 2026):** every force page is rendered by **one plugin template**, following the client's force-page mockup. Per-force text lives in fields on the force record, not in WPBakery layouts. Not a custom post type: the existing WordPress pages stay as containers, so their URLs, titles, Yoast meta and internal links are unchanged. The page content becomes `[gco_force_page]`. A layout change is made once, in the template, and applies to all 43 forces.

**Mockup sections → source of each**

| # | Section | Source |
|---|---|---|
| 1 | Breadcrumb + hero: "{Force} Firearms Licensing", intro, background photo, crest | Breadcrumb from Yoast when present, else our own; intro/photo/crest = **force fields** (photo falls back to a default in Settings) |
| 2 | Jump nav: Contact · GP Medical · Recent Comments · Current Waiting Times · FAQs | Generated; a tab is dropped when its section is empty |
| 3 | Sidebar: Contact Details & General Information | **Force fields**: unit name, address, phone, email, licensing webpage URL |
| 4 | Sidebar: GP Medical Assessments | **Force field** (intro + checklist), falling back to a shared default text in Settings |
| 5 | "Firearms Licensing in {area}": area description | **Force field** (text) + auto sentence from FOI holders ("5,670 shotgun and 1,684 firearm certificate holders…") |
| 6 | Previous and Current Applicant Reports (3 quote cards) | **Force field**, repeatable: quote, application type, month, source |
| 7 | Current Waiting Times: FOI ref + date, 5-row table | Plugin data (latest FOI response) |
| 8 | Reported Shotgun Grant Times: previous vs latest round bars + change box | Plugin data. New **horizontal bar chart** (inline SVG, accessible table); hidden with fewer than 2 rounds |
| 9 | National Firearms Licensing Overview: rank X/43, holders, received, completed | Plugin data (latest NPCC quarter) |
| 10 | Preparing for Your Firearms Security Inspection (image + "View Gun Cabinets") | **Shared** text/image/button in Settings, with `{force}` placeholder |
| 11 | Frequently Asked Questions – {Force} (two columns) | **Force field**, repeatable Q/A; one FAQPage JSON-LD (reuse the portal FAQ markup) |
| 12 | Related Guides and Articles | Reuse `[gco_police_guides]`; IDs from Settings, overridable per force |

**Tasks**
- [x] **Data:** table `gco_force_profiles` (one JSON document per force, so new fields need no schema change); `DB_VERSION` 3. Field list, sanitising and completeness in `GCO_PD_Profile`.
- [x] **Admin:** Police Data → **Force Pages** lists every force (page, template/old layout, what is filled) with an **Edit content** screen in 7 tabs. It has media pickers, add/remove/reorder rows (providers, quotes, FAQs), an unsaved-changes warning, a cap + nonce check, per-type sanitising (`wp_kses` for rich text), and View/Edit page links. Saving purges that page's cache.
- [x] **Shared defaults** (Force Pages → Shared defaults): default hero photo, tagline, GP text + checklist + link, the security-inspection block (text, image, products, button), related-guide IDs and the disclaimer. `{force}` is replaced per page.
- [x] **Render:** `[gco_force_page force="auto" part="all|hero|body"]` (also a WPBakery element) builds the page from `templates/force-page/*.php` (theme-overridable). Every section hides when empty; the H1 and breadcrumb use the page title, so SEO titles are unchanged.
- [x] **Data sections:** waiting-times table with change, FOI ref + date; bar chart of the last 4 rounds + change box; full history table; NPCC overview cards; holders sentence that updates with each round.
- [x] **Assets:** force-page CSS in `front.css` (jump nav with scroll highlight, sidebar layout, quote cards, bar chart). Below 1024px the sidebar moves under the main content; no horizontal scroll at 375px.
- [x] **Linking:** Hampshire slug variant, and the linker now also picks up forces saved with `page_id = 0`. All 21 existing pages link.
- [x] **Migration tool:** `wp gco-pd force-pages status | migrate [--force=slug|--all] [--apply] [--overwrite] [--keep-content] | restore --force=slug`.
  - Dry run unless `--apply`. Before the first change the old content and its WPBakery CSS are kept in `_gco_pd_pre_m6_content` / `_gco_pd_pre_m6_css` (plus a WordPress revision); `restore` puts both back.
  - Dry run on all 21 pages (local copy): every section recognised (contact, area, applicant checklist, GP providers, quotes, FAQs, review dates); waiting times, national context and guides are skipped because the data now generates them.
  - The shared inspection text, products and disclaimer are taken from the first migrated page, with every name variant replaced by `{force}`.
- [x] **Pilot on the local copy:** Derbyshire migrated and checked at desktop and phone width.
- [ ] **Rollout on live:** install the release, run `migrate --force=derbyshire` (dry run, then `--apply`) → client sign-off → `migrate --all --apply` → review each page against its backup.
- [ ] **Shared defaults on live** (needs the media library): default hero photo, inspection image, related-guide IDs, GP "more about" link.
- **Out of scope (per the quote):** the ~22 forces that have no page today. The template and data cover them, so the client only needs to create a page, add `[gco_force_page]` and fill the profile fields. Creating and writing those pages is quoted separately if asked.
- [x] **Tests:** extractor (8 tests on a page in the real layout), bar chart (2). All 105 unit tests pass. Sanitising checked against the live code (scripts, `javascript:` links, bad emails/dates stripped; save is idempotent).
- **Done when:** all 21 existing pages render the template with their original text carried into fields (nothing lost, the report reviewed); each page's sections hide cleanly when empty; the portal, search and A–Z link to every force with a page; and the client has signed off Derbyshire before the batch.

### M7 — Real data, QA & launch · `release/1.0.0` · 2 days
- [ ] Load the client's real FOI data (arrives end of November) + any earlier rounds/quarters for trends
- [~] Full QA checklist (spec §12): **done on the local copy** (results below); repeat on live with real data
- [~] PageSpeed before/after: assets verified (nothing on non-police pages, JS deferred, 5.4 KB + 2.6 KB gzipped); run PageSpeed itself on live
- [x] Short admin guide for Emma: **Police Data → Help** screen inside the plugin; README rewritten (install, shortcodes, WP-CLI, hooks)
- [x] `wp gco-pd portal create|apply|restore` puts the new portal on the live page with a backup (`apply --page=4180`)
- [x] `v0.3.0` built for live testing (install the zip, run the dry-run migrations)
- [ ] Release `v1.0.0` → zip → install on live → publish rounds → `portal apply` → force-page migration → purge caches
- **Done when:** live portal and force pages show published data; client confirms.

**QA run, local copy, 16 Nov 2026**

| Spec §12 item | Result |
|---|---|
| Derbyshire FOI row: values, statuses, date, ref | pass (32 days, Actual, 11 Jun 2026, 01/FOI/26/008471/V) |
| NPCC Q4: 43 forces, 70.67%, 476,079; GMP / Met / TVP aliases | pass |
| Blank / Not provided: shown as such, unranked, not 0 in averages | pass |
| Mismatch rows rejected with a message; duplicate force in a round rejected | pass |
| Estimate badge; draft round never visible | pass |
| Publish updates snapshot and bumps the cache version | pass; **WP Rocket purge not testable locally, check on live** |
| Missing from latest round: last figures kept, labelled; ties share rank; fewer than 43 forces | pass |
| Search: partial names, aliases, keyboard, Escape, no-match | pass |
| Non-admin (shop manager, logged-out): 8 screens and 16 handlers denied even with a valid nonce; admin refused without nonce or via GET | pass |
| Malicious uploads: PHP renamed .xlsx/.csv, .php, double extension, .exe, over 2 MB; CSV formula injection on export | pass |
| Mobile 375 px, real Porto theme: portal and force page, no page-level scroll, tables scroll inside their cards | pass |
| No plugin assets on non-police pages (home, about, shop category, blog, FAQ, guides, old portal) | pass |
| Cost per view | force page: 1 plugin query (the other 61 are the WooCommerce product grid); portal: 0 |

Found and fixed during QA: invalid `font-family` declaration (browsers dropped it), editor screens denied by WordPress (menu hiding), `page_id = 0` forces never auto-linked.

### M8 — Extra FOI figures, percentages and shared departments · `feature/m8-extra-figures` (from client feedback, 16 Nov 2026)

Emma (client) raised three points; all three are built, optional and off by default for visitors.

| Feedback | What was built |
|---|---|
| "We asked for application volumes, outstanding applications, backlog ages and service standards. Publish them? The spreadsheet must account for them." | 20 new optional FOI columns (blue headers) in the template and importer: applications received/completed + period, outstanding + oldest outstanding (days), backlog age bands (up to 3 / 3-6 / 6-12 / over 12 months) with one unit and one status, service standard (wording, days, % met). Same Actual / Estimate / Not provided rule per figure. Stored from the first round that has them. **Public only when switched on** (4 tick-boxes in Settings: volumes, outstanding, backlog, standards), so the client can decide later. Force pages get an "Applications, Backlog & Service Standards" section; portal stat cards `outstanding` and `standard`. Round editor gets a second tab. |
| "Some forces give percentages rather than numbers." | Backlog bands have a Count or Percentage unit per row. Percentages are validated (0-100, should add to about 100), shown as given with a note, and **never summed into counts**. "Met standard %" is a percentage by nature; a bare value of 1 or less is read as a fraction (Excel stores 82% as 0.82) with a notice in the preview. Percentages for other figures: not built (ask the client which, if any). |
| "Shared departments: same data against both forces, but no double counting in national statistics." | `shared_group` on each force (Police Data > Forces). Per figure, forces in a group that carry the **same** value are counted once in national totals and averages (NPCC holders/applications/% within SLA, FOI waiting-time averages, new extras); **different** values all count. Each force keeps its own page and rank, and shows a "shares a department with ..." note. Snapshot reports forces vs licensing departments ("Across 41 forces (39 licensing departments)"). The import preview warns when a group disagrees with itself. |

- [x] DB version 4 (new response columns, `forces.shared_group`); old rows and old spreadsheets keep working (new headers optional)
- [x] Spreadsheet: new template with the blue column group, dropdowns, validation, red mismatch cells, amber warnings (percentages not adding to 100, counts not adding to outstanding), instruction rows for all three topics, Forces-sheet reference column
- [x] Tests: 123 unit tests pass; end-to-end QA on the local copy: 35 checks (import preview, commit, re-import = unchanged, export then re-import = unchanged, old template still imports, national figures with a shared department, switches off = nothing public)
- [ ] **Client to confirm:** which forces share a department; which of the four groups to publish; whether any figure other than the backlog arrives as a percentage; the exact wording and bands of the new FOI questions (the age bands and the service-standard fields are our reading of "backlog ages" and "service standards")

### M9 — FOI data by application type, per-type service standards, online/post · `feature/m9-by-type` · **BUILT** (requirements confirmed by the client 18 Nov 2026)

**Status:** built and tested on the local copy; version 0.5.0. The data sheet (template v3) is the single source of truth and is built together with the plugin so nothing is done twice.

#### 1. What the client confirmed

| # | Client answer | Decision |
|---|---|---|
| 1 | Five application types: new shotgun grants, new firearm grants, shotgun renewals, firearm renewals, firearm variations | Same five as the waiting-time metrics (`sg_grant`, `fac_grant`, `sg_renew`, `fac_renew`, `variation`). Variations are **firearm certificates only** |
| 2 | Volumes (received, completed, outstanding) **per type**; outstanding also has **one overall total** (shotgun and firearm together, no separate shotgun/firearm totals); **backlog age bands are overall** | Per-type rows in a new sheet; the existing overall `Applications Received / Completed` and `Outstanding Applications` stay as the overall totals; the M8 backlog bands stay as built |
| 3 | Service standards: target days and % completed within target for **new grants, renewals, variations**; % "where recorded". Client's six exact headers (below) | Six columns exactly as proposed. No status columns: a number means Actual, blank means Not provided (a range goes in Notes). Replaces the single M8 service-standard fields |
| 4 | Whether each force accepts **online** applications for new grants, renewals and variations; whether any must still be **submitted by post** | Three Yes/No columns for online (per category) and **one overall Yes/No** for post, with specifics in Notes |
| 5 | Capture everything even if not published straight away | All collected; every group stays behind a Settings switch, all off by default |
| 6 | Shared departments: Bedfordshire + Cambridgeshire + Hertfordshire; Norfolk + Suffolk; Staffordshire + West Midlands; Surrey + Sussex | Already supported (data, not code). Entered on the Forces screen; listed as a reference on the template's Forces sheet |

Service-standard headers (exact): `New Grants - Target Processing Time (Days)` · `New Grants - Completed Within Target (%)` · `Renewals - Target Processing Time (Days)` · `Renewals - Completed Within Target (%)` · `Variations - Target Processing Time (Days)` · `Variations - Completed Within Target (%)`

#### 2. Spreadsheet (template v3)

- **"FOI Data"** (one row per force per round): everything from M8 except the five single service-standard columns, plus the six service-standard columns, `Online Applications - New Grants / Renewals / Variations` (Yes/No) and `Postal Applications Still Required` (Yes/No), before Notes and PDF.
- **New sheet "FOI Application Types"** (one row per force per application type, 5 rows per force per round): `Round | Police Force | Application Type | Received | Received Status | Completed | Completed Status | Outstanding | Outstanding Status`. Dropdowns, red mismatch cells, duplicate check on Round + Force + Type.
- v1 and v2 files keep importing (every new column and the new sheet are optional).

#### 3. Data model (DB version 5)

- `gco_responses`: `std_grant_days|pct`, `std_renew_days|pct`, `std_variation_days|pct` (+ derived status), `online_grant|renew|variation` and `post_required` as `ENUM('yes','no') NULL`. The M8 single-standard columns stay in the table, unused (nothing is dropped from a live install).
- New table `gco_response_types` (`round_id`, `force_id`, `app_type`, `received|completed|outstanding` each with `_status`; unique on round + force + type; cascade delete done in the repository).

#### 4. Plugin work

Schema and upgrade · validator (type rows, standards, yes/no) · parser and importer (second sheet, preview section, duplicates, warnings that overall totals differ from the sum of the types) · repository and export (second CSV, header-driven main CSV) · calculator (per-force types block with change, national per-type totals with the shared-department rule, standards averages, online/post counts) · round editor third tab and updated second tab · Settings switches `show_type_volumes` and `show_application_methods` (with the existing `show_standards`) · force page sections and portal stat cards (behind the switches) · Help, README, tests, QA, version 0.5.0.

#### 5. Tests and acceptance

Unit tests (validator, parser, calculator, exporter) plus an end-to-end run on the local copy with template v3 filled with realistic rows (shared group, a force that answered only some types, bad rows): preview, commit, re-import = unchanged, export then re-import = unchanged, national totals count a shared department once, nothing public with all switches off. The earlier suites (data rules, security, M8 extras, unit tests) must still pass.

#### 6. Effort and risks

About 3 to 4 working days. Main risks: the client changing a column after the build starts (mitigated: template v3 is the contract, shown to the client first); an overall total that disagrees with the sum of types (warning only, both kept as given); a type answered for some forces only (missing stays "Not provided", never 0, and national totals say how many forces answered); publishing sensitive figures by accident (everything off by default).

**Done when:** template v3 imports cleanly through the preview, a round round-trips through export and re-import unchanged, national figures count each shared department once, nothing new is visible until its switch is on, and the earlier suites still pass.


#### 7. Result

- [x] Schema v5 (`gco_response_types`, six standards, online/post); the M8 single-standard columns are left in place, unused
- [x] Template v3: `FOI Data` (45 columns, client's six exact headers), new `FOI Application Types` sheet, four shared groups listed on the Forces sheet; headers generated from the plugin's own constants
- [x] Importer reads both sheets (types preview, duplicates, unknown types, overall-vs-types warning, blank main row created when a force only has type rows), exporter writes both (round-trip unchanged), v1 files still import
- [x] Calculator: per-force types block with change, national totals per type counting a shared department once, standards averages, online/post counts (a blank is never "no")
- [x] Round editor: third tab (215 rows, one JSON field, about 79 KB), second tab updated; Settings: six publish switches, all off; force page: by-type table, standards table, how-to-apply strip; portal cards `outstanding` and `online`
- [x] Tests: 138 unit tests; end-to-end QA on the local copy: 43 checks (including the real grid save handler with a by-type payload), plus the earlier suites (data rules 21, security 14, shared-department warning 5) all passing

### M10 — Force page in the blog layout · `feature/blog-layout` · **BUILT** (client request 19–20 Nov 2026)

Client asked for the force pages to follow the new blog template (reference: /where-to-install-a-gun-cabinet) with the FOI data in a sticky sidebar. Content-from-spreadsheet was discussed and **left for later** (separate piece of work, to be scoped and priced if the client wants it).

- Main column opens with a hero card (breadcrumb, tag, "Updated" date, title, intro, photo/crest), then area, waiting times, applications, reports, GP medical, contact, national overview, inspection, FAQs. Guides and sources run full width underneath.
- Sidebar: sticky **FOI at a glance** (five waiting times, shotgun-grant change, NPCC rank / % within 4 months / holders, FOI reference and date, two buttons) and **On this page** links with the active section highlighted. Below 992px: one column, FOI box straight after the hero.
- `[gco_force_page]` is now one row; `part="hero"` renders nothing and `part="body"` renders the whole page, so pages migrated before 0.6.0 keep working. `migrate --apply` moves old two-row pages to the single row (profile fields are only filled when empty).
- Smooth scrolling on force pages (not for reduced-motion users).
- Fixed in the round editor: grid header no longer covers row 1 (grid scrolls in its own box, pinned below the save bar); stored decimals show as whole numbers (`616.00` -> `616`) so saved backlog counts no longer block the next save.
- Portal layout is applied with `wp gco-pd portal apply`; no WP-CLI means no way to apply it from the admin yet (possible follow-up: an admin button).
- Not checked: hero photo / crest (staging has no media), live PageSpeed.

### M11 — Setup screen (no WP-CLI) · `feature/setup-screen` · **BUILT** (live site has no CLI access)

Police Data → Setup does what the WP-CLI commands did, with buttons, and both now share `GCO_PD_Setup`:

- Portal: put the bundled layout on a chosen page (old content kept, restorable; sets the Portal page setting) or create a draft page with it.
- Force pages: preview (reads nothing back, changes nothing), move one or all older pages to the template (fills only empty profile fields, keeps the old content), restore one.
- Create missing pages: draft page with the template, linked to the force, for forces without one; empty pages get the template.
- Help and README point at Setup. Tested locally on South Yorkshire (preview, move, restore) and create-missing (21 drafts); 138 unit tests pass.
- Local note: the 21 test drafts (IDs 9809-9829) are left on the local site to be trashed by hand.

### 0.7.1 — portal hero alignment and incomplete-upload check (from live feedback, 27 Nov 2026)

- Portal hero: the band stays edge to edge but its content now lines up with the sections below (it was a centred 1200px box inside a wider page container); the layout no longer needs a stretched WPBakery row. Older pages with the stretched row keep their look until the layout is re-applied from Setup.
- No empty breadcrumb bar or extra top padding above the portal and force pages (same as the blog template).
- Live showed a fatal error (`GCO_PD_Admin` not found): the `admin/` folder had not been uploaded. The plugin now checks its core files (`required-files.php`) before loading and shows a plain notice naming what is missing, instead of a fatal error that locks wp-admin; activation refuses with the same message. A unit test keeps the list in step with the real class files.

### 0.7.2 — content that was lost when moving old force pages (client comparison of City of London, 27 Nov 2026)

Comparing the old City of London page with the migrated one found written content that the template had no place for:
- Per-force fields: **Waiting times introduction** (the paragraphs above the table) and **National comparison text** (the paragraphs above the national figures), read from old pages by the extractor and shown on the page.
- Shared defaults (all forces): note under the waiting times (the "midpoint of a range" sentence), share prompt ("Know someone applying or renewing ... with {force}?") with the AddToAny share buttons (plain links if AddToAny is not active), and the "Have feedback you wish to share?" invitation under the applicant reports.
- The tagline now shows above the hero intro (it was hidden whenever an intro existed).
- Setup: **Refresh from original** (one force or all) re-reads a moved page's stored original and fills only empty profile fields, so pages moved before 0.7.2 get the new fields without losing anything typed.
- Still intentionally not carried over: the waiting-times table, FOI line and national figure cards (generated from the published data; nothing shows until a round is imported and published), and the guide cards (set the shared guide IDs).

### 0.7.3 — per-force notes and inspection wording (live migration of 20 pages, 27 Nov 2026)

After moving the 20 older live pages, a before/after comparison showed two kinds of per-force wording still lost:
- **Waiting-times notes** in the old FOI box (how the force reported its times, "renewals are not tracked", "converted from weeks to days"): new per-force field **Note under the waiting times (this force)**; it replaces the shared note on that page. The extractor keeps every sentence of the box except the FOI request, date and reference statements (those come from the data). A note identical to the shared one is not stored.
- **Security inspection wording** differed from page to page but the shared text can hold one version: new per-force field **Security inspection text (this force)**, which replaces the shared text on that page; identical-to-shared text is not stored.
- Measured on the 21 old pages in the local copy: of 1,674 sentences, none outside the shared disclaimer and the FOI reference line is dropped any more.
- On pages already moved: Setup > **Refresh moved pages from their originals** fills the two new fields (only empty fields are filled).

### 0.7.4 — keep the theme's grey bar (client request, 27 Nov 2026)

The 0.7.1 spacing fix hid the theme's whole grey bar under the delivery strip. The client wanted the grey bar back and only the white gap below it removed. Portal: the hero starts directly under the grey bar (main content top padding 0). Force pages: grey bar kept, 14px before the hero card.

### 0.7.5 — main police page feedback from the client (28 Nov 2026)

- Hero photo is black and white (the photo is its own layer with a grayscale filter, so any photo set in the hero element works; the green wash and text stay in colour).
- Guide cards: a card that is a page (the shop landing page) stands out from blog articles: green card, shield and "Police approved" badge when it has no photo, white text; `highlight="ID,ID"` on the guides element highlights any other card.
- Stat card label is "Total firearm, shotgun and RFD certificates in England & Wales".
- A-Z list starts collapsed with a hint; a letter or All opens it, clicking the open letter again closes it; the hero's "Browse all" link and "View all" link open the whole list; without JavaScript the full list still shows.
- Next: the individual force page rework (no sidebar, same look as the main page) once the client's comments arrive.

### 0.8.0 — force pages follow the main police page, no sidebar (client request, 28 Nov 2026)

The client found the sidebar made the force pages busy and limited the content width, and asked for the pages to look like the main police page.
- Same hero band as the main page (full width, black and white photo under the green wash) with breadcrumb, tag, title, tagline, intro and crest.
- The sidebar "FOI at a glance" box became a full-width row of figure cards under the hero (five waiting times, national rank, % within 4 months, certificate holders, with the FOI reference and date in the subtitle and the shop button), like the stat cards on the main page. Forces without FOI figures get a "National figures at a glance" row.
- "On this page" became a jump bar of pills under the figures (scrolls sideways on phones).
- All sections are full-width cards; GP medical and contact sit side by side on wide screens. Text is limited to a readable line length.
- Removed: the two-column layout, the sticky sidebar and the sidebar styles.
- Tested on all 43 forces (no warnings) and on desktop and phone widths.

### 0.8.1 — client round 2 on the main page and force pages (29 Nov 2026)

- A-Z hint reads "Choose a letter or select All to find your local force".
- Highlighted guide card (the shop page): solid green instead of a gradient, a much larger shield, no "Read the guide" line, the whole card is the link, and "Shop" is put in front of the title (`highlight_label`, default Shop).
- Force pages: the hero photo falls back to the photo set on the main police page's hero (a force's own photo, then the shared default, then the main page's), in black and white like the main page.
- "FOI at a glance" is now "[Page title] at a glance" (e.g. "Derbyshire Police Firearms Licensing at a glance"), the shop button is gone, and the figures use the same grey stat tiles as the main page without a card around them.
- Security inspection: the shop button is centred under the products. The shared product list on live holds four IDs but 5026 no longer exists, so a replacement product ID is needed under Force Pages > Shared defaults to fill the fourth place.
- More space between the sections of a force page (40px, up from 20px; 28px on phones) and roomier cards.

### 0.8.2 — client round 3 on the force pages, and the clipped chart label (9 Dec 2026)

- Chart label: with both rounds published the bar chart cut off its left label ("ber 2026 (latest FOI)"); the label column is now sized from the longest label (three unit tests added).
- Layout: contact details sit beside the "Firearms Licensing in ..." text (area text first on a phone); GP medical is its own full-width card.
- Glance tiles show the change against the previous FOI on each tile (green arrow down, red arrow up) instead of the green note box; the whole glance row is hidden on phones.
- Current Waiting Times has a "Figure Type" column (Actual average / Estimate) with the info tooltip.
- Full waiting-time history opens by default with the latest 5 rounds and a "Show full history" link (`data-gco-history`, front.js).
- Ticks and quote marks use the brand green.
- Medical providers are a dropdown list, one item each, ready to link to a popup or page later.
- "How We Research" box added to force pages; default related guides 4904,9750,1344,9773 (a value already saved on live overrides the default).
- Backend speed: the Forces, Settings and Setup screens read only page ID and title for their dropdowns instead of loading 500 full pages. The plugin runs no queries at startup.

### 0.8.3 — client round 4 (13 Dec 2026)

- The title on the highlighted "Shop Police Approved Gun Cabinets" card is centred.
- The automatic holders sentence under the area text ("According to the NPCC / latest figures ...") is removed.
- New `[gco_figure field="..." show="value|date"]` shortcode: the latest figure for the page's force inside editorial text (newest round that has it). Fields: sg_holders, fac_holders, total_holders, sg_grant, fac_grant, sg_renew, fac_renew, variation, npcc_holders, rank, completed. Typed numbers in existing text have to be swapped for the shortcode by hand.
- Medical provider links checked on live: already `rel="noopener nofollow"`.

### 0.8.4 — client round 5 (13 Dec 2026)

- Force page order: contact details, area, waiting times, How We Research, applicant feedback, national overview, firearm medicals, FAQs, security inspection, blog (guides), disclaimer and sources. Applications and backlog, when switched on, follows the waiting times.
- Menu in the same order, without security inspection; "Applicant Feedback" and "Firearm Medicals" replace the old names.
- Best-selling cabinet card under the contact details (shared defaults: heading, product, description, ticks; name, photo and price come from the product).
- National overview has the same grey background as the "at a glance" tiles.
- Search results sit above the sections below the hero, with a narrow faded scrollbar.
- Spacing to be reviewed once the client has seen the order.

### 0.8.5 — client round 5, remaining items (14 Dec 2026)

- Blog section always shows: an empty "Related guides" list falls back to the built-in four.
- The security inspection row is topped up to four with best-selling gun cabinets; unpublished or missing IDs are dropped.
- "How We Research" box no longer touches the waiting times; the two top columns end level.
- Optional expert quote on the best-selling cabinet card (shown only with both quote and name).
- Not in the current offer: product and category templates, the Opvanta website.

### 0.8.6 — client round 6 (18 Dec 2026)

- Best-selling cabinet card: heading "Voted №1 Best First Gun Cabinet" and the client's new description (a saved copy of the old wording is replaced once, on upgrade).
- Spacing: guides and the force browser no longer touch the card above; more room in the feedback, overview, medical, FAQ and inspection cards; note boxes have equal padding.
- Applicant feedback: bolder quote marks; "by email" opens a new email to sales@ with the subject "[force] Firearms Licensing Feedback".
- National overview: white card again with the four grey figure tiles. The NPCC source line is built from the imported quarter, not typed text, so it stays.
- New under the overview: "Visit the Police Licensing Hub" button and the portal's A–Z force browser.
- Medical providers: the website address shows as plain text beside each name; "get in touch" opens a new email (subject "[force] Firearms Licensing Medical Provider Submission"); provider links already carry rel="nofollow".
- Hero photo sits lower so the gun stock is not cut off.

### 0.8.7 — client round 7 (20 Dec 2026)

- The hub button and force browser ("Visit the Police Licensing Hub" / "Browse All Police Forces") are now inside the National Overview card, not a separate box below it. The duplicate "View all 43 police forces" header link is dropped there; the A-Z "All" button still does the same thing.
- Best-selling cabinet card: background colour matches "How We Research" (`#eef5f3`), not the grey stat-tile colour.
- Hero photo: cropped further down (`right bottom`) so the gun stock isn't cut off. Not SEO; the technical SEO audit PDF is a separate job in its own thread.
- Trial: body text across the force page (area, GP, overview, waiting-times, applicant-feedback, note boxes) is now justified, to compare against the left-aligned look.
- Not a bug: "Updated" and "Page reviewed / Next review" are a manual editorial field (admin → force profile), not tied to the FOI data import. Clearing "Page reviewed" makes "Updated" fall back to the FOI response date automatically; a newer data import on its own does not move it.

### 0.8.8 — client round 8 (21 Dec 2026)

- Deleted the National Overview card. Its four NPCC figures and source line now sit inside the Current Waiting Times card, under the table; the written national-comparison text is no longer shown anywhere (the field is still there in admin, just unused). Its jump-bar pill is gone too.
- The hub button and force browser ("Visit the Police Licensing Hub" / the A–Z list) now live inside "How We Research", under its text: the letters first, the button centred underneath. `sc_research()` takes new `force_hub`/`hub_portal` atts so the main portal page's own research box is unaffected.
- Removed the "[Force] has not yet answered our [round] request, so these are its [round] figures" line from the waiting-times card.
- Fixed the Figure Type info-icon tooltip showing nothing on hover: inside a horizontally-scrolling table a tooltip opening upward was clipped by the scroll container; it now opens downward for that icon (`.gco-pd-info--down`), where the table's own height doesn't clip it.
- Not done here: the search/cart icon header, delivery banner and inspection-photo spacing/hover note from the client's screenshot — that's the site's theme header, not this plugin; flagged back to the client rather than guessed at. Also not done: the SEO audit, the extra Google-flagged issues and the Klaviyo email-capture idea — all parked for the separate SEO/Klaviyo thread.
- The "shotgun stock looks wrong" report turned out to be the AI-generated hero photo itself (anatomically off), not a cropping issue — already told to the client; no further CSS crop change made.

### 0.8.9 — SEO fix 6: dynamic force-page title (21 Dec 2026)

- Force pages no longer rely on a Yoast title ever being set manually: `GCO_PD_SEO` hooks `wpseo_title` to derive a consistent "[Force] Police Firearms Licensing & Waiting Times | Gun Cabinets Online" title from the force's own name on every request, fixing title drift across all 43 pages (past and future) without further manual edits. Part of the separate technical SEO audit thread, not a client-round change.

### 0.8.10 — SEO fix: dynamic force-page meta description (21 Dec 2026)

- Mirrors the 0.8.9 title fix: `GCO_PD_SEO` now also hooks `wpseo_metadesc` to derive a consistent meta description ("Discover [Force] firearms licensing waiting times, shotgun and firearm certificate application and renewal times, independent FOI research and performance data.") from the force's own name on every request, across all 43 pages. Part of the separate technical SEO audit thread, not a client-round change.

### 0.8.11 — client round 9 (22 Dec 2026)

- Leaderboard subtitle lowercased: "Top N forces for …" is now "top N forces for …" on both the Shortest and Longest Reported Times columns (one shared string, so both fixed together).
- Removed the "We have not yet received a Freedom of Information response from [Force]. This section will update when we do." message from the waiting-times card for forces with no FOI response yet; the card now just shows its header (plus the national overview figures, if set) with nothing further.

### 0.8.12 — client round 9, spacing (22 Dec 2026)

- More breathing room under the full-width hero on the main portal page, above the national stat tiles (`.gco-pd-row-hero` margin-bottom 20px → 40px).
- More space between the divider line and the "Browse All Police Forces" A–Z row inside "How We Research" (`.gco-pd-fhub` padding-top 28px → 36px).
- Added space between a shared-department note (e.g. Norfolk/Suffolk) and the waiting-times table that follows it on force pages (`.gco-pd-fshared` margin-bottom: 18px).

### 0.8.13 — client round 9, inspection CTA wording (22 Dec 2026)

- The force-page inspection-card button's default text changed from "View Gun Cabinets" to "Shop Gun Cabinets" (`$shared['inspection_btn_text']` default in `class-profile.php`), shown on all 43 force pages unless a force has its own override saved.

### 0.8.14 — client round 9, browse-forces hint position (24 Dec 2026)

- "Choose a letter or select All to find your local force" now sits above the A–Z letter row instead of below it (`templates/portal-az.php`); `.gco-pd-az__hint` padding swapped from top to bottom to match.
- Investigated the "spacing fix isn't showing on mobile" report: it isn't mobile-specific. `wp-content/cache/min/1/.../gco-police-data/assets/front.css` on the live site is a stale, pre-0.8.12 minified copy on both desktop and mobile — the site's cache plugin (cache paths point to WP Rocket) hasn't regenerated its minified/combined CSS since the spacing fixes shipped. No plugin-side fix: needs the site cache (and any "Critical CSS"/background-CSS job) purged after an install, not just the page cache.

## 4. Timeline

Assumes work starts **Mon 16 Nov 2026**; the FOI data arrives ~**30 Nov**.

| Week | Dates | Milestones | Release |
|---|---|---|---|
| 1 | 16–22 Nov | M0, M1, M2 | `v0.1.0` (admin + import on staging) |
| 2 | 23–29 Nov | M3, M4, M5 started | `v0.2.0` (shortcodes on staging) |
| 3 | 30 Nov–6 Dec | M5 sign-off, M6 (template, admin, migration tool, Derbyshire pilot) | `v0.3.0` (force template on live as draft) |
| 4 | 7–13 Dec | M6 batch migration, M7 | `v1.0.0` go-live |

Buffer: M5 sign-off and the data arriving late are the two things most likely to slip. M6 doesn't depend on the portal sign-off, so it can start in parallel. The move to a plugin force-page template (16 Nov) adds 2–3 days to M6 and pushes go-live by about a week; flag it to the client as a scope change.

Testing environment: the staging copy has no `uploads/`, so images (hero photos, guide thumbnails, crests) only show on live. Real-content testing happens on live with pages kept as drafts or backed up.

## 5. Spec review — decisions to confirm before/while coding

1. **One "current" snapshot, not one per round.** The spec stores `gco_pd_snapshot_{round}`, but the leaderboard comes from NPCC quarters, trends span all rounds, and forces missing from the latest round must fall back to their last published figures. Proposal: a single `gco_pd_snapshot` (autoload = no) built from *all* published FOI rounds + NPCC quarters, rebuilt whenever either is (un)published.
2. **"Xth of 43" wording.** With forces unranked (not provided), show "Xth of N" where N = forces ranked on that metric.
3. **Estimates in national averages.** Spec implies they count (only `not_provided` is excluded). Confirm, and show "based on N forces".
4. **% within SLA edge cases.** `apps_completed_12m` = 0 or NULL → no %, unranked on the leaderboard.
5. **Foreign keys.** `dbDelta()` doesn't create them; integrity is enforced in the repository layer (block deleting a force with data, cascade deleting a draft round's responses).
6. **NPCC notes.** The template has a `Notes` column on NPCC Data; the `gco_npcc` table has none. Add `notes TEXT NULL` (private) or ignore it.
7. **`max_input_vars`.** The round editor posts ~730 fields; save per row via `admin-post` / one JSON payload instead of one big form.
8. **FAQPage schema.** Check whether Yoast / Rank Math / Porto already emits FAQ schema to avoid duplicates.
9. **Page caching.** Confirm which cache layer is live (WP Rocket, IONOS, Cloudflare?) so publish purges the right one.

## 6. Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Data arrives late / incomplete | Launch slips | Build & QA on fixtures; launch works with partial coverage (fallback + "Not provided") |
| NPCC changes layout (grant/renewal split from Q1 2026/27) | Import breaks | Header-based mapping; unknown columns reported in preview, not fatal |
| Force-page migration loses written content | Client-visible regressions, SEO loss | Old content kept in a revision + `_gco_pd_pre_m6_content` meta; dry-run report per page; `restore` command; pilot on Derbyshire before the other 20 |
| Extra M6 scope (profile fields, admin form) | Go-live slips ~1 week | Agreed 16 Nov; template parts ship incrementally, and sections hide when empty, so pages can go live before every field is filled |
| Host lacks PHP 8.1 / `zip` | Plugin won't run | Pre-flight check in week 1; CSV fallback |
| Scope creep (cabinet finder, comparison table, PDF AI) | Timeline | Already out of scope in the spec — quote separately |

## 7. Open client questions (from spec §13, still open)

1. Do all 43 forces respond each FOI round?
2. FOI PDFs public on force pages or private?
3. Earlier FOI rounds / NPCC quarters for trend history at launch?
4. Portal copy (intro, "How we research", FAQs) — or we draft placeholders?
5. *(new)* Is there a staging site on IONOS, and can we get WP admin + licensed Porto/WPBakery for local dev?
6. ~~List / URLs of the 20 existing force pages to migrate.~~ Found: 21 force pages on the site; 20 auto-link, and Hampshire needs a slug fix.
7. *(new, M6)* Accept the force-page template scope change (+2–3 days, go-live ~13 Dec)?
8. ~~The 22 forces without a page: create them now?~~ Decided: out of scope, the client adds them (quote: "adding the remaining forces is just the written content"). Note the quote says 20 existing pages, but 21 exist; confirm Hampshire is included.
9. *(new, M6)* Applicant quotes: where do they come from, and do we have permission to publish them with a source name?
10. *(new, M6)* Police crests in the hero: confirm we may use them. Crests are protected marks, so the fallback is no crest.
11. *(new, M6)* GP medical text: one shared text for all forces, or per-force wording? (Built to support both: each page keeps its own text, with the shared text as fallback.)
12. *(new, M6)* **Content to check:** the Derbyshire page lists a Stafford ST18 address (looks like Staffordshire's). The "about this area" texts quote holder numbers "as of June 2026" that will go stale; the template already adds an up-to-date holders sentence, so the client may want to remove the numbers from the text.
13. ~~Overall outstanding total~~ Answered: one overall total plus the five per-type figures.
14. ~~Post~~ Answered: one overall Yes/No, specifics in Notes.
15. ~~Variations~~ Answered: firearm certificates only.
