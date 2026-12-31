# Runtime baseline (M02)

Approach A computes the menu on every successful GET. There is no menu cache,
materialized count, worker or static publication. Redis remains an unused M01
service. Functional semantics and canonical key ordering remain those in
[foundation decisions](foundation-decisions.md). The manual fixture is unchanged.

## Responsibilities

`RuntimeMenuProvider` coordinates a `CatalogRepository` snapshot, `MenuBuilder` and
`MenuSerializer`. The repository fetches all categories (at most 2,000 in the
proposed profiles) and SQL-aggregated counts, never all products or associations
into PHP. The builder validates every branch, including hidden/unreachable nodes,
then sorts and prunes categories. Serialization uses strict UTF-8 JSON with fixed
key order, unescaped Unicode/slashes and no final newline. `MenuResult` keeps the
revision and diagnostic query count outside the canonical body.

`MenuProviderInterface` is the shared boundary for later approaches; none are
implemented here. There is no application framework or runtime Composer package.
PHPUnit 12.5.52 is the sole direct development dependency; its transitive packages
are locked in `composer.lock`. The [PHPUnit 12.5 installation requirements](https://docs.phpunit.de/en/12.5/installation.html)
were checked against PHP 8.5.14 and `composer check-platform-reqs`. The base image
already supplies the required test extensions. PDO MySQL is built as before;
the only added OS package is pinned `unzip=6.0-29+deb13u1` for Composer archives.

## SQL alternatives and selection

1. **Recursive category closure and SQL DISTINCT aggregation (selected).**
   A rooted `visible` CTE excludes hidden subtrees. An `ancestry` CTE maps each
   effectively visible node to itself and its visible descendants. Join the
   junction and published products, then `COUNT(DISTINCT product_id)` per ancestor.
   Distinctness covers assignments across both siblings and ancestors. The
   hierarchy is validated before executing recursive SQL. Closure rows are bounded
   by four times category count for valid trees. The outer SELECT uses
   `STRAIGHT_JOIN` to read published products, their associations, then ancestry.
   This keeps product filtering ahead of ancestor expansion.
2. **Bounded four-level expansion (evaluated).**
   `alternative-counts.sql` uses UNION ALL joins for the three possible ancestor
   steps after the same visibility traversal. It is correct under the four-level
   contract and yields identical menu bytes. It duplicates depth-specific SQL
   and is retained only for reproducible plan evaluation, not a second provider.
3. **Stream published assignments to PHP (correctness oracle only).**
   `tests/ReferenceMenu.php` walks ancestor paths and deduplicates one product at
   a time using a different algorithm. It bounds PHP state but transfers every
   published association. The runtime baseline instead asks MySQL to return only
   category counts. This reference does not call production generation or serialization.
4. **Per-category queries, loading product sets into PHP, or summing child counts.**
   Rejected: the first introduces N+1 round trips, product sets scale with catalog
   size, and summation is incorrect for multi-category assignments. These were
   not implemented as deliberately weak benchmark competitors.

The selected statement is [runtime-counts.sql](../database/runtime-counts.sql).
Both SQL alternatives were checked with EXPLAIN JSON and EXPLAIN ANALYZE. The
selection favors the shorter general category traversal with bounded PHP memory;
single diagnostic timings do not establish general superiority over the alternatives.
Actual plans, observations and caveats are in [M02 validation](m02-validation.md).

No schema or index changes are introduced in M02. Existing indexes cover parent
traversal, junction lookups in both directions and product identity/publication.
On large, the default optimizer order expanded ancestry before product lookup and
performed about 2.36 million product lookups, including after ANALYZE TABLE refreshed
statistics. A tested junction-first order reduced that work but still performed
one product lookup per association. The selected published-first order uses the
covering `product_published_id` index, then covering junction PRIMARY lookups and
an internal descendant index on ancestry. It avoids per-ancestor product lookups
without adding indexes or persistent aggregates. The hint is workload-specific:
re-evaluate it if distribution, visibility or update patterns change.
Grouping and distinctness still require work and can use temporary storage. Recursive CTE
materialization and its internal optimizer indexes are per-statement execution
state, not persistent precomputation or application caching.

The [MySQL CTE documentation](https://dev.mysql.com/doc/refman/8.4/en/with.html)
and [EXPLAIN documentation](https://dev.mysql.com/doc/refman/8.4/en/explain.html)
describe these features. EXPLAIN ANALYZE executes the query and reports iterator
timings; these diagnostics are not HTTP latency or a comparative benchmark suite.
The [SELECT documentation](https://dev.mysql.com/doc/refman/8.4/en/select.html)
defines the join-order modifier. Validation refreshed statistics before the final
selection; both pre-refresh and post-refresh evidence are retained.

## Snapshot and concurrent updates

Each generation requires a connection without an existing caller transaction.
The repository sets the **next transaction** to `REPEATABLE READ, READ ONLY`, then
begins it. The first ordinary SELECT reads `catalog_revision` and establishes the
InnoDB consistent snapshot. Category rows and counts are read using that same
connection/transaction. There are exactly three data SELECTs and three transaction
control operations (SET TRANSACTION, BEGIN, COMMIT) on a successful generation.
The SELECT count is independently checked with MySQL's session `Com_select` counter.

MySQL documents that consistent reads in one REPEATABLE READ transaction share
the first read's snapshot and do not lock writers. A catalog update committed
after that read is absent from both category data and counts; the next generation
sees it. Writers must update revision and catalog together, as M01's controlled
writer does. No guarantee is made for out-of-contract writes that omit revision.
DDL during generation is outside this experiment's mutation model.

Reads commit before serialization. On read/build failure, an active transaction
is rolled back and the exception propagates to the HTTP boundary. Existing caller
transactions are rejected rather than committed implicitly. Long-running reads
can retain old row versions and increase database work; no lock-free writer-cost
or throughput guarantee is asserted.

The choices were verified against the official MySQL 8.4 documentation for
[consistent nonlocking reads](https://dev.mysql.com/doc/refman/8.4/en/innodb-consistent-read.html)
and [transaction control](https://dev.mysql.com/doc/refman/8.4/en/commit.html).
The integration test overlaps a real reader transaction with a second connection's
committed name/publication/revision update between revision and category reads.
It asserts the old revision and complete old fixture, then the new revision and
complete new menu on the next generation. A forced SQL error also verifies rollback.

## HTTP behavior

Nginx maps exactly `/api/v1/menu/runtime` to PHP-FPM's `public/runtime.php`. No other
PHP source path is exposed. GET returns 200, canonical JSON and an
`X-Catalog-Revision` header. The body contains no provenance. Responses set
`Content-Type: application/json; charset=utf-8` and `Cache-Control: no-store`.
Each accepted GET creates a provider and performs runtime computation.

Unsupported methods return 405 with `Allow: GET` without connecting to MySQL.
PDO failures return 503; invalid hierarchy and unexpected generation failures
return 500. Both use `{"error":"menu_unavailable"}`. Exception messages, SQL,
credentials and stack traces are not sent to clients; server logging records only
the exception class. PHP display_errors is disabled. The Nginx health endpoint
remains static and works while MySQL is stopped.

Nginx's FastCGI read timeout is 60 seconds; PDO's five-second timeout applies to
connection establishment. There is no retry or fallback representation. These are
local M02 behavior choices, not resolution of cache/worker policies O07–O10.

## Environment notes

Create the ignored `vendor` mountpoint before Compose starts: a nested named
volume cannot create its mountpoint under an already read-only source bind.
`make up` does this automatically. Composer installs into the dedicated
`composer-vendor` volume; the source remains read-only during normal execution.
Maintainer lockfile updates require a separate explicitly writable Composer run.
Never delete an existing volume to pick up source/schema changes implicitly.

The MySQL stop grace period is 60 seconds, following the M01 owner's observed
forced stop with the implicit timeout. This changes shutdown handling only;
query resources and catalog schema remain unchanged. Exact image tags remain
mutable and Debian package availability is not a permanent archive guarantee.
