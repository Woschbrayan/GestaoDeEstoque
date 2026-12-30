# Inventory Manager

A small inventory system: products, stock movements, low-stock alerts, reports and an API for other systems.

![Overview with the products to restock and the latest movements](docs/screenshots/overview.jpg)

## The problem

A stock spreadsheet shows a number but not how it got there. Two people can take the last item at the same time, a retried integration can subtract it twice, and nobody knows who made the correction. Here every balance is the result of a history that is only ever added to.

## Features

- Product catalog with SKU, category, unit cost and minimum stock; search and filters
- Receipts, issues and counts, each with the person, the note and the resulting balance
- List of what to restock first, plus a daily email to managers
- Movements by period and stock value, on screen and in CSV
- Three roles, user administration and password change
- Versioned JSON API with read-only or read-and-write tokens

| | Operator | Manager | Administrator |
|---|:-:|:-:|:-:|
| See products and record movements | ✓ | ✓ | ✓ |
| Edit products and categories, see reports | | ✓ | ✓ |
| Manage users | | | ✓ |

![Product page with the movement form and its history](docs/screenshots/product.jpg)

![Four screens at phone size](docs/screenshots/phones.jpg)

## Stack

PHP 8.3+, Laravel 13, Inertia 3, React 19, TypeScript, Tailwind CSS 4, Sanctum. SQLite by default; MySQL and MariaDB also work.

## How the stock stays right

Every change goes through one class, [`RecordMovement`](app/Actions/RecordMovement.php), used by the pages, the API and the demo data:

1. It locks the product row, so simultaneous requests for the same product wait for each other.
2. It refuses an issue larger than the balance.
3. It writes the movement and the new balance in the same transaction.
4. A repeated idempotency key returns the first movement instead of recording another.

Movements cannot be edited or deleted through the models; a mistake is corrected by a count, which requires a reason. `php artisan stock:verify` compares every balance with the sum of its movements.

```
app/Actions        the stock rule
app/Http           pages, API and validation
app/Support        report query and CSV export
app/Console        alert, verification and first administrator
resources/js       React pages and components
```

## Run it

You need PHP 8.3+, Composer and Node.js 22+.

```bash
git clone https://github.com/Woschbrayan/GestaoDeEstoque.git
cd GestaoDeEstoque
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000 and sign in as `admin@example.com`, `manager@example.com` or `operator@example.com` with the password `password-123`. All demo data is made up.

For a real installation, skip `--seed` and create the first administrator:

```bash
php artisan migrate
php artisan app:create-admin you@example.com
```

### Docker

```bash
SEED_DEMO_DATA=true docker compose up --build
```

Open http://localhost:8080. The database and the application key stay in the `app-data` volume.

### Configuration

| Variable | Use |
|---|---|
| `APP_TIMEZONE` | Defines "today", the report dates and the time of the daily email |
| `DB_CONNECTION`, `DB_*` | Database; SQLite when not changed |
| `MAIL_*` | Mail server; by default emails are only written to the log |

The daily email needs Laravel's scheduler. Docker Compose already runs it; elsewhere, add `* * * * * php /path/to/artisan schedule:run` to cron.

## API

Create a token on the Account page and send it as `Authorization: Bearer <token>`, with `Accept: application/json`.

| Request | Result |
|---|---|
| `GET /api/v1/products` | Active products. Accepts `search`, `low=1`, `per_page` (up to 100) and `page` |
| `GET /api/v1/products/{sku}` | One product and its stock |
| `POST /api/v1/products/{sku}/movements` | Records a movement |

```bash
curl -X POST http://localhost:8000/api/v1/products/OFF-001/movements \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -H "Idempotency-Key: order-1042" \
  -d '{"type": "issue", "quantity": 2, "note": "Order 1042"}'
```

`type` is `receipt`, `issue` or `count`; for a count, `quantity` is the quantity found and `note` is required. Repeating a request with the same key returns `200` and the original movement instead of `201`.

## Tests

```bash
php artisan test
vendor/bin/pint --test
npm run lint && npm run build
```

CI runs them on PHP 8.3 and 8.4, checks the dependencies for known vulnerabilities, builds the Docker image and opens the sign-in page.

## Security

- No public registration. Sign-in is blocked for a while after five failures.
- Passwords and API tokens are stored as hashes; a token is shown once and expires after a year.
- Deactivating someone ends their access and revokes their tokens. The last administrator cannot be removed.
- CSV cells that look like formulas are neutralized.

## Limitations

- One warehouse and whole units only; use a smaller unit, such as grams, for fractions.
- Stock value uses the current unit cost, not an average or first-in-first-out cost.
- Amounts are shown in Brazilian reais.
- There is no password recovery by email; an administrator sets a new password.

## Roadmap

- Several warehouses with transfers between them
- Barcode reading with the phone camera
- Product import from CSV
