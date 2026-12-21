# SEO Remediation — Findings Log

Running log against [SEO-REMEDIATION-PLAN.md](SEO-REMEDIATION-PLAN.md). Format per report: **confirmed / not reproduced / intended behaviour / further evidence required**.

## Access status

**GSC** — resolved 2026-12-21, see finding #23 below (granted to `zakir11uk@gmail.com`, URL-prefix property). **GA4** — access also granted per client; not yet pulled, see "Still open" at the end of this log.

## 1. Robots.txt — confirmed, intended

- Live `robots.txt` returns clean content, no fetch error right now (report's 6.38% failure on 4 Dec was a one-off historical blip, not reproduced today).
- Correctly disallows: `/wp-content/uploads/wc-logs/`, `/wp-content/uploads/woocommerce_transient_files/`, `/wp-content/uploads/woocommerce_uploads/`, `/*?add-to-cart=`, `/*?*add-to-cart=`, `/wp-admin/` (with `admin-ajax.php` allowed).
- Yoast block present, correctly points sitemap at `/sitemap_index.xml`, no blanket disallow.
- **This explains the report's 115 robots-blocked add-to-cart/wishlist/nonce URLs** — that's the robots.txt rule working as intended, not a bug. No essential CSS/JS or canonical product URL is caught by it (verified below).

## 2. Redirect examples (9 from report) — confirmed, correct

All 9 are the **same pattern**: trailing-slash URL → single-hop `301 Moved Permanently` → canonical no-slash URL → `200 OK`. No loops, no chains, no redirect errors reproduced.

| URL | Result |
|---|---|
| `/product/phoenix-lacerta-gs8000k-1-gun-cabinet-firearm-safe/` | 301→200 ✓ |
| `/product/browning-defender-23-gun-safe/` | 301→200 ✓ |
| `/durham-police-firearms-licensing/` | 301→200 ✓ (force page renders correctly) |
| `/product/browning-zenith-19-gun-digital-safe/` | 301→200 ✓ |
| `/product/huntguard-medium-key-access-ammunition-cabinet-locker/` | 301→200 ✓ |
| `/product/burton-warden-lfs-electronic-14-gun-cabinet/` | 301→200 ✓ |
| `/gun-cabinet-reviews/` | loads clean (200), no redirect needed on recheck |
| `/gun-socks-why-every-gun-owner-should-use-one-for-shotguns-and-rifles/` | 301→200 ✓ |
| `/product/burton-pioneer-5-gun-cabinet-safe/` | 301→200 ✓ |

**No action needed** — this is WordPress/Yoast's standard trailing-slash canonicalisation, working correctly.

## 3. Discovered product URLs (13 from report) + high-security-gun-safes category — confirmed, no page-level fault

All 13 products + the category page checked for HTTP status, self-canonical, robots meta, title:

- All return 200, all `<link rel="canonical">` self-references the clean URL, all `meta[name=robots]` = `index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1` (Yoast default — fully indexable).
- All have live product content, real titles, real prices — none are retired/discontinued/duplicate.
- **Conclusion:** nothing page-level is blocking these from indexing. Their "discovered – not indexed" status in GSC is most likely crawl-budget/discovery lag, not a technical fault. No redirect or noindex needed. Re-submit/request-indexing once GSC access lands (don't force via other means).
- Full list checked: buffalo-river-economy-line-3-gun, burton-gamekeeper-gold-5-gun (electronic + key), burton-gamekeeper-gold-9-gun (electronic + key), burton-krystal-g0-13-gun, infac-presidential-series-fireproof-21-gun-safe-black, infac-protection-series-sd5, phoenix-rigel-gs8021e, phoenix-rigel-gs8025e, phoenix-rigel-gs8025k, phoenix-tucana-gs8015k, phoenix-tucana-gs8017k, `/product-category/gun-cabinets/high-security-gun-safes`.

## 4. Noindex examples — both intended

- `/?porto_builder=blog-archive-v2` — standalone Porto Builder template, `noindex,nofollow`, self-canonical to the query-string URL. **Intended** — correctly excluded as a template, not content. Per the plan, exclude this class from XML sitemap generation too (separate from robots noindex) once we're editing the sitemap config.
- `/my-account` — `noindex, follow`. **Intended** — standard WooCommerce account page.

## 5. "Decide" items — both resolved as keep-indexed

- **`/category/buying-guides`** — `index, follow`, self-canonical. Report flagged this as stale (last crawl 9 July) and asked whether it has unique navigational value. Confirmed it does: filters to exactly 3 "Buying Guides"-tagged articles, distinct from the other 3 category archives on the site (Applications & Install: 6, General Tips: 2, Gun Storage & Maintenance: 6), newest article dated 14 Nov 2026 — actively maintained, not orphaned. **Keep indexed**; the stale crawl date is just Google not having revisited, not a dead page.
- **`/avon-and-somerset-police`** — `index, follow`, self-canonical. Report asked whether this is legacy or intended licensing content. Confirmed it's a **live, current force page** (same template/plugin as this repo's force pages): FOI waiting times dated June 2026, "last updated 5 December 2026", NPCC national ranking data, full National Overview section. **Intended, current content — not legacy.**

## 6. `/shop` and `/our-privacy-policy` — both intended, indexable

Both return `index, follow`, self-canonical, real content (WooCommerce shop archive; privacy policy page). No change needed.

## 7. Homepage title/schema — confirmed, no defect found

- Title: `Gun Cabinets Online | UK's Largest Gun Cabinets Retailer`
- Meta description: present, on-brand, no stray dates/prices in the raw tag (report noted Google *rendering* varying snippets — that's a SERP display behaviour, not a source defect; not reproducible from our side)
- Schema present: `WebPage`, `BreadcrumbList`, `WebSite`, `Organization` — matches report's checklist, nothing missing at this level.
- **Open item:** the "UK's Largest Gun Cabinets Retailer" claim — report asks that this be substantiable. That's a business fact only the client can confirm, not a technical check. Flag to client, don't touch the title without approval either way (per report + this repo's own rule from round 7 notes).

## 8. Product schema (sampled: Burton Pioneer 5 Gun Cabinet Safe) — confirmed, no defect

- `Product` type present with `Offer`: price £604.99, `priceCurrency: GBP`, `availability: OutOfStock`, `priceValidUntil: 2027-12-31`, seller Organization populated.
- Cross-checked against the rendered page: "Availability: Out of stock" shown explicitly in the product details — **schema matches displayed content**. The "LAST FEW LEFT" badge is a separate marketing element unrelated to the literal stock flag, not a conflict.
- No duplicate schema blocks found on this page (one `Product` block, one combined `WebPage/BreadcrumbList/WebSite/Organization` block).

## 9. Category schema (main + electronic + key-access) — confirmed, no defect

- All three checked (`/product-category/gun-cabinets`, `.../electronic-gun-cabinets`, `.../key-access-gun-cabinets`): `CollectionPage` + `ImageObject` + `BreadcrumbList` + `WebSite` + `Organization` schema, correct type for a category archive (no stray `Product`/`Offer` block). Titles and meta descriptions are distinct per category — fine on page 1.

## 10. Pagination — confirmed defect (new finding, not explicitly named in the report)

Checked page 2 of all three categories above (`/page/2/`):

| Category | Page 1 title | Page 2 title | Page 2 meta description |
|---|---|---|---|
| Main (`gun-cabinets`) | "Gun Cabinets UK \| Secure Rifle & Shotgun Safes \| Free Delivery" | **identical** | — |
| Electronic | "Electronic Gun Cabinets & Safes \| Gun Cabinets Online" | **identical** | **identical** to page 1 |
| Key access | "Key Gun Cabinets & Safes \| Free Delivery \| Gun Cabinets Online" | **identical** | — |

- Canonical tags are correct (page 2 self-canonicalises to `/page/2`, not forced back to page 1 — so no canonicalisation bug).
- `rel=prev/next` present and correct on main category.
- Robots meta is `index, follow` on page 2 (not noindexed — consistent with the report's instruction not to blanket-noindex paginated pages).
- **The defect:** title tag and meta description are identical between page 1 and every subsequent page across all three templates checked (3/3) — this is systemic (Yoast's page-number title variable isn't being appended, or the category template overrides it). This directly matches the report's ask to "review duplicate titles" under category/pagination. **Fix:** confirm Yoast's title template includes `%%page%%` for paginated archives, or add it in the category template if Yoast's variable is being stripped by the theme.

## 11. Internal link / 404 spot-check (homepage) — not reproduced

Crawled every unique internal link on the homepage (43 URLs: nav, footer, product grid, category menu, `/product-category/uncategorized` specifically called out in the report). **All 43 returned 200.** No broken links found in this sample. The report's ~2.79% 404 rate (~498 requests) is not coming from the homepage's own links — likely legacy/deep URLs, old campaign links, or external referrers. Confirming the actual list needs either server logs or the GSC "Crawled – not indexed"/404 export (blocked, see below).

## 12. Add-to-cart/wishlist link markup — confirmed, already good

Sampled category-page product tiles: every `add-to-cart`/`add_to_wishlist` anchor already carries `rel="nofollow"` **in addition to** the robots.txt disallow. Belt-and-braces — no fix needed, better than the report implied might be missing.

## 13. FAQ schema duplication — confirmed, no duplication

Checked the licensing hub (`/police-firearms-licensing`) and the Durham force page: each outputs exactly **one** `FAQPage` block alongside the standard `WebPage/BreadcrumbList/WebSite/Organization` block — no duplicate FAQ markup. Matches this repo's own dev-plan note that Yoast only emits FAQ schema for its own block, not `vc_toggle`, and the custom `[gco_police_faq_schema]` shortcode fills the gap without doubling up.

## 14. Blog post schema — confirmed, no defect

Sampled "Gun Socks" guide: `Article`, `WebPage`, `ImageObject`, `BreadcrumbList`, `WebSite`, `Organization`, `Person` (author) all present, single set, no duplication.

## 15. Force-page title tag — confirmed inconsistency (new finding)

| Page | Title tag |
|---|---|
| Hub (`/police-firearms-licensing`) | "Police Firearms Licensing & Waiting Times **\| Gun Cabinets Online**" |
| Avon and Somerset (`/avon-and-somerset-police`) | "Avon and Somerset Police **- Gun Cabinets Online**" |
| Durham (`/durham-police-firearms-licensing`) | "Durham Police Firearms Licensing Waiting Times" **(no brand suffix)** |
| Kent (`/kent-police-firearms-licensing`) | "Kent Police Firearms Licensing Waiting Times" **(no brand suffix)** |

Durham and Kent (the newer/standard slug pattern, `{force}-police-firearms-licensing`) both drop the brand suffix; Avon & Somerset (older slug pattern, `{force}-police`) keeps it. This is a template/data inconsistency across force pages, not a single bad page — worth deciding on one standard (with or without "| Gun Cabinets Online") and applying it uniformly, likely via the force-page template's title logic rather than per-page.

## 16. Not every NPCC-ranked force has a built page yet — confirmed, expected

`/cheshire-police-firearms-licensing/` (ranked #1 on the hub's leaderboard) returns a genuine 404 when guessed directly — Cheshire has no force page built yet, matching this repo's own dev-plan note that only 21 of 43 forces currently have pages. Checked whether the leaderboard actually links to it: **it doesn't** — "Cheshire Constabulary" in the table is plain text, not an anchor. So this isn't a live dead link, just confirms the 404 exists if someone guesses/searches the URL directly. No fix needed on the hub page itself.

## 17. National licensing hub — confirmed internal-linking gap (significant finding)

- `/police-firearms-licensing` (the hub) has **zero links** anywhere on the homepage — checked main nav (all dropdowns: Shop By Capacity/Access/Brand/Feature, Extras), footer, and body text (`document.body.innerText` has no occurrence of "licensing" at all on the homepage).
- The only licensing-adjacent footer link is `/police-approved-gun-cabinets` — a different page (marketing/guarantee content), not the data hub.
- Force pages do link *up* to the hub ("Visit the Police Licensing Hub" — seen on the Avon & Somerset page), but nothing links *down* into the licensing section from primary navigation.
- **This directly confirms** the report's internal-link-sample note ("national hub absent from sample") — it's not a sampling artefact, the hub and the entire 21-force-page section genuinely aren't reachable from the homepage or main nav.
- **Not a sitemap problem** — confirmed both `/police-firearms-licensing` and `/durham-police-firearms-licensing` are present in `page-sitemap.xml`, so Google knows about them; but with no internal links flowing PageRank/relevance to them, discovery and ranking for this whole section is weaker than it should be given the data/content quality.
- **Recommendation (not yet actioned, holding per instruction):** add a nav or footer link to the hub — this is a substantial, finished piece of content (43-force FOI data, this very plugin's output) sitting with no path in from the homepage.

## 18. Porto Builder sitemap — confirmed root cause for the 46/47 "discovered not indexed" templates

- `/sitemap_index.xml` includes a dedicated `porto_builder-sitemap.xml` (47 URLs) that submits internal theme-builder templates to Google as if they were content — including `?porto_builder=error-404`, `?porto_builder=woo-product-tab`, `?porto_builder=woo-sidebar-banner`, `?porto_builder=sidebar-recent-posts`, `?porto_builder=product-size-guide`, etc.
- 47 is near-identical to the report's count of 46 Porto Builder URLs among the 68 "discovered – not indexed". **This is almost certainly the direct cause** — these are non-content utility templates, several `noindex` already (confirmed for `blog-archive-v2` in finding #5), but still being actively submitted via their own sitemap file.
- **This is exactly the fix the plan already calls for** ("exclude standalone theme templates... from XML sitemap generation, without disabling their use in rendering") — now with the specific mechanism identified: disable/unregister the `porto_builder` post type from Yoast's sitemap output (Yoast → Settings → the custom post type toggle, or a `wpseo_sitemap_exclude_post_type` filter), not a page-by-page noindex fix.

## 19. Remaining pagination templates — confirmed, same defect (5/5 now)

`insurance-approved-gun-cabinets/page/2` and `key-access-gun-cabinets/page/4` (the two other templates the report's pagination-impression table named) both duplicate their page-1 title and meta description, same as the three checked earlier. **5 for 5** — this is unambiguously a template-wide Yoast/Porto title-variable issue, not a per-category fluke.

## 20. Hub → force-page links — confirmed, all clean

All 21 force-page links on the hub's "Browse all 43 police forces" list (merseyside, lincolnshire, derbyshire, cumbria, nottinghamshire, south-yorkshire, dyfed-powys, thames-valley, kent, north-yorkshire, avon-and-somerset, lancashire, greater-manchester, gloucestershire, gwent, hampshire-isle-of-wight, south-wales, city-of-london, northamptonshire, metropolitan, humberside, northumbria) return 200. No broken links from the hub.

## 21. Breadcrumb ARIA labelling — minor inconsistency (not an SEO issue)

Force pages use `aria-label="Breadcrumb"` (capital B); product pages use `aria-label="breadcrumb"` (lowercase). Cosmetic/accessibility-labelling inconsistency only — both render correctly and both emit valid `BreadcrumbList` JSON-LD. Not worth prioritising, noted for completeness.

## 22. Duplicate category URL — confirmed real instance of the report's "alternate canonical" exclusion type (significant finding)

The "Fireproof Gun Cabinets" category exists at **two URLs** serving identical content:

| URL | Canonical points to | Linked from |
|---|---|---|
| `/product-category/fireproof-gun-cabinets-fire-resistant-gun-safes` (flat) | **itself** — this is the true canonical | Product-page breadcrumbs |
| `/product-category/gun-cabinets/fireproof-gun-cabinets-fire-resistant-gun-safes` (nested) | → the flat URL above | **Main nav + footer** (homepage) |

- Google-side this is handled correctly (the nested URL's `rel=canonical` points at the flat one, so no duplicate-content penalty) — this is almost certainly one of the report's 8 unidentified "alternate canonical" exclusions, now identified with a concrete example and confirmed as **intended/benign, not an error** (matches the report's own instruction: "validate alternate canonical cases rather than treating them all as errors").
- **But** the site's own primary navigation and footer link to the *non-canonical* nested URL, while product breadcrumbs correctly link to the canonical flat URL — internal links are split across two URLs for the same page, which dilutes the link equity that should be consolidating on the one canonical URL.
- **Recommendation (holding per instruction):** repoint the homepage nav/footer links to the flat canonical URL (`/product-category/fireproof-gun-cabinets-fire-resistant-gun-safes`) to match what the breadcrumbs already do, rather than touching the canonical tag itself.
- **Checked systematically across all 6 sibling categories** (high-security, insurance-approved, electronic, key-access, budget, fireproof) — all 6 exist at both a flat and nested URL (same WooCommerce behaviour sitewide), but **only Fireproof has the canonical pointing the "wrong" way**. The other 5 all canonicalise to the nested path, which is exactly what the main nav already links to — so those 5 are correctly consistent, no action needed. Fireproof is the one outlier where nav points away from its own canonical. Scope of the fix: **one nav/footer link**, not a sitewide pattern.

## GSC access restored (2026-12-21)

Client granted access; it landed on a different Google account (`zakir11uk@gmail.com`, already present as a linked account in this Chrome profile) than the one originally requested, and as a **URL-prefix property** (`https://guncabinetsonline.co.uk/`), not the domain property. Switched Chrome to that account to proceed.

## 23. Live Page Indexing report — confirmed, matches report almost exactly

As of today (last update 12/18/26 per GSC): **140 indexed, 829 not indexed** (report had 140/822 — grown slightly, 3 days later). Every exclusion-bucket count matches or is within 1 of the report's figures: noindex 573 (was 565), robots-blocked 114 (was 115), redirect 9 (exact), alternate-canonical 8 (exact), 5xx 4 (exact), duplicate-no-canonical 2 (exact), other-4xx 1 (exact), redirect-error 1 (exact), 404 1 (exact), discovered-not-indexed 68 (exact), crawled-not-indexed 48 (exact, the one reason the report's "All known" table didn't break out separately). **The report's data was accurate and nothing material has changed since 19 Dec.**

## 24. Server error (5xx) — root cause confirmed directly (4/4 examples)

All 4 affected URLs are `?add_to_wishlist=...&_wpnonce=...` parameter URLs (first detected 7/2/24 — long-standing):
- `/product-category/4-9-gun-capacity-gun-cabinets?add_to_wishlist=4796&_wpnonce=...`
- `/product/buffalo-river-black-diamond-10-gun-cabinet-safe?add_to_wishlist=4234&_wpnonce=...`
- `/product/browning-zenith-27-gun-safe-cabinet?add_to_wishlist=4653&_wpnonce=...`
- `/product/browning-defender-12-gun-safe?add_to_wishlist=4434&_wpnonce=...`

**Root cause:** robots.txt disallows `add-to-cart` parameter URLs but has **no equivalent rule for `add_to_wishlist`**. Googlebot crawls these with no session/nonce context, and the wishlist handler throws a server error. **Fix (holding per instruction):** add `Disallow: /*?add_to_wishlist=` (and `/*?*add_to_wishlist=` for the nested-query-string case, matching the existing add-to-cart pattern) to robots.txt.

## 25. Duplicate-without-canonical, other-4xx, redirect-error, 404 — all confirmed benign, no action needed

- **Duplicate without user-selected canonical (2):** both are PDF files (`Burton-Gamekeeper-Gold-Sold-Secure.pdf`, `Burton-Gamekeeper-Gold-AIS-Certificate.pdf`) in `/wp-content/uploads/` — static compliance/certificate documents, not web pages. Canonical tags don't apply to PDFs; this is an expected GSC classification for near-duplicate binary files, not a fixable issue.
- **Blocked due to other 4xx (1):** `/wp-admin/admin-ajax.php?action=rest-nonce` — WordPress's core AJAX endpoint (specifically `Allow`-listed in robots.txt for functional reasons), hit directly without valid POST context. Not content, no fix needed.
- **Redirect error (1):** `/?page_id=7048&preview=true` — an internal WordPress draft/preview link, not public content. Google can't follow its auth-gated redirect. Benign; just don't share preview links externally.
- **Not found / 404 (1):** `https://guncabinetsonline.co.uk/wp-content/*` (literal, with the asterisk) — first detected 8/16/22, over 4 years old. A single legacy artifact, negligible impact. Not worth chasing given its age and scope of one URL.

## 26. Discovered – not indexed (68) — root cause confirmed directly with live data

Pulled live examples directly (not inferred): `?porto_builder=1-3-gun-category-header`, `?porto_builder=10-gun-capacity-category-header`, `?porto_builder=4-9-gun-cabinets-category-header`, `?porto_builder=ammunition-cabinets-header-image`, `?porto_builder=blog`, etc. — **every example is a Porto Builder template URL**, directly confirming finding #18's root-cause diagnosis (the dedicated `porto_builder-sitemap.xml`) with hard data rather than inference.

## GA4 access restored (2026-12-21)

GA4 property "Gun Cabinets Online" also granted to `zakir11uk@gmail.com`, found by searching the property switcher directly (it wasn't under "Recents"/favorites on this account).

## 27. MAJOR FINDING — "Page not found" is the #1 page by views, and traffic is overwhelmingly bot-driven

Last 28 days (23 Nov–20 Dec): **"Page not found - Gun Cabinets Online" is the single largest page by views site-wide** — 62,818 views, 31,206 active users, 151,232 events (15.35% of all site views) — larger than the real product archive (`/shop`, 53,890 views).

**Drilled into the specific URLs** (added Page path as secondary dimension): the "Page not found" views are concentrated on `/shop/page/2` (25,839), `/shop/page/3` (11,930), `/shop/page/4` (11,548), `/shop/page/5` (8,083) — i.e. the *shop's own pagination pages*, which are currently live and working (verified `/shop/page/2` loads correctly, real title "Products Archive - Page 2 of 7").

**Confirmed the mechanism live:** requesting a pagination page beyond the real range (`/shop/page/99`) returns an actual WordPress 404 with the exact title "Page not found - Gun Cabinets Online" and page-level `<h1>404</h1>`. This means that for large stretches of the audit period, `/shop/page/2` through `/page/5` were themselves beyond the shop's real page count at the time the traffic hit them (e.g. a smaller/filtered product catalog) — or a crawler/scraper is requesting a wide, fixed range of pagination numbers regardless of how many actually exist.

**Confirmed this is bot traffic, not real users**, via the User Acquisition report:
- **197,250 of 199,875 total users (98.69%) are "Direct" channel** — a volume var no real UK gun-cabinet retailer sees organically.
- Of those 197,250 "Direct" users, only **67 are returning users (0.03%)** — essentially every single one is a brand-new, never-seen-again user ID. A real channel (Organic Search: 682/2,501 = 27.3% returning) looks nothing like this. This near-100%-new, near-0%-returning pattern is the textbook signature of bot/scraper traffic generating a fresh client ID on every hit, not human visitors.
- The volume show a sharp cliff: ~35K/day views through late Nov/early Dec, then a 70%+ drop starting ~7–9 Dec, down to near-zero by 10 Dec. "Page not found" views and "Direct" users both collapse on the same dates. Confirmed via Realtime: active users right now include Pakistan, Singapore, Bangladesh alongside the UK — geography that doesn't match a UK-only retailer's real customer base.

**This directly explains the report's GA4 integrity concern** (the huge direct-session figure vs. the much smaller reconciled total, 1,776,592 vs 3,292): the "direct sessions" number is inflated by bot traffic hammering out-of-range shop pagination URLs, not real visitors. It also explains why GSC only lists 1 literal "Not found (404)" URL (finding #25) — Google's own crawler isn't the source of this traffic; a separate scraper/bot is.

## 28. Bot signature fully isolated via GA4 Tech details — smoking gun confirmed

Drilled into Tech > Tech details, filtered to the same 28-day window:

- **Screen resolution: 96.95% of all active users (193,779 of 199,875) report "1366x1366"** — a perfectly square resolution. No real device has ever shipped with this (1366x768 is the extremely common genuine laptop size this is squatting next to; a true square resolution is a classic headless-browser/automation-tool default, not a human's monitor).
- **Operating system: 97.19% report "Macintosh"** (194,260 users) — but combined with the fake 1366x1366 resolution above, which doesn't match any real Mac screen size either (real Macs report sizes like 1440x900, 1512x982, 2560x1600, 1728×1117, etc.), this "Macintosh" is a spoofed/default user-agent string, not real Mac traffic.
- **Browser: 99.19% report "Chrome"** (198,265 users) — consistent with a headless-Chrome automation stack (Puppeteer/Playwright-style).
- **Average engagement time for this dominant bucket: 0 seconds** (vs 1m27s–2m15s for the small real minority of Safari/iOS/Edge/Samsung Internet users) — despite GA4 reporting 99.8%+ "engagement rate," because engagement rate only requires 2+ pageviews or 10s+ duration, which a script hitting `/shop/page/2`, `/page/3`, `/page/4`, `/page/5` in sequence satisfies trivially.

**Conclusion:** the traffic is a single automated client (one consistent fake fingerprint: Chrome + "Macintosh" + 1366x1366 + near-zero engagement + 98.69% Direct channel + 99.97% new/never-returning), not a diverse pool of real bots or real visitors. It drove ~97% of all "users" GA4 counted in the last 28 days, cratered to near-zero on ~9 Dec (whatever stopped it — a block, a schedule, or the scraper finishing its run — happened around then), and is the direct explanation for the report's flagged GA4 integrity issue.

**Recommendation (holding per instruction):** this is a single identifiable automated client, not organic bot noise — a WAF/Cloudflare rule blocking or challenging requests presenting this exact fingerprint (Chrome/Macintosh UA + 1366x1366 viewport) hitting `/shop/page/*` would stop it outright. GA4 doesn't expose the raw IP or full user-agent string in the UI, so pinpointing the literal IP/UA needs the server's own access logs or host-level firewall logs — recommend checking those for requests to `/shop/page/2` through `/page/90+` around 23 Nov–9 Dec to get the exact IP range/UA string before writing the block rule.

## Fixes applied live (2026-12-21)

### Fix 1 — Wishlist 5xx errors (finding #24) — DONE, verified live
Added `Disallow: /*?add_to_wishlist=` and `Disallow: /*?*add_to_wishlist=` to robots.txt via Yoast SEO → Tools → File editor (robots.txt is WordPress's virtual file, filtered by Yoast — no physical file existed; confirmed the "Create" editor pre-fills the exact live virtual content before editing, so nothing else was disturbed). Verified by re-fetching `/robots.txt` live — new rules present, everything else byte-identical to before.

### Fix 2 — Fireproof category non-canonical nav/footer links (finding #22) — DONE, verified live
Found 5 live occurrences of the non-canonical nested URL across the site (not just "nav + footer" as originally scoped): the main nav menu item, a WPBakery "DISCOVER" button and a "Porto Info Box" tile on the homepage, and a "> Fireproof gun cabinets" quick-link in the site-wide footer template (`porto_builder` post ID 3323). Fixed all 5 individually via their native edit UI — nav-menus.php (JS form submit, since the visible Save Menu button triggers an async AJAX save that needs watching for completion), WPBakery's Frontend Editor for the two homepage elements, and the footer template's Frontend Editor + raw HTML code view for the quick-link (its link lives inside a rich-text field, not a separate URL field). Re-verified live afterward: all 5 now point to the canonical flat URL (`/product-category/fireproof-gun-cabinets-fire-resistant-gun-safes`).

### Fix 3 — Porto Builder sitemap (findings #18, #26) — DONE, verified live
Yoast SEO → Settings → Content types → "Templates Builder" (the `porto_builder` post type) → turned off "Show templates builder in search results" and saved. This is Yoast's own built-in toggle for excluding a post type from both search-result indexing and XML sitemap generation — exactly the fix the plan called for, with no custom filter code needed. Verified live: `/sitemap_index.xml` no longer lists `porto_builder-sitemap.xml` at all, and requesting that URL directly now returns a genuine 404.

### Fix 4 — Police Licensing hub absent from homepage/nav (finding #17) — DONE, verified live
Added "Police Firearms Licensing" as a new top-level item in the main nav menu (Appearance → Menus), pointing at the existing `/police-firearms-licensing` hub page — placed as a sibling of "Shop Gun Cabinets"/"Extras" rather than nested under the product-accessory "Extras" dropdown, since it's a content section, not a product category. Verified live: the link now appears in the homepage's header nav and resolves to the hub, which links on to all 21 built force pages.

### Fix 5 — Pagination duplicate title/meta (findings #10, #19) — DONE, verified live
Root cause (narrower than first assumed): these 5 category templates each have a **custom, per-term SEO title** set in Yoast's meta box on the category's own edit screen (Products → Categories → each term), not the taxonomy-wide default template — so the global `%%page%%` variable in Yoast's default taxonomy archive settings was never in play here. Each custom title was missing that variable entirely. Fixed by editing the SEO title field on all 5 affected terms (Gun Cabinets, Electronic Gun Cabinets, Key Access Gun Cabinets, High Security Gun Safes, Insurance Approved Gun Cabinets) to insert `%%page%%` before the final separator, preserving each term's existing custom title text exactly. Verified live on all 5: page 1 titles are unchanged/clean, and page 2+ now render correctly, e.g. "Electronic Gun Cabinets & Safes - Page 2 of 3 | Gun Cabinets Online".

## All 5 ordered fixes complete (2026-12-21)
Fixes 1–5 above are all live and verified. Fix 6 (force-page title suffix standardisation, finding #15) is a separate task in this repo's own plugin code, not the guncabinetsonline.co.uk WordPress admin — tracked separately below.

### Fix 6 — Force-page title suffix drift (finding #15) — DONE, verified live, code-level fix
Root cause: `GCO_PD_Setup::create()` never sets a Yoast title for a force page, so each one was left to drift — some (e.g. Avon & Somerset) sat on Yoast's untouched site-wide default, others (e.g. Durham) had a fully hand-typed custom title missing the site-name suffix. Per instruction this had to be a dynamic, code-level fix, not another one-off manual edit, so it doesn't recur as more force pages are built.

Added a new `GCO_PD_SEO` class (`includes/class-seo.php`) hooking `wpseo_title` to override the title on any page linked to a force (via `GCO_PD_Repository::get_force_by_page()`), deriving it fresh from the force's own name on every request: `{Force} Police Firearms Licensing & Waiting Times | Gun Cabinets Online`. Registered in `includes/class-plugin.php`, listed in `required-files.php`, and covered by a new unit test (`tests/unit/SEOTest.php`) for the pure `title_for()` method — split from the WP-dependent hook callback per this codebase's test-bootstrap convention (no PHP/phpunit available locally to execute the suite in this session; verified by careful manual review and live behaviour instead).

Deployed directly to the live plugin folder via WP File Manager (no staging, per standing instruction) — new file created, the two edits applied, each change verified by reading the live file content back via its CodeMirror editor before saving. Verified live by refetching both previously-divergent pages: Durham now title "Durham Police Firearms Licensing & Waiting Times | Gun Cabinets Online"; Avon & Somerset now title "Avon and Somerset Police Firearms Licensing & Waiting Times | Gun Cabinets Online" — both identical in format. This fixes all 43 force pages, past and future, without any further manual edit.

## Still open

- Identify the actual bot/scraper (user-agent, IP range, request pattern) behind finding #27 — needs server access logs, not available via GSC/GA4
- Remaining GA4 reconciliation: consent mode, transaction/purchase dedup (lower priority now that the headline "Direct" discrepancy is explained)
- GSC vs sitewide click-total reconciliation
- The remaining 7 of 8 alternate-canonical cases (1 identified live: the Fireproof category, finding #22) — would need the GSC export's full URL list rather than drilldown examples to enumerate all 8

## Not yet started (by choice — deferred to end per user instruction)

- Core Web Vitals / PSI / Lighthouse runs on the 6 templates
