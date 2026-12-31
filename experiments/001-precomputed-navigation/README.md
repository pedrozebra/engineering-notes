# 001 - Precomputed Navigation

Status: **M02 runtime baseline implemented; independent review pending**. Only
approach A exists. Cache-aside, precomputed Redis, workers, static publication and
the comparative benchmark suite are not implemented.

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

- [Foundation decisions](docs/foundation-decisions.md): semantics, schema and datasets.
- [Runtime design](docs/runtime-design.md): architecture, SQL alternatives, indexes,
  snapshots, HTTP behavior and official references.
- [M02 validation](docs/m02-validation.md): actual results and raw diagnostic evidence.
- [M02 review remediation](docs/m02-review-remediation.md): provenance and revision-header regressions.

## Setup and reproduction

Requires Docker Engine / Docker Desktop with Compose v2 and a 64-bit Linux
container host. Run from this experiment directory (Make is optional).

1. Copy `.env.example` to `.env`; set different non-empty local DB passwords.
   Do not commit the file. Set HTTP_PORT if 8080 is occupied.
2. Run `mkdir -p vendor` (ignored mountpoint), `docker compose config --quiet`,
   then `docker compose build`. Install the committed lockfile with
   `docker compose run --rm --no-deps php composer install --no-interaction --prefer-dist`.
   Start with `docker compose up -d --wait`. Composer packages live in the project's
   named `composer-vendor` volume; normal application source mounts are read-only.
3. Check `docker compose ps` and `curl --fail http://127.0.0.1:8080/health.json`
   (adjust port if configured). This is only an Nginx health response. For isolated
   validation choose an unused `COMPOSE_PROJECT_NAME` and an available `HTTP_PORT`;
   do not reuse another experiment's database volume.
4. Seed: `docker compose run --rm php php bin/seed.php small`.
   Use medium or large and optional integer seed as desired. Seeding **replaces
   all catalog rows in this experiment's database** atomically and updates its
   revision. Never point it at another database.
5. Tests: `docker compose run --rm php php tests/foundation.php`.
   Tests replace the experiment dataset, check the hand-authored fixture,
   constraint failures and two clean generations of small. To test medium/large,
   pass `-e TEST_PROFILE=medium` or `-e TEST_PROFILE=large` to compose run.
   The pure subset uses `docker compose run --rm --no-deps php php tests/foundation.php --pure`.
   M01's foundation executable is unchanged. For M02 run
   `docker compose run --rm --no-deps php vendor/bin/phpunit --testsuite unit` and
   `docker compose run --rm php vendor/bin/phpunit --testsuite integration`.
   Start all services before integration tests: they call the real Nginx/PHP-FPM endpoint.
   `docker compose run --rm --no-deps php composer validate --strict` and
   `docker compose run --rm --no-deps php composer check-platform-reqs` check the lock/platform.
6. Stop with `docker compose down`. Only if you explicitly want to delete this
   experiment's catalog volume, use `docker compose down -v`; this destroys its
   synthetic data. Changing schema or initial DB credentials requires a clean
   dedicated volume (or an explicit migration). For a volume initialized before
   the M01 positive-product-ID fix, validate against a new, isolated Compose
   project/volume rather than deleting the existing one. The init SQL is not
   re-executed on an existing data directory.

Make aliases: `make up`, `make install`, `make seed PROFILE=small SEED=20270101`,
`make test PROFILE=small`, `make test-pure`, `make lint`, `make unit`, `make integration`,
`make status`, `make down`. `make up` creates the ignored vendor mountpoint.
PHPUnit is pinned to 12.5.52; all transitive packages are locked. The image adds
only pinned unzip for Composer archives; required test extensions already exist.

## Runtime endpoint and diagnostics

After seeding, run `curl --fail --include http://127.0.0.1:8080/api/v1/menu/runtime`.
Every GET recomputes the menu with three data SELECTs in one consistent snapshot.
The canonical body excludes provenance; `X-Catalog-Revision` carries the revision.
Responses use `application/json; charset=utf-8` and `Cache-Control: no-store`.
Unsupported methods return 405; database errors return controlled 503 JSON and
invalid hierarchies controlled 500 JSON. No runtime cache or fallback exists.

Capture the actual seed command's JSON output, then pass it to the diagnostic.
Run this after tests, which replace the catalog. These commands replace only the
dedicated synthetic catalog; choose `medium` or `large` and another seed as needed:

```bash
docker compose run --rm -T php php bin/seed.php small 20270101 > /tmp/navigation-generation.json
docker compose run --rm --no-deps -T php php bin/diagnose-runtime.php - < /tmp/navigation-generation.json
```

The diagnostic requires the profile, integer seed, revision string, three entity
counts and logical SHA-256 from `seed.php`; it never assumes the default seed.
It regenerates the logical stream to verify the claimed seed, then checks the
persisted digest and revision before and after all diagnostic phases. Runtime,
reference and digest revisions must agree with the captured generation metadata.
Stale metadata, mismatched provenance or a committed catalog change cause failure
without a successful report. Revision detection assumes writers increment the
revision atomically with every change, as the seed command does. Metadata proves
consistency with the deterministic generator, not authenticated generation history.

A metadata file accessible inside the container can replace `-`. Append `--plans`
only when EXPLAIN / EXPLAIN ANALYZE is required; the default run checks both SQL
results without executing plans. The diagnostic checks an independent streaming
reference, records digests and PHP peak memory, and counts generation SELECTs.
It is not a benchmark runner. The three-SELECT count excludes provenance,
reference and plan queries. Avoid concurrent catalog writers. Historical results
remain in [M02 validation](docs/m02-validation.md); the focused follow-up and its
limits are in [M02 review remediation](docs/m02-review-remediation.md).
Stop services with `docker compose stop --timeout 60` when retaining containers
and volumes is desired.

## Working article titles

- English: *The fastest query is the one you never execute*
- Italian: *La query più veloce è quella che non esegui*

These titles do not imply a performance conclusion. Follow the repository
[editorial principles](../../docs/editorial-principles.md) and
[roadmap](../../docs/roadmap.md). M03 requires a separate assignment after M02 review.
