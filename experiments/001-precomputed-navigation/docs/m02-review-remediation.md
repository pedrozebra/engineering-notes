# M02 independent review remediation

## Scope and decisions

Reviewed base: `a5b31171fe10c12dacd9530bcfd5334ef92a29a1`, branch
`feat/m02-runtime-baseline`, draft [PR #3](https://github.com/pedrozebra/engineering-notes/pull/3).
The base commit, branch, remote and initially clean working tree were verified
before editing. This follow-up addresses F01 (medium) and F02 (low) only.

F01: `bin/diagnose-runtime.php` now requires the JSON emitted by the existing
`bin/seed.php`, from a file or stdin. `tests/DatasetProvenance.php` validates the
profile, explicit integer seed, decimal revision string, exact counts and logical
SHA-256. It reuses the generators to compute the expected logical stream in
primary-key order, including per-product association sorting and PDO-compatible
scalar serialization. It buffers at most two associations per product.

Before reading the runtime/reference/alternative results, and again after all
diagnostic phases, it reads a consistent catalog digest. Both must match the
generation metadata. Runtime and reference revisions must equal the final digest
revision. The CLI emits a successful report only after those checks pass. An
identical reseed with a new revision is rejected even when its checksum is equal.
The seed is never inferred from entity cardinalities or defaulted by diagnostics.

F02: `tests/http-smoke.php` uses `tests/RevisionHeader.php` to parse the revision
header. Field names are case-insensitive; values are compared exactly after
removing optional surrounding space/tab. Missing, empty, duplicate, folded,
malformed and incorrect revision headers fail. In particular, expected `5` does
not match response `52`, even though the old substring test accepted it.

The additional code is confined to CLI diagnostics and tests. Runtime SQL,
snapshots, schema/indexes, production menu behavior, seed command, generator,
dependencies and Compose configuration are unchanged. No M03 work was performed.
The original [M02 validation report](m02-validation.md) and its 55 published
artifact checksums are unchanged and verified again.

## Reproduction and actual commands

Execution used WSL2 Ubuntu-22.04 and Docker Desktop. A fresh project
`engineering-notes-001-m02-remediation`, loopback port `18084`, a new MySQL volume
and a new Composer volume were used. An existence guard refused an already
existing remediation database volume. Existing `.env` credentials were reused
without changing or publishing them. The previous PHP image was reused by exact
image ID, without building or pulling images:

```text
sha256:d88c8683d244e42590112ad3870e1fbabddc95f26c17e510a28232b754bb4ac3
```

An external Compose override contained only:

```yaml
services:
  php:
    image: engineering-notes-001-m02-validation-php
    pull_policy: never
```

Commands ran from the experiment directory with `COMPOSE_PROJECT_NAME` set to the
isolated project, `HTTP_PORT=18084`, and `COMPOSE_FILE` set to `compose.yaml` plus
that override. In the [raw command ledger](validation/m02-remediation/commands.log),
`dc` means `docker compose`. `seed_capture NAME PROFILE SEED` runs
`docker compose run --rm -T php php bin/seed.php PROFILE SEED`, saves stdout to
`NAME.json` and echoes it. `diagnose NAME` runs
`docker compose run --rm --no-deps -T php php bin/diagnose-runtime.php - < NAME.json`.
Compose progress is on stderr; seed JSON is captured separately without it.

| Actual command/check | Exit | Result |
| --- | ---: | --- |
| `docker compose config --quiet` | 0 | Configuration accepted |
| `docker compose up -d --no-build --pull never --wait --wait-timeout 360` | 0 | Dedicated services started |
| `docker compose run --rm --no-deps -T php composer install --no-interaction --prefer-dist` | 0 | All 24 locked development packages installed into new volume |
| `docker compose run --rm --no-deps -T php composer validate --strict` | 0 | Valid |
| `docker compose run --rm --no-deps -T php sh -c 'find bin src public tests -type f -name "*.php" -exec php -l {} +'` | 0 | All 26 PHP files valid |
| `docker compose run --rm --no-deps -T php vendor/bin/phpunit --testsuite unit --testdox` | 0 | 45 tests, 61 assertions |
| `docker compose run --rm -T php vendor/bin/phpunit --testsuite integration --testdox` | 0 | 17 tests, 89 assertions |
| `seed_capture default-generation small 20270101` | 0 | Generation metadata captured |
| `diagnose default-generation` | 0 | Metadata, digest, runtime and reference agree |
| `seed_capture alternate-generation small 42` | 0 | Alternate generation metadata captured |
| `diagnose alternate-generation` | 0 | Alternate seed verified and reported |
| `docker compose run --rm --no-deps -T php php tests/http-smoke.php success` | 0 | GET 200, POST 405, health 200; exact revision 28 |
| `diagnose forged-seed` | 255 | Alternate metadata with seed changed to 20270101 rejected |
| `diagnose wrong-revision` | 255 | Alternate metadata with revision changed to 29 rejected |
| `diagnose default-generation` after alternate seed | 255 | Stale generation metadata rejected |
| `make lint` | 0 | All 26 PHP files valid |
| `docker compose run --rm --no-deps -T php composer check-platform-reqs` | 0 | All requirements met |
| `docker compose stop --timeout 60` | 0 | Only dedicated validation services stopped |

The three nonzero diagnostic exits are expected negative cases; their raw
exception output is retained, and none produced a successful JSON report.
`forged-seed.json` and `wrong-revision.json` are deliberate invalid test inputs.
The [exit ledger](validation/m02-remediation/exits.json) also records all inventory,
version and inspection commands. The separate evidence-collection script exited
0 after asserting preservation, all expected exit codes and checksum comparisons.

Measured versions: PHP **8.5.14**, Composer **2.11.4**, PHPUnit **12.5.52**, MySQL
**8.4.13**, Nginx **1.30.9** (HTTP response). Redis **8.4.10** is the unchanged
Compose image tag and is not used by M02. Actual container image IDs and volume
assignments are in [final-inspect.log](validation/m02-remediation/final-inspect.log).
The original environment, image digest and resource-limit evidence remains in
the historical report; this follow-up does not claim new benchmark measurements.

## Dataset results

Both database runs used the small profile. Counts are measured from persisted
rows, not inferred from the requested profile. The logical checksum excludes
revision; all revision columns below were compared exactly.

| Seed | Categories | Products | Associations | Metadata / digest / runtime / reference revision |
| ---: | ---: | ---: | ---: | --- |
| 20270101 | 100 | 10000 | 12541 | 27 / 27 / 27 / 27 |
| 42 | 100 | 10000 | 12490 | 28 / 28 / 28 / 28 |

Default dataset SHA-256:
`25e1ff8e036e0f98bac9a44e482625b70ff30869f081eb0e36a2617850024d99`.
It exactly matches the previous recorded small-profile checksum and counts.
The menu SHA-256 also remains
`38c2c9ee37809087a10082e82a4332c127508640518ec182d9b39b252b9a69cc`.

Alternate seed dataset SHA-256:
`e36051e0ed8eb01ebf51f594f411d2a3af139835b87a3c6666d4d269ad0056fe`.
Its menu SHA-256 is
`3ffe680d9e9276bc51f7d6079aeeb6bd208b84725f1170747351d5ee9127607b`.
Both runs matched the independent reference and alternative SQL byte-for-byte;
both recorded three data SELECTs and MySQL `Com_select` delta 3.

The unit suite also regenerated the complete **logical streams** for all three
default-seed profiles and compared them directly with the unchanged historical
summary, including counts and hashes. Medium and large were not reloaded into
MySQL or rerun through diagnostics:

| Profile | Categories / products / associations | Matching logical SHA-256 |
| --- | --- | --- |
| small | 100 / 10000 / 12541 | `25e1ff8e036e0f98bac9a44e482625b70ff30869f081eb0e36a2617850024d99` |
| medium | 500 / 100000 / 124908 | `f81f92f06fee075321756878b4314c95a78f6c7b3a00d44e88c3b6ad47c95896` |
| large | 2000 / 1000000 / 1249462 | `b1acbc4a0c93049f2bbdd1067487875afe900bee53f4c0774dcf6c8a56dde7d4` |

## Coverage, preservation and limits

The existing PHPUnit cases pass. New unit coverage tests matching metadata,
missing/incorrect seeds, invalid profile/counts/checksum/revision, alternate seed,
runtime/reference/digest revision mismatches and exact HTTP headers. New database
coverage verifies matching alternate metadata, a committed product/revision update
during diagnostics, and an identical reseed with a changed revision. Both mutation
cases fail at the final digest guard. The original snapshot overlap, rollback,
counting/visibility and HTTP integration tests still pass.

All **42** pre-existing containers (including their observed state), **51** volumes
and **13** networks remain. Existing credentials have the same file hash. The four
new containers are retained stopped with exit code 0; three new volumes (MySQL,
Composer and Redis's anonymous volume) and one new network are retained. Nothing
was deleted. Aggregate checks are in
[preservation.json](validation/m02-remediation/preservation.json); unrelated
resource names and credentials are excluded from published evidence. Secret-value
scanning and a review of the focused diff precede the follow-up commit.

Limits:

- Metadata establishes consistency with the deterministic profile/seed generator,
  not signed proof of who ran it or when. A seed cannot be recovered from counts.
- Cross-phase change detection relies on the existing controlled-writer contract:
  every catalog mutation increments its revision atomically and monotonically.
  Arbitrary SQL that bypasses this contract and restores identical bytes/revision
  between observations cannot be established by these checks. Persisted digest
  differences are still rejected even without a revision increment.
- Diagnostics now add one logical regeneration and two catalog digest snapshots.
  This cost is outside the runtime measurement and production request path.
- No EXPLAIN / EXPLAIN ANALYZE, full medium/large database diagnostics, outage
  scenarios or M01 foundation reruns were needed for these changes. Their previous
  evidence is preserved; no new result is claimed for those runs.

F01 and F02 are addressed; no additional defect was found in the focused checks.
The next step is independent review of this follow-up on draft PR #3. No merge,
release, deployment or subsequent milestone is authorized by this report.

New raw evidence: [34 artifact SHA-256 entries](validation/m02-remediation/artifact-sha256.txt),
[diagnostic summary](validation/m02-remediation/summary.json),
[unit output](validation/m02-remediation/unit.log) and
[integration output](validation/m02-remediation/integration.log).
