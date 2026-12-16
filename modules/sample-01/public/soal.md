# Sample Module 01: Product Catalog API

Build a REST API using the provided `dump.sql` database.

## Endpoints

| Code | Method & Path | Auth | Expected |
|---|---|---|---|
| B1 | `POST /api/login` | Public | `200`, returns `{ "token": "..." }` for `admin@mail.com` / `password` |
| B2 | `GET /api/products` | Bearer token | `200`, returns `{ "data": [ ... ] }` with seeded products |
| B3 | `GET /api/products/1` | Bearer token | `200`, returns `{ "data": { "id": 1, "name": "Mechanical Keyboard", ... } }` |
| B4 | `POST /api/products` | Bearer token | `201`, creates a product and returns `{ "data": { "id": ..., "name": "Wireless Mouse", "price": 250000 } }` |
| B5 | `DELETE /api/products/{id}` | Bearer token | `204` or `200`, deletes the created product |

## Student Contract

- `composer.json`, `composer.lock`, and `artisan` must be at the root of the backend ZIP.
- Do not include `vendor/` or `.env`.
- Read database settings from `.env` (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

## Frontend Routes & `data-testid` Table

| Page | Route | Required `data-testid` |
|---|---|---|
| Login | `/login` | `login-email`, `login-password`, `login-submit`, `login-error` |
| Product list | `/products` | `product-card`, `search-input`, `logout-button` |
