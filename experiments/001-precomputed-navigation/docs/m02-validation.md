# M02 validation record

M02 implements runtime approach A only. This record is development validation and
preliminary diagnostics, **not the final comparative benchmark suite**.
No cache-aside, Redis request path, worker, static publication or k6 runner exists.

## Revision and environment

M01 PR #2 was verified merged; main was safely fast-forwarded to
`01b33c06999dce115647448cd5f329f6d99d7f6d`. Work used `feat/m02-runtime-baseline`.
Validated implementation commit: `15bf2aa6fc6c7b9ce7c0de572b32327ce25ab6e7`. Tests ran against the identical
source working tree before that focused commit; the following documentation commit
adds this record. The original fixture, schema, dataset generator and M01 test
executable are unchanged.

Run: 2026-12-31T14:25:51+00:00 through 2026-12-31T14:47:05+00:00. See
[environment.json](validation/m02/environment.json) for host/software/resource
metadata and [image-digests.log](validation/m02/image-digests.log) for actual registry
digests and the locally built PHP image ID. PHP 8.5.14, MySQL 8.4.13, Composer
2.11.4 and PHPUnit 12.5.52 were exercised on linux/amd64 WSL2/Docker Desktop.
The host exposes 12 logical CPUs and about 15.55 GiB to WSL. Services retain
the M01 CPU/container memory ceilings; PHP's configured script limit is 256M.

The project `engineering-notes-001-m02-validation` used a fresh synthetic
`navigation` database volume and port 18083 on loopback. Existing `.env` credentials
were reused without changes. No other database or existing volume was seeded.

## Commands and outcomes

Commands below run from the experiment directory with
`COMPOSE_PROJECT_NAME=engineering-notes-001-m02-validation` and `HTTP_PORT=18083`.
`dc` in raw command identifiers means `docker compose`.

| Actual command | Outcome |
|---|---|
| `docker compose --progress plain build` | Exit 0 after adding pinned unzip |
| `docker compose up -d --no-build --wait --wait-timeout 360` | Exit 0 after creating vendor mountpoint |
| `docker compose run --rm --no-deps -T php composer install --no-interaction --prefer-dist` | Exit 0; 24 locked dev packages; repeat install had nothing to change |
| `docker compose run --rm --no-deps -T php composer validate --strict` | Exit 0 |
| `docker compose run --rm --no-deps -T php composer check-platform-reqs` | Exit 0; all required extensions available |
| `make lint` with the project environment | Exit 0 for all author PHP files, including diagnostic/test helpers |
| `docker compose run --rm --no-deps -T php vendor/bin/phpunit --testsuite unit --testdox` | Exit 0; 17 tests / 32 assertions |
| `docker compose run --rm -T php vendor/bin/phpunit --testsuite integration --testdox` | Exit 0 with selected SQL; 14 tests / 73 assertions |
| `docker compose run --rm -T -e TEST_PROFILE=<profile> php php tests/foundation.php` | Exit 0 for small, medium and large; 23 checks each (69 total) |
| `docker compose run --rm --no-deps -T php php bin/diagnose-runtime.php <profile> --plans` | Exit 0 for all profiles with selected SQL |
| `docker compose run --rm --no-deps -T php php tests/http-smoke.php success` | Exit 0 for each profile; HTTP 200 and independent byte equivalence |
| `curl --fail --silent --show-error --max-time 60 http://127.0.0.1:18083/api/v1/menu/runtime` with output/header files | Exit 0 on large; captured body hash matches the independent reference |
| `docker compose stop --timeout 60 mysql`, failure smoke, then MySQL-only restore | Each exit 0; GET 503, POST 405, health 200; restored GET 200 |
| `nginx -t`, `php-fpm -t` inside their containers | Both exit 0 |
| `docker compose stop --timeout 60` | Exit 0; all four experiment containers stopped with exit 0 |

