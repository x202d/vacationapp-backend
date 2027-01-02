# Vacation App — Backend

REST API for a vacation planning application. Manage events, checklists, templates, and users with calendar (ICS) integration and PDF export.

## Tech Stack

- **PHP 8.5** + **Symfony 7.4**
- **Doctrine ORM** with **MySQL 8.4**
- **Dompdf** for PDF generation
- API-token based authentication
- Docker & Docker Compose for deployment
- GitLab CI/CD (lint, tests, build, deploy)

## Quick Start

```bash
# 1. Clone and install dependencies
git clone <repo-url> && cd backend
composer install

# 2. Configure environment
cp .env .env.local
# Edit DATABASE_URL, APP_SECRET, MAILER_DSN, etc.

# 3. Set up the database
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 4. Start the server
symfony server:start
```

### Docker Compose

```bash
docker compose up -d
```

See `docker-compose.yml` for service configuration (backend, database).

## Project Structure

| Directory       | Description                        |
|-----------------|------------------------------------|
| `src/Controller`| API endpoints                      |
| `src/Entity`    | Doctrine entities                  |
| `src/Service`   | Business logic (calendar, mail, PDF, settings) |
| `src/Command`   | Console commands (user management, mail) |
| `src/Security`  | API token authenticator            |
| `src/DTO`       | Data transfer objects              |
| `migrations/`   | Doctrine database migrations       |
| `tests/`        | PHPUnit test suite                 |

## API Features

- **Events** — Create, edit, and manage vacation events with items and statuses
- **Templates** — Reusable event templates with categories and tour types
- **Calendar** — ICS calendar feed for external calendar clients
- **PDF** — Generate printable checklists for events
- **Users** — User management with API-token authentication
- **Settings** — Configurable application settings
- **Smarthome** — Read-only overview of temperatures and smart plugs and their history

### Smarthome

The backend reads the values from the SmarthomeMetrics API and caches them for 30 seconds.
Set these variables in `.env.local` or in the environment of the container:

| Variable            | Description                                                        |
|---------------------|--------------------------------------------------------------------|
| `METRICS_API_URL`   | Base URL without `/api`, e.g. `https://metrics.example.com`        |
| `METRICS_API_TOKEN` | `API_TOKEN` of SmarthomeMetrics. Never expose it to the frontend.  |

Supported metrics: `temperature`, `setpoint_temperature`, `power`, `voltage`, `current`.
`GET /api/smarthome/history?endpoint=<endpointId>&range=1h|12h|24h|7d|30d` returns average, minimum and maximum per interval
(1 minute to 6 hours, depending on the range). For `power` it also returns the energy of the range in kWh and the share of
the range that has readings (`coverage`). It needs a SmarthomeMetrics version with `/api/measurements/series`.

`GET /api/smarthome/energy` returns the energy of each plug for today and the current month in kWh. It is calculated from the
measured power, times without readings do not count. Days start at midnight in `Europe/Berlin`. The price per kWh is the user
setting `electricity_price` (cents), the frontend calculates the cost.

All three endpoints return 503 if a variable is missing and 502 if the metrics API fails.

## Development

```bash
# Run the full check suite (lint, CS, PHPStan, tests)
composer check

# Individual tools
composer lint          # PHP syntax + composer validation
composer cs-check      # PHP-CS-Fixer dry run
composer phpstan       # Static analysis
composer phpunit       # Run tests
```

## CI/CD Pipeline

| Stage      | Jobs                              |
|------------|-----------------------------------|
| Validate   | Composer, PHP lint, CS fix, PHPStan |
| Test       | PHPUnit with MySQL service        |
| Build      | Docker image: `dev` branch -> `dev`, git tag -> version and `latest` |
| Deploy     | SSH-based rolling update          |

## Disclaimer

This is a hobby/fun project. No guarantees are made regarding functionality or bug-free operation. Feedback and suggestions are always welcome!

## Contact

**x202d@tuemmler.me**
