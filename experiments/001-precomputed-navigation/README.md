# 001 - Precomputed Navigation

Status: **M01 foundation implemented, runtime validation pending**. No menu
provider, cache strategy, worker or benchmark exists yet.

## Research question

Under which conditions does moving data computation outside the HTTP request
lifecycle improve application performance, scalability and reliability compared
with optimized runtime computation and conventional caching?

DemoCommerce is a fictional e-commerce platform whose public navigation menu is
derived from a synthetic product catalog. Compare optimized runtime computation,
Redis cache-aside, precomputed Redis and static precomputed JSON served by Nginx.
Correctness and equivalent content must be established before performance comparison.

## Design and reproduction

- [Experiment design](docs/experiment-design.md): scope, hypotheses and open decisions.
- [Methodology](docs/methodology.md): proposed scenarios, measurements and raw evidence.
- [Acceptance criteria](docs/acceptance-criteria.md): observable checks for future implementation.
- [Limitations](docs/limitations.md): anticipated constraints on interpretation.

- [Foundation decisions](docs/foundation-decisions.md): resolved O01–O06,
  schema, deterministic generation, canonical JSON and selected image tags.

## Setup and reproduction

Requires Docker Engine / Docker Desktop with Compose v2 and a 64-bit Linux
container host. Run from this experiment directory (Make is optional).

1. Copy `.env.example` to `.env`; set different non-empty local DB passwords.
   Do not commit the file. Set HTTP_PORT if 8080 is occupied.
2. Run `docker compose config --quiet`, then `docker compose up -d --build --wait`.
3. Check `docker compose ps` and `curl --fail http://127.0.0.1:8080/health.json`
   (adjust port if configured). This is only an Nginx health response.
4. Seed: `docker compose run --rm php php bin/seed.php small`.
   Use medium or large and optional integer seed as desired. Seeding **replaces
   all catalog rows in this experiment's database** atomically and updates its
   revision. Never point it at another database.
5. Tests: `docker compose run --rm php php tests/foundation.php`.
   Tests replace the experiment dataset, check the hand-authored fixture,
   constraint failures and two clean generations of small. To test medium/large,
   pass `-e TEST_PROFILE=medium` or `-e TEST_PROFILE=large` to compose run.
   The pure subset uses `docker compose run --rm --no-deps php php tests/foundation.php --pure`.
6. Stop with `docker compose down`. Only if you explicitly want to delete this
   experiment's catalog volume, use `docker compose down -v`; this destroys its
   synthetic data. Changing schema or initial DB credentials requires a clean
   dedicated volume (or an explicit migration). For a volume initialized before
   the M01 positive-product-ID fix, validate against a new, isolated Compose
   project/volume rather than deleting the existing one. The init SQL is not
   re-executed on an existing data directory.

Make aliases: make up, make seed PROFILE=small SEED=20270101, make test,
make test-pure, make lint, make down. For actual local runs record Docker and
Compose versions, image digests and `php -v`, `composer --version` inside the PHP
container. Runtime and digest validation are pending; no test results or timing
claims are asserted here.

## Working article titles

- English: *The fastest query is the one you never execute*
- Italian: *La query più veloce è quella che non esegui*

These titles do not imply a performance conclusion. Follow the repository
[editorial principles](../../docs/editorial-principles.md) and
[roadmap](../../docs/roadmap.md). M02 is the next milestone only after M01 owner review and validation.