Raw outcomes are in [exits.json](validation/m02/exits.json),
[unit-final.log](validation/m02/unit-final.log),
[integration-selected.log](validation/m02/integration-selected.log), and the
profile logs under [validation/m02](validation/m02). No application test failure
was hidden. Earlier successful development runs are distinct from the final SQL
run; test names in the final integration log cover the selected implementation.

The integration suite establishes byte-for-byte equality with the existing manual
oracle; additional hand-written expected strings cover a single node, descendant-only
eligibility and cross-sibling/ancestor deduplication. It rejects invalid hierarchies,
checks deterministic ordering and encoding, overlaps two real database sessions
around a committed update, checks revision provenance and verifies rollback after
a real missing-table SQL error. HTTP tests exercise Nginx/PHP-FPM, not a mock server.

## Dataset and runtime observations

Seed: **20270101**. M01's two-generation repeatability checks passed per profile.
Dataset counts/digests match the previous owner validation; no generator changed.
After selecting the SQL order, large was checked in place and medium/small were
seeded once each for final runtime checks. Statistics were refreshed with
`ANALYZE TABLE categories,products,product_categories` before final diagnostics.
That is validation preparation, never a request-path action.

| Profile | Products | Categories | Associations | Menu bytes | One CLI generation (ms) | PHP peak allocated bytes |
|---|---:|---:|---:|---:|---:|---:|
| small | 10,000 | 100 | 12,541 | 8,594 | 327.543 | 4,194,304 |
| medium | 100,000 | 500 | 124,908 | 43,543 | 875.810 | 4,194,304 |
| large | 1,000,000 | 2,000 | 1,249,462 | 172,587 | 3851.934 | 4,194,304 |

These are individual developer diagnostics, not latency percentiles, capacity,
production expectations or resource savings. No randomized/repeated benchmark
protocol was used. They include connection-independent generation work and SQL
round trips, but exclude the independent reference and EXPLAIN executions. SQL
operator timings below are instrumented database timings, not HTTP latencies.
The PHP peak is allocated PHP memory during generation, not total MySQL/container
memory; database grouping/materialization costs remain visible in the plans.

Each generation made **3 SELECTs**, independently confirmed by the session
`Com_select` delta of 3; transaction control adds SET TRANSACTION, BEGIN and COMMIT.
The test-only PDO observer also confirms every provider invocation executes all
three queries anew. The HTTP mutation test sees new content on the next request.

Actual digests (full raw diagnostics are also linked below):

- **small dataset:** `25e1ff8e036e0f98bac9a44e482625b70ff30869f081eb0e36a2617850024d99`; **menu:** `38c2c9ee37809087a10082e82a4332c127508640518ec182d9b39b252b9a69cc`.
- **medium dataset:** `f81f92f06fee075321756878b4314c95a78f6c7b3a00d44e88c3b6ad47c95896`; **menu:** `fee9dfc780a9db3fd410984d6125be3e591f96cc1561a9f254ec0ecabb8c0fd5`.
- **large dataset:** `b1acbc4a0c93049f2bbdd1067487875afe900bee53f4c0774dcf6c8a56dde7d4`; **menu:** `9c7f5e452b776aa3a8c264288cf460a38ab2383a2da9470dcb5f31e7e8e05e0c`.

For all three profiles, the production output matched a different flat-assignment
streaming oracle and the bounded SQL alternative byte for byte. HTTP matched the
independent oracle too. Revisions differ across seed/test runs by design and are
kept in provenance headers/results, outside canonical menu bytes.

## Query strategies, plans and indexes

See [runtime design](runtime-design.md) for all considered strategies and snapshot
semantics. No schema/index change or persistent aggregate was introduced.

The initial optimizer-order recursive query was correct but expanded ancestors
before filtering products on large. It performed about 2.36 million product primary
lookups; after an explicit statistics refresh it still chose that shape. A junction-first
candidate reduced lookup work. The selected published-first order uses existing
`product_published_id`, junction PRIMARY and an internal ancestry descendant index.
It scans 800,238 published products, performs junction lookups for those products,
and expands their 999,542 published assignments, rather than looking up each product
again for each ancestor. It still produces about 1.89 million rows before DISTINCT
grouping and returns 1,377 nonempty visible category counts on large.

