# Gun Cabinets Online — Technical SEO & Performance Remediation Plan

Source: `GCO_Technical_SEO_Developer_Report.pdf`, 19 Dec 2026 (developer handover from the December SEO audit).
Site: guncabinetsonline.co.uk (Porto/WPBakery + WooCommerce) — **not** this plugin's codebase; tracked here because it's the same client engagement.

Report explicitly frames every finding as a hypothesis from Search Console / GA4 exports and search recordings, **not** a live server audit — so phase 1 below is "go and actually measure it", not "apply fixes blind".

## 0. Tooling split

| Need | Tool |
|---|---|
| Public pages — PSI/Lighthouse runs, rendered HTML, schema, redirects, 404s, robots.txt | Built-in browser pane (isolated, no login) |
| Search Console (field CWV, URL Inspection, indexation drilldowns, sitemap status) | Claude in Chrome (your signed-in Google account) |
| GA4 (session/analytics reconciliation) | Claude in Chrome |
| Rich Results Test against the live property | Either (public tool; Chrome if checking against a specific GSC property) |
| Server/hosting internals (PHP workers, DB slow queries, object cache, cache hit rate) | Not reachable by either browser — needs host/hosting-panel or SSH access, flag separately |

## 1. P1 — Baseline & root-cause (first 5 working days)

**Core Web Vitals / speed**
- [ ] Run PSI (mobile + desktop) for: homepage, main category, electronic category, one representative product, a licensing page, a blog post
- [ ] Capture per-template: LCP element, TTFB / resource load delay / load duration / render delay breakdown, INP, CLS
- [ ] 3 cold + 3 warm runs per template, logged out, consistent conditions — note run-to-run variance
- [ ] Compare against the field data in the report (mobile 73 good / 41 needs improvement; desktop 0 good / 114 needs improvement) — is lab data consistent with field?
- [ ] Pull deployment log / plugin-update timeline around 15–16 Dec (desktop good-URL drop) — correlate only, don't assume causation
- [ ] Inventory candidate causes on the pages tested: oversized hero/product images, missing srcset/sizes, no WebP/AVIF, missing explicit dimensions, lazy-loading above the fold, render-blocking CSS, unused JS/CSS, Porto/WPBakery asset bloat, third-party scripts, consent/analytics scripts, WooCommerce cart fragments, DOM size, main-thread work
- [ ] Separately: request hosting-side data (not browser-reachable) — CPU/RAM, PHP workers, DB slow queries, object cache, page-cache hit rate, CDN/edge cache, compression, HTTP protocol, TLS/origin latency

**Indexation & sitemap**
- [ ] Pull current GSC: Page Indexing report (All known vs Submitted), sitemap status for `/sitemap_index.xml`
- [ ] Reconcile against report baseline: 140/822 all-known, 131/202 (64.9%) submitted-indexed
- [ ] Check each exclusion bucket's current counts (noindex 565, robots-blocked 115, discovered-not-indexed 68, crawled-not-indexed 48, etc.)
- [ ] Verify the two noindex examples (`/?porto_builder=blog-archive-v2`, `/my-account`) — intended?
- [ ] Check `/category/buying-guides` (last crawl 9 July per report) — still unique value?
- [ ] Check `/avon-and-somerset-police` — legacy or intended licensing content?
- [ ] Verify indexing intent for `/shop`, `/our-privacy-policy` individually
- [ ] Spot-check the 13 discovered product URLs listed in the report for: HTTP 200, self-canonical, indexability, internal links, sitemap inclusion
- [ ] Check `/product-category/gun-cabinets/high-security-gun-safes`

**Analytics integrity**
- [ ] Pull current GA4: direct vs organic sessions, check for worldwide-vs-UK filter mismatch (report shows direct 1,776,592 vs 3,292; organic 34,275 vs 31,543)
- [ ] Check bot traffic / hostname filter / geography / consent mode / referral exclusions / cross-domain checkout / transaction-ID dedup
- [ ] Validate purchase value, tax, shipping, refunds, currency against WooCommerce for a sample order
- [ ] Reconcile GSC page-level totals vs sitewide totals (report: latest quarter 4,357 vs 9,788 clicks) — check property/date/search-type/country consistency

