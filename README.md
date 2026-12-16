# Tabijalan

A **B2B travel-planning API** for travel agencies. An agency sends a budget, dates, travellers and
interests, and gets back a day-by-day trip plan with a cost breakdown, its own selling price and
margin, and weather and disaster flags for every day. When conditions or prices change for a saved
trip, the agency gets a signed webhook.

There is no traveller app: the product is the API, its docs and its reliability.
Regions covered: **Japan** and **Indonesia**.

![API docs page](assets/screenshot-docs.png)

## Features

- **Trip plans** (`POST /v1/plans`): cities picked and ordered by interest match, season, weather, risk and cost; day-by-day items; template text in English and Indonesian
- **Margin-aware pricing**: cost, agency selling price (cost + the agency's markup) and margin on every plan
- **Budget fitting**: cheaper hotel tier first, then fewer cities, otherwise flagged as over budget (never silently exceeded)
- **Cheaper dates**: the same trip ±3 days with cost, margin and risk per date
- **Reprice** a saved plan and see the difference from the old quote
- **Conditions**: Open-Meteo weather, GDACS disaster alerts and demo advisories, turned into a risk level per day
- **Signed webhooks** (`plan.risk_changed`, `plan.price_changed`) with retries
- **Multi-tenant**: one agency never sees another's plans; per-agency rate limits, monthly plan quota and usage metering
- **Docs**: OpenAPI spec (`openapi.json`), a local docs page and a Bruno collection

## Example

```
curl -X POST http://127.0.0.1:8001/v1/plans \
  -H "Authorization: Bearer <token>" \
  -H "Idempotency-Key: agy-2027-0042" \
  -H "Content-Type: application/json" \
  -d '{
    "region": "JP",
    "origin": "CGK",
    "startDate": "2027-04-02",
    "days": 6,
    "travellers": 2,
    "budget": { "amount": 45000000, "currency": "IDR" },
    "interests": ["culture", "food"],
    "pace": "normal",
    "hotelTier": "mid",
    "locale": "en"
  }'
```

The response holds the days and their items, the totals, the agency's selling price and margin, a risk level
and flags per day, and the reasons each city was chosen. Every price carries
`"priceSource": "simulated"` and every weather or alert block carries `asOf`.

## Architecture

```mermaid
flowchart LR
    AG[Agency system] -->|Bearer token| API[Laravel API]
    API --> PL[Planning]
    PL --> CAT[(Catalogue)]
    PL --> CON[Conditions]
    PL --> PR[Pricing]
    SCH[Scheduler] --> W[Weather every 3 h]
    SCH --> G[GDACS every 30 min]
    SCH --> P[Price walk hourly]
    G -->|new alert near a saved plan| RC[Recheck saved plans]
    P -->|price moved more than 5%| RC
    RC -->|signed webhook| AGW[Agency webhook URL]
```

A modular monolith with six modules (`Agencies`, `Catalogue`, `Conditions`, `Pricing`, `Planning`,
`Webhooks`); Deptrac enforces their boundaries in CI. Every outside data source (prices, weather, hazards,
advisories, photos) sits behind an interface with a fake for tests, so the
simulated prices can later be swapped for a real provider with one new class.

## Tech stack

Laravel 13, PHP 8.4, SQLite (Postgres-ready via `.env`), Sanctum tokens with abilities, database queue
and cache, Scramble (OpenAPI), Pest, PHPStan (level max), Pint, Deptrac, GitHub Actions.

## Using the API

- **Auth:** create an agency with `php artisan agency:create "Name"`, then send the printed token as a bearer token. Tokens carry abilities such as `plans:write` and `plans:read`.
- **Errors** are `application/problem+json`.
- **Idempotency:** `POST /v1/plans` needs an `Idempotency-Key` header (8+ characters). The same key with the same body returns the same plan.
- **Webhooks:** verify `X-Signature: t=<unix>,v1=<hex HMAC-SHA256 of "t.body">` within 5 minutes, using the secret shown once at registration. `X-Event-Id` lets you drop duplicates. Retries run after 1 min, 5 min, 30 min, 2 h and 12 h, then the endpoint is disabled.
- **Limits:** free tier 60 requests/min and 500 new plans per month; pro tier 600 requests/min and unlimited plans. Request bodies up to 64 KB.

## Run it locally (no Docker)

Needs PHP 8.4 and Composer.

```
composer setup                          # install, .env, key, SQLite file, migrate
php artisan migrate:fresh --seed        # catalogue, demo FX rates, demo advisories, price history
php artisan agency:create "Sakura Tours"   # prints the token once (--tier=pro for 600/min)
php artisan serve --port=8001

# background work (separate terminals)
php artisan queue:work                  # webhooks, rechecks
php artisan schedule:work               # weather, GDACS, prices, rechecks

php artisan conditions:refresh          # fetch weather + one GDACS poll (needs network)
```

Docs: http://127.0.0.1:8001/docs/api (local only), `openapi.json` in the repo root, and the
`bruno/` collection.

Quality gate: `composer check` (Pint, PHPStan, Deptrac, Pest) and `composer audit`.

## Data sources and honesty notes

- **Prices are simulated.** Flights, hotels and transport come from a deterministic formula plus an hourly random walk. They are not live fares and can't be booked. FX rates are demo values.
- **Seed data is approximate:** destinations, attractions, tickets, climate and best months (sakura, rainy season, monsoon) are estimates. Advisories are fictional demo records marked "DEMO".
- **Open-Meteo** weather: the free API is for non-commercial use only; data under CC BY 4.0. A commercial product would need their paid plan.
- **GDACS** alerts (European Commission JRC and the UN) are for information only. Risk flags say "check official advisories", never "safe to travel".
- **Unsplash** photos (optional, needs `UNSPLASH_ACCESS_KEY`) are hotlinked with the photographer attribution the API returns.

## Known limits

- API tokens don't expire yet (they can be revoked with `agency:revoke-token`).
- Webhook secrets have no rotation endpoint: delete and re-register.
- A replayed `POST /v1/plans` returns the stored quote even after it expires; use reprice for current prices.