The `STRAIGHT_JOIN` choice is based on those observed operators and bounded PHP
memory, not a universal performance claim. CTE cardinality estimates were noticeably
different from actuals. It must be reassessed for different distributions. In
particular, the single medium observations differed between early and final runs;
no cross-run speedup or universal improvement is claimed. Background purge, cache
state, sampling and execution order were not controlled as a final benchmark.

The bounded four-level expansion also returned identical content but duplicates
depth-specific SQL without removing DISTINCT/grouping work. The selected recursive
closure is shorter and validates hierarchy before executing SQL. PHP product-set
loading and per-category queries were rejected; they are not artificial competitors.

Representative selected EXPLAIN ANALYZE excerpts:

### small

```text
-> Group aggregate: count(distinct product_categories.product_id)  (actual time=110..118 rows=72 loops=1)
    -> Sort: a.ancestor_id  (actual time=109..111 rows=20134 loops=1)
        -> Stream results  (cost=34.6 rows=319) (actual time=1.1..101 rows=20134 loops=1)
            -> Nested loop inner join  (cost=34.6 rows=319) (actual time=1.1..96.6 rows=20134 loops=1)
                -> Nested loop inner join  (cost=0.865 rows=1.99) (actual time=0.0165..73.9 rows=10111 loops=1)
                    -> Covering index lookup on p using product_published_id (is_published=1)  (cost=0.416 rows=1) (actual time=0.0094..51.5 rows=8079 loops=1)
                    -> Covering index lookup on pc using PRIMARY (product_id=p.id)  (cost=0.45 rows=1.99) (actual time=0.00182..0.00243 rows=1.25 loops=8079)
                -> Index lookup on a using <auto_key0> (descendant_id=pc.category_id)  (cost=69.9..70.6 rows=3.6) (actual time=976e-6..0.00149 rows=1.99 loops=10111)
                    -> Materialize recursive CTE ancestry  (cost=69.6..69.6 rows=160) (actual time=1.08..1.08 rows=243 loops=1)
```

### medium

```text
-> Group aggregate: count(distinct product_categories.product_id)  (actual time=855..944 rows=356 loops=1)
    -> Sort: a.ancestor_id  (actual time=854..872 rows=195445 loops=1)
        -> Stream results  (cost=3.41e+6 rows=32.8e+6) (actual time=4.93..766 rows=195445 loops=1)
            -> Nested loop inner join  (cost=3.41e+6 rows=32.8e+6) (actual time=4.92..724 rows=195445 loops=1)
                -> Nested loop inner join  (cost=24174 rows=53639) (actual time=0.0511..510 rows=100047 loops=1)
                    -> Covering index lookup on p using product_published_id (is_published=1)  (cost=5400 rows=53639) (actual time=0.0426..245 rows=80160 loops=1)
                    -> Covering index lookup on pc using PRIMARY (product_id=p.id)  (cost=0.25 rows=1) (actual time=0.0024..0.00296 rows=1.25 loops=80160)
                -> Index lookup on a using <auto_key0> (descendant_id=pc.category_id)  (cost=177..179 rows=8.1) (actual time=995e-6..0.00148 rows=1.95 loops=100047)
                    -> Materialize recursive CTE ancestry  (cost=177..177 rows=611) (actual time=4.87..4.87 rows=1130 loops=1)
```

### large