**Deliverable at end of P1 baseline:** per-issue table — confirmed / not reproduced / intended behaviour / further evidence required — with affected URLs, cause, proposed fix, estimated cost, owner, acceptance test, rollback. No fixes shipped yet.

## 2. P1 — Approved fixes (next 2–4 weeks, on staging first)

- [ ] Image optimisation pass on templates identified as worst offenders (srcset/sizes, WebP/AVIF, explicit dimensions, above-fold priority, below-fold-only lazy load)
- [ ] Font loading / preload review; render-blocking CSS; unused JS/CSS trim — test each change in isolation, no blanket defer/minify
- [ ] Caching review — exclude cart/checkout/account/personalised sessions from full-page cache
- [ ] Before/after PSI + field-data comparison per template
- [ ] Confirm stock, pricing, payment, consent, order attribution still work after each change
- [ ] Sitemap fix: exclude standalone theme templates (Porto Builder) and non-indexable utility pages from XML sitemap generation, without disabling their rendering use
- [ ] Production release plan + rollback plan documented before go-live
- **Acceptance:** field p75 LCP ≤2.5s, INP ≤200ms, CLS ≤0.1 both devices; 90%+ good reported URLs; track lab immediately, field over a full 28-day window. No ranking/score promises.

## 3. P2 — URL-level corrections (within 4–6 weeks)

- [ ] Fix/redirect the ~498 404 requests (2.79% share) — extract real examples from server logs, identify broken internal links vs genuine removed-product 404s (don't force-redirect genuine 404/410s)
- [ ] Investigate robots.txt 6.38% failure (4 Dec) — ensure reliable 200 response
- [ ] Review the 115 robots-blocked add-to-cart/wishlist/nonce/gridcookie parameter URLs — confirm no essential CSS/JS/canonical product URL is caught, tighten parameter generation if needed
- [ ] Verify the 9 trailing-slash redirects are single-hop, permanent, no loops/chains, internal links updated to point at the final URL directly
- [ ] Investigate: 1 redirect error, 2 duplicate-without-canonical, 4 server errors (5xx), 1 other-4xx
- [ ] Review 8 alternate-canonical cases individually (not auto-treated as errors)
- [ ] Schema/snippet pass: title, meta description, rendered headings, date markup, Product/Offer schema, Organisation schema, breadcrumbs, price/currency/availability — validate with Rich Results Test + URL Inspection
- [ ] Confirm the "UK's Largest Gun Cabinets Retailer" claim is substantiated before leaving it in the title tag; don't rewrite homepage title/URL without client approval
- **Deliverable:** evidence of validation per fix (screenshot/export), re-submitted corrected sitemap, GSC monitoring started.

## 4. P3 — Pagination, internal links, follow-up (within 8–12 weeks)

- [ ] Review pagination URLs/canonical tags for main (page 2: 46→1,209 impressions), key-access (page 2: 1→364), insurance (page 2: 0→59), key (page 4: 0→35) — don't blanket noindex or canonicalise to page 1
- [ ] Internal-link audit: verify navigation/contextual links, check for orphan pages, confirm breadcrumbs and canonical destinations (national hub was absent from the report's sample — check it's actually linked)
- [ ] Re-check field CWV at 28-day mark; re-check indexation % trend
- **Target:** 95%+ eligible *submitted* URLs indexed (not 100% of all-known) — no guarantee of Google indexation.

## Cross-cutting acceptance (every phase)

Before marking any fix done: test mobile/desktop nav, search, filters, cart, checkout, payment, account, stock/backorders, supplier integrations, tracking, consent — on staging first, then production. Preserve existing URLs, rankings, and template functionality throughout.
