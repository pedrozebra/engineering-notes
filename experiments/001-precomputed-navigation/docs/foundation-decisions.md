# Foundation decisions (M01)

These are experiment-specific design choices, not general e-commerce rules.

## O01–O03: functional semantics

A product is eligible if published and associated with at least one effectively
visible category. Effective visibility requires the category and every ancestor
to be visible. No promotion of hidden descendants. For each visible node count
the distinct eligible product IDs directly assigned to it or to effectively visible
descendants. A hidden assignment does not count towards a visible ancestor; a
separate visible assignment does. Keep a visible ancestor with no direct products
if its subtree has eligible products; prune all zero-count nodes.

Use stable positive integer IDs; root and sibling slugs are unique (case-sensitive
ASCII). Image is the category's own nullable URL; no inheritance, network lookup,
or placeholder. URLs are synthetic strings. Sort sibling arrays by sort_order
ascending then id ascending. Hierarchy is a forest, maximum four levels; reject
cycles, self-parenting, missing parents and excess depth before menu generation
(M02). Foreign keys enforce parent existence; the schema alone does not enforce
acyclicity or maximum depth. M01's controlled writer inserts parents before children
with increasing IDs. Only the isolated experiment database may be replaced.

The manual fixture is independent of the generator. Electronics contains P1, P2,
P5, hence count 3, even though P1 appears at three nodes; Phones count 2; Computers
count 1. Hidden branches, unpublished-only nodes and empty roots are omitted.
The checked-in expected JSON remains a hand-authored oracle, independent of the
implementation. M02 now compares actual runtime output byte for byte with it.
M01 tests validate fixture loading, encoding and database constraints.

## O04: deterministic dataset

Profiles retain the 10k/100, 100k/500 and 1m/2k product/category sizes.
Default seed 20270101; override with an integer 0–999999999. Four levels occupy
10%, 20%, 30%, 40% of categories; parent selected from the preceding level.
Each draw is SHA-256 of seed, domain and ID, first four bytes unsigned big-endian
modulo the requested bound. Independent domains avoid dependence on loop order.
Approximate probabilities: 10% hidden categories, 10% missing images, 20%
unpublished products, 25% of products with a second distinct category.
The first assignment is the minimum of two uniform draws (skew toward lower IDs);
the last 10% of category IDs are leaf nodes intentionally without assignments.
These percentages are model parameters, not observed measurements. Products have
fixed UTC timestamps, deterministic names and unique SKUs. Order values 0–19
intentionally create ties. Logical SHA-256 streams tables in fixed order with a
table-name line followed by JSON arrays (PDO stringified non-null scalar fields,
null unchanged), LF separators, UTF-8, no escaped slashes or Unicode, PK ordering.
Revision is excluded from digest. Counts and digest are reported, not guessed.

## O05: canonical JSON and revision

UTF-8 compact JSON object with categories array. Each node has keys in exactly
this order: id (integer), name (string), slug (string), imageUrl (string or null),
productCount (integer), children (array, including empty). No trailing newline in
HTTP body, no timestamps or revision in payload. The fixture file has a final LF
for source control; compare its trimmed contents. PHP JSON_THROW_ON_ERROR,
JSON_UNESCAPED_UNICODE and JSON_UNESCAPED_SLASHES; no other normalization.
For a stable catalog state, A–D must produce byte-identical payloads.

catalog_revision is a singleton monotonically increasing counter updated in the
same transaction as every controlled catalog mutation; rollback must roll back
both. Initial revision zero means empty catalog. Read a revision and data in one
consistent snapshot; never derive revision from wall-clock times. Later milestones
must enforce this writer/snapshot contract and record provenance separately from
the canonical payload; no arbitrary out-of-band writes during runs. M01 implements
the seed transaction and consistent digest. M02 adds request-side snapshots; see
[runtime design](runtime-design.md).

## O06: environment and sources

Selected exact image tags (official listings consulted; tag pins are not immutable
digests): PHP 8.5.14 FPM Debian trixie, MySQL 8.4.13, Redis 8.4.10, Nginx 1.30.9,
Composer 2.11.4. PHP PDO MySQL is built using the official helper. PHP and
MySQL/Redis/Nginx are isolated; only the Nginx health endpoint binds to loopback.
Resource ceilings: PHP 2 CPUs/1 GiB, MySQL 2 CPUs/2 GiB, Redis 1 CPU/256 MiB,
Nginx 1 CPU/128 MiB. These are starting constraints, not tuned settings.
MySQL data lives in a dedicated named volume. Use a 64-bit Linux container host
or Docker Desktop with Compose v2; record host and actual image digests on run.
M01's original authoring environment could not pull images or run compatibility
checks. Owner validation subsequently passed all 69 foundation checks. M02 records
fresh executable validation and actual digests in [its validation record](m02-validation.md).
Exact tags may be refreshed only with documentation and a new validation run.

M01's dependency-free PHP test executable is retained unchanged. M02 adds Composer
autoloading and PHPUnit 12.5.52 with a committed lockfile. PHPUnit 12.5 documentation
confirms PHP 8.3+; actual compatibility is verified with PHP 8.5.14. Grafana k6
1.8.3 is listed by its verified publisher; benchmark image and exact digest
will be checked when M05 introduces a runner. Neither tool is installed or
used by M01. k6 remains deferred; no comparative performance conclusions are made.

Indexes support parent/order traversal, sibling slug uniqueness, published-product
filtering and both directions of the junction. M02 evaluates these indexes in
[runtime design](runtime-design.md) and adds no schema or denormalized index.

Primary references (official listings/documentation consulted):
- [PHP official image](https://hub.docker.com/_/php) and [tag list](https://github.com/docker-library/docs/blob/master/php/README.md)
- [MySQL official image](https://hub.docker.com/_/mysql)
- [Redis official image](https://hub.docker.com/_/redis)
- [Nginx official image](https://hub.docker.com/_/nginx)
- [Composer official image](https://hub.docker.com/_/composer)
- [MySQL foreign key constraints](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html)
- [PHP PDO MySQL driver](https://www.php.net/manual/en/class.pdo-mysql.php)
- [Docker Compose startup order](https://docs.docker.com/compose/how-tos/startup-order/)
- [PHPUnit 12.5 installation](https://docs.phpunit.de/en/12.5/installation.html)
- [Grafana k6 image tags](https://hub.docker.com/r/grafana/k6/tags)

O07–O10 remain open for their assigned milestones. M02 implements the runtime
provider only; caching, workers, JSON publication and the benchmark runner remain deferred.