```text
-> Group aggregate: count(distinct product_categories.product_id)  (actual time=4901..5558 rows=1377 loops=1)
    -> Sort: a.ancestor_id  (actual time=4899..5021 rows=1.89e+6 loops=1)
        -> Stream results  (cost=39.7e+6 rows=382e+6) (actual time=12.5..4041 rows=1.89e+6 loops=1)
            -> Nested loop inner join  (cost=39.7e+6 rows=382e+6) (actual time=12.5..3722 rows=1.89e+6 loops=1)
                -> Nested loop inner join  (cost=237300 rows=626775) (actual time=0.0443..1895 rows=999542 loops=1)
                    -> Covering index lookup on p using product_published_id (is_published=1)  (cost=50011 rows=498193) (actual time=0.0367..187 rows=800238 loops=1)
                    -> Covering index lookup on pc using PRIMARY (product_id=p.id)  (cost=0.25 rows=1.26) (actual time=0.00143..0.00186 rows=1.25 loops=800238)
                -> Index lookup on a using <auto_key0> (descendant_id=pc.category_id)  (cost=176..178 rows=8.1) (actual time=884e-6..0.00128 rows=1.89 loops=999542)
                    -> Materialize recursive CTE ancestry  (cost=176..176 rows=609) (actual time=12.4..12.4 rows=4336 loops=1)
```


Full EXPLAIN JSON and actual-time trees:
[small](validation/m02/small-selected.json),
[medium](validation/m02/medium-selected.json),
[large](validation/m02/large-selected.json).
The original unhinted SQL and two join-order candidates are preserved beside
[optimizer-after-analyze.log](validation/m02/optimizer-after-analyze.log),
[evaluate-join-order.log](validation/m02/evaluate-join-order.log),
[published-after-analyze.log](validation/m02/published-after-analyze.log).
Pre-refresh diagnostics are retained as `diagnose-<profile>.log`; unfavorable
observations were not discarded. The bounded alternative plan is in each profile JSON.

## Failed setup attempts and corrections

Three setup commands exited 1 before successful validation:

1. [Initial up](validation/m02/up.log): Docker could not create a nested vendor
   mountpoint under the read-only checkout. Create ignored `vendor` first; Make's
   up target now does so.
2. [Composer update](validation/m02/composer-update.log): the read-only source
   prevented lockfile creation. The lock was then generated in a separate Composer
   container with an explicitly writable checkout; normal execution stays read-only.
3. [Initial locked install](validation/m02/composer-install-locked.log): the base
   image lacked zip/unzip. Adding the exact verified unzip package fixed extraction;
   the successful locked install, repeat install and platform checks are retained.

These were build/setup findings, not measurements favorable to one future approach.
No failed diagnostic was silently recast as successful.

## Limits, disclosure and retained state

This is one synthetic, single-host WSL2/Docker Desktop run. Source is a Windows
mount and the database uses a dedicated Docker volume. SQL temporary storage,
buffer-pool effects and background purge were not controlled; MySQL peak memory
was not measured. The join-order hint, package availability and mutable image tags need
fresh verification when inputs change. There is no final A/B/C/D comparison,
distributed-failure test, load generator, percentile result or durability guarantee.

Only the M02 synthetic project was stopped/restarted for the one database-outage
HTTP check. All 38 pre-existing containers,
48 volumes and 12
networks were retained; credential contents were unchanged. All new services are
stopped. Their volumes remain, with the final integration fixture state (not the
large profile). No volume was deleted, pruned or migrated. Shared-host unrelated
activity was not controlled or used as a comparative performance result.

Public artifacts contain synthetic data, public dependency metadata and selected
validation outputs. Local credentials and inventories naming unrelated projects
are excluded. Raw artifact integrity is recorded in
[artifact-sha256.txt](validation/m02/artifact-sha256.txt); the local attributes file
prevents Git line-ending conversion from changing evidence bytes. Original complete
orchestration logs remain in the owner's external `m02-validation` evidence directory.
Raw `.log` files also retain tool-emitted trailing spaces/control characters and
are excluded from whitespace-error checks; authored source and documentation are
still checked. An initial whitespace check flagged those retained progress lines.

M02 is ready for **independent review**, not autonomous merge. O07–O10 and M03–M09
remain outside this milestone. Review SQL semantics, the chosen hint and snapshot
test, and repeat the documented commands in a new isolated project before approval.
