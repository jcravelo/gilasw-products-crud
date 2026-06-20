# Gilasoft — E-Commerce Code Challenge

A small but enterprise-grade e-commerce application: product CRUD, a hardened CSV/seed
import, catalog search, a fake-payment purchase flow, and an order history (list →
per-order item detail) — built to be judged on **data integrity, robustness against bad
input, clean architecture, and operability**, not just "does it run".

The seed dataset is **intentionally malformed** (date-serial weights, negative stock,
duplicate SKUs, injection payloads, missing fields). Handling it cleanly — normalize →
validate → de-duplicate → report — is the core of the solution.

> Seed dataset (`seed-db.xls`) downloaded: **2026-06-18**.

## Demo video

▶️ **[Watch a walkthrough of the web application](https://drive.google.com/file/d/18cm_j0BC90sXO5-GZTY7zfaSQMO8VS-v/view?usp=sharing)** — a preview of login, catalog/search, CRUD, purchase, orders, and the import report.

📁 **[Project documentation folder](https://drive.google.com/drive/folders/1aiwLWtKmBPLsshV2fKla8Di3TikUBNUX?usp=sharing)** — supporting documentation of our work.

## Architecture

A decoupled (headless) stack of three independent, containerized tiers:

- **Backend** — Laravel 12 (PHP 8.4) behind Apache. Stateless REST API, versioned at
  `/api/v1`. Layered: Routes → thin Controllers → Form Requests (validation) →
  Services/Actions (business logic) → Eloquent models. Resources shape responses.
- **Frontend** — Vue 3 SPA (Vite), Vue Router + Pinia. All HTTP through one configured
  Axios client; the Vite dev server proxies `/api` to the backend (no CORS friction).
- **Database** — MariaDB 10.1 (`utf8mb4`), the single source of truth.
- **Infrastructure** — Docker Compose: `backend`, `frontend`, `mysqlqm` (DB),
  `phpmyadmin`, on a shared bridge network. Config via env / `.env`.

## Epics & roadmap

The solution was built and delivered epic by epic. Everything below is **implemented and
verified** unless marked _planned_.

| Epic | Scope                                                                          | Status     |
| ---- | ------------------------------------------------------------------------------ | ---------- |
| E1   | Infrastructure — one-command Docker stack (backend, frontend, DB, phpMyAdmin)  | ✅ done    |
| E2   | Database schema & migrations (status, categories, products, seed_products)     | ✅ done    |
| E3   | Import pipeline — normalize → validate → de-duplicate → report                 | ✅ done    |
| E4   | Product CRUD API (versioned, validated, Resource-shaped)                       | ✅ done    |
| E5   | Catalog search (name / SKU / category, injection-safe)                         | ✅ done    |
| E6   | Purchase / checkout — fake payment + atomic, overselling-safe stock            | ✅ done    |
| E7   | Vue 3 SPA — catalog/search, CRUD, cart/checkout, import report                 | ✅ done    |
| E8   | Security & cross-cutting — SQLi/XSS safety, error contract, CORS, throttling   | ✅ done    |
| E9   | Automated tests (41 tests / 108 assertions)                                    | ✅ done    |
| E10  | Documentation & delivery (this README, Dockerized run, GitHub)                 | ✅ done    |
| E11  | Order history — orders list + per-order item detail                            | ✅ done    |
| E12  | Users & basic login (Sanctum) + user CRUD (seeded demo account)                | ✅ done    |
| E13  | Require authentication — the whole app is behind login                          | ✅ done    |

E12 also leaned the schema to challenge-only tables — Laravel's unused default `cache`,
`jobs`, `password_reset_tokens` and `sessions` tables were removed; only `users` remains
(plus Sanctum's `personal_access_tokens`).

**The application requires login.** Every API endpoint except `/login` (and `/health`)
needs a bearer token, and the SPA shows only the login screen until you sign in.

**Demo login:** `demo@email.com` / `demo` (seeded). The login screen pre-fills it.

**What you need to start everything:** just Docker Desktop. `docker compose up` boots all
tiers, and the backend self-bootstraps — migrate → seed reference data → run the import
pipeline → serve — so the catalog is populated and the app is usable with no extra steps.

## Quick start

Requires Docker Desktop. From the repository root:

```bash
docker compose up
```

That single command:

1. starts MariaDB (with a persistent named volume) and waits until it is healthy;
2. boots the backend, which installs dependencies if needed, generates the app key,
   runs migrations **and seeds**, then runs the **import pipeline** to populate the
   catalog, then serves via Apache;
3. starts the Vue dev server (installs its deps on first run).

First boot pulls images and runs `npm install`, so allow a couple of minutes.

### URLs & ports

| Service     | URL                        | Notes                                                                  |
| ----------- | -------------------------- | ---------------------------------------------------------------------- |
| Frontend    | http://localhost:83        | Vue 3 SPA                                                              |
| Backend API | http://localhost:82/api/v1 | health: `GET /api/v1/health`, `GET /up`                                |
| Database    | localhost:3306             | MariaDB `gilasw_crud_products`, user `gilasw` / `gilasw` (root / root) |
| phpMyAdmin  | http://localhost:8080      | server `mysqlqm`; log in as `gilasw` / `gilasw`                        |

### Common commands

```bash
docker compose up -d                                  # detached
docker compose exec backend php artisan migrate:fresh --seed   # rebuild schema + reference + staging
docker compose exec backend php artisan products:import        # re-run the import pipeline
docker compose exec backend php artisan test                   # run the test suite
docker compose down            # stop (DB volume persists)
docker compose down -v         # stop and wipe the DB volume
```

## API reference

All endpoints are under `/api/v1` and return JSON.

| Method    | Path                       | Purpose                                                                                   |
| --------- | -------------------------- | ----------------------------------------------------------------------------------------- |
| GET       | `/products`                | List + search (`q`, `category_id`, `status_id`, `all`, `sort`, `dir`, `page`, `per_page`) |
| GET       | `/products/{id}`           | Fetch one product                                                                         |
| POST      | `/products`                | Create                                                                                    |
| PUT/PATCH | `/products/{id}`           | Update                                                                                    |
| DELETE    | `/products/{id}`           | Soft delete                                                                               |
| GET       | `/categories`, `/statuses` | Reference data for selectors                                                              |
| POST      | `/checkout`                | Purchase (fake payment, atomic stock decrement)                                           |
| GET       | `/orders`                  | List placed orders (paginated; `id`, `reference`, `status`, `total`, `items_count`)       |
| GET       | `/orders/{id}`             | One order with its sold line items (snapshotted prices)                                   |
| POST      | `/import`                  | Run the import pipeline; returns the per-row report                                       |
| POST      | `/login`                   | Authenticate; returns a bearer token + the user                                          |
| POST      | `/logout` 🔒               | Revoke the current token                                                                  |
| GET       | `/me` 🔒                   | The authenticated user                                                                    |
| —         | `/users` 🔒                | User CRUD (`index`/`show`/`store`/`update`/`destroy`), bearer-token protected             |

🔒 marks endpoints that require `Authorization: Bearer <token>` (from `/login`). As of
E13 the **whole app is behind login**: every endpoint except `/login` and `/health`
requires a token — so treat all the rows above except `/login` as 🔒.

```bash
# Search the catalog (public default: only sellable products)
curl 'http://localhost:82/api/v1/products?q=shoes'

# Purchase
curl -X POST http://localhost:82/api/v1/checkout \
  -H 'Content-Type: application/json' \
  -d '{"items":[{"product_id":3,"quantity":2}]}'
# -> 201 { "data": { "reference": "FAKE-…", "status": "paid", "total": "59.98", "items": [...] } }
```

Error contract (consistent across the API): `422` `{ message, errors }` for validation,
`404` `{ message }` for not-found. API requests always receive JSON.

## Key decisions & alternatives considered

**Database — MariaDB (relational).** The brief's invariants are inherently relational:
`UNIQUE` SKU, non-negative price/stock, foreign keys to categories/status. A relational
DB enforces these at the storage layer; money is `DECIMAL(10,2)`, never float. (A
document store was considered but adds no value for this fixed, related schema.)

**Stack — decoupled Laravel API + Vue SPA.** Separation of concerns, a stateless
versioned API, and container parity across tiers. The SPA never touches the DB.

**Two product tables — staging vs. catalog.** The malformed seed lands verbatim in an
all-string `seed_products` staging table; the import pipeline writes clean, typed,
validated rows into the strict `products` catalog. Staging preserves the raw evidence;
the catalog upholds integrity.

**Seeders vs. import.** Laravel seeders carry ordinary **reference/fixture data** —
`StatusSeeder`, `CategorySeeder` (and the planned demo-user seeder in E12). The
intentionally-malformed product rows are deliberately **not** seeded into the catalog:
they are loaded into the `seed_products` staging table and run through the import
pipeline, which is the heart of the challenge. Seeding handles the trustworthy fixtures;
the pipeline handles the untrusted data.

**Import strategy — normalize → validate → de-duplicate → report.** A layered service
(`App\Services\Import`) with single-responsibility stages. One bad row never aborts the
batch; every row produces a result, so nothing is silently dropped.

- _Normalize:_ trim names, strip currency symbols (`$29.99` → `29.99`), clamp negative
  stock (`-5` → `0`), resolve category ids. **Date-serial weight trap:** several
  `weight_kg` cells hold Excel date serials (~46,000); any weight above a plausibility
  ceiling (1000 kg; the heaviest real item is 35 kg) is treated as corrupted and stored
  as `NULL` — never as a 46,000 kg weight.
- _Validate:_ reject with a specific reason (missing name, non-numeric price, unknown
  category); defensively gate status so risky-but-valid rows import disabled, not live.
- _De-duplicate (SKU policy):_ `products.sku` is `UNIQUE`, so a SKU yields at most one
  product. **Exact duplicates collapse**; **conflicting duplicates** keep one
  representative flagged **"for check"** (status 2) for an analyst, and the variants are
  reported but not imported. Where a collision is genuinely two products, the resolution
  is to re-key one to a new SKU — the pipeline flags this for a human rather than
  auto-minting SKUs.
- _Status gating (0 = disable, 1 = enable, 2 = for check):_ zero-price (`MB-001`,
  `YM-015`) and out-of-stock rows import disabled; duplicate-SKU conflicts import
  for-check; everything else enabled.

**Invalid rows are surfaced, not hidden.** The import returns a structured report:
summary counts (imported / normalized / quarantined / rejected / duplicates / conflicts)
plus per-row outcome, reasons, and original→normalized changes. Viewable in the SPA's
Import page.

**Overselling protection.** Checkout runs the stock check, decrement, fake payment, and
order creation inside one DB transaction, locking each product row with
`SELECT … FOR UPDATE`. Concurrent checkouts are serialized; stock can reach 0 but never
goes negative. (Verified: 6 parallel checkouts on a `stock=1` product → exactly 1
success, 5 rejections, stock 0.)

**Security — untrusted content stored vs. rendered.** All DB access is via
Eloquent/query-builder bindings — the seed's SQL-injection-style strings are inert data,
never concatenated into SQL. Product text is stored raw and **output-encoded at render**:
the SPA uses Vue text interpolation (`{{ }}`) exclusively, never `v-html`, so any
XSS-style payload displays as plain text. Writes go through Form Requests; models use
`$fillable` (no mass-assignment of `id`/timestamps).

**Category as a lookup table.** The 18 categories are a fixed, repeated domain — a
reference table with a foreign key guarantees referential integrity and a single
canonical name, versus a free-string or brittle enum.

**Payment is faked.** `FakePaymentService` takes no card data and contacts no provider;
it returns a pseudo transaction reference and (by config) always succeeds. This is
intentional, per the brief.

**Authentication — basic, token-based (Sanctum), required app-wide.** `/login` checks
credentials against the `users` table and issues a Sanctum personal-access token; the SPA
stores it and sends it as a bearer token. The **entire application is gated** (E13): every
API route except `/login`/`/health` is behind `auth:sanctum`, and a router guard sends any
unauthenticated visitor to the login screen. The token is the session — no server-side
session table (kept stateless, consistent with the schema cleanup). Deliberately minimal —
enough to demonstrate auth and user management. The schema was leaned to
challenge-only tables: Laravel's default `cache`/`jobs`/`password_reset_tokens`/`sessions`
tables were removed and the `.env` drivers set to `file`/`sync`/`array` so nothing depends
on them.

**Seeders are standard Laravel fixtures.** `UserSeeder` (the demo account),
`StatusSeeder` and `CategorySeeder` are textbook reference-data seeders — distinct from
the malformed product rows, which go through the import pipeline rather than being seeded
into the catalog.

## Seed data-quality notes

The seed was audited and curated before import; the malformed cases are retained behind
status gating so the pipeline can demonstrate handling them. Highlights of the 90
staging rows → **88 catalog products (81 enabled / 6 disabled / 1 for-check)**:

- 18 rows with Excel date-serial `weight_kg` → weight nulled, kept (most still sellable).
- `DL-007` negative stock `-5` → clamped to 0, disabled.
- `GK-088` missing weight; `YM-015` / `MB-001` zero price; `VC-001` zero stock; `GC-025`
  patched category — all imported **disabled**.
- `BS-021` appears 3× (2 identical + 1 conflicting) → 1 product, **for check**.
- Injection / test-probe rows (`<script>` XSS, `Robert'); DROP TABLE…`) were removed at
  the seed-curation stage and preserved in the private analyst log; the pipeline and API
  remain provably safe against such input regardless.

## Testing

```bash
docker compose exec backend php artisan test
```

61 tests / 153 assertions cover the graded core: every normalization rule, the
date-serial trap, duplicate-SKU resolution, the 81/6/1 status split, idempotency, CRUD +
each validation failure, search (incl. injection-safety), the checkout/overselling
guard, the orders list/detail endpoints, login + user CRUD, and that every protected
endpoint returns 401 without a token.

## Project layout

```
backend/    Laravel 12 API (app/Services/Import = the pipeline; app/Services/Checkout)
frontend/   Vue 3 SPA (src/views, src/services, src/stores)
docker-compose.yml   the one-command stack
```
