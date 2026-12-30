# Experiment design

Status: M01 foundation implemented; runtime validation and measured evidence remain pending. See the [methodology](methodology.md) and [acceptance criteria](acceptance-criteria.md).

## Question and scope

Under which conditions does moving data computation outside the HTTP request
lifecycle improve application performance, scalability and reliability compared
with optimized runtime computation and conventional caching?

DemoCommerce is a fictional e-commerce platform. Its public catalog navigation
contains categories and subcategories, names, slugs, representative images,
configurable ordering and published product counts. Invisible categories and
categories without eligible products must be excluded. All inputs are synthetic;
no proprietary code, confidential business rules or real company data may be used.

The precise meanings of eligibility, inherited visibility and hierarchical counts
are resolved in the [foundation decisions](foundation-decisions.md).

## Proposed dataset and model

| Dataset | Products | Categories |
|---|---:|---:|
| Small | 10,000 | 100 |
| Medium | 100,000 | 500 |
| Large | 1,000,000 | 2,000 |

Generate deterministic synthetic inputs from a recorded seed and parameters.
Include non-uniform product distribution, empty categories, unpublished products,
disabled categories, multiple product-category associations and hierarchies up to
four levels. Specify distributions and edge-case proportions before generation;
record counts and a stable logical-data checksum so regeneration can be verified.

The proposed relational model has `categories`, `products` and `product_categories`.
Categories reference their parent; products and categories have a many-to-many
relationship. Use InnoDB, foreign keys and appropriate indexes. Schema and initial indexes are introduced in M01; query plans and index usefulness will be evaluated in M02.

## Compared implementations

| Approach | Request path | Generation and storage |
|---|---|---|
| A - Runtime computation | PHP and optimized MySQL queries on each request | Generate and serialize the menu per request |
| B - Cache-aside | PHP and Redis; catalog access on cache miss | Store serialized menu in Redis with configurable TTL |
| C - Precomputed Redis | PHP and Redis; no product catalog queries | Scheduled worker generates, validates and publishes the completed menu to Redis |
| D - Precomputed JSON | Static JSON served directly by Nginx; no PHP, Redis or MySQL | Scheduled worker generates, validates and publishes a JSON file |

A must be a credible, reasonably optimized baseline: no deliberate N+1 queries,
missing indexes or redundant computation. Review query plans and query counts.
Share generation and serialization wherever applicable across A-D. D consumes the
same generated representation even though its request path bypasses PHP.

Define a canonical JSON representation, deterministic ordering and encoding before
implementation. For a fixed catalog revision, all approaches must expose equivalent
navigation content. Track revision and timing metadata outside the canonical payload
where necessary to avoid introducing irrelevant content differences. During catalog
updates, assess freshness separately from equivalence at a fixed revision.

## Proposed technologies

PHP 8.5, MySQL 8.4 LTS, Redis, Nginx, Docker Compose, Composer, PDO, PHPUnit and k6
are proposed, not verified or finalized dependency versions. M01 must verify exact
versions, compatibility and container image availability, and pin the selected
versions. Avoid a PHP framework unless a documented experimental requirement
justifies it. M01 selects exact image tags; see [foundation decisions](foundation-decisions.md) for runtime verification limitations.

## Reliability questions

Publish only a complete representation after generation and validation succeed.
Investigate atomic Redis value replacement and temporary-file creation followed by
atomic rename on the same filesystem. Test rather than assume their behavior under
the selected environment. Preserve the last known good representation on failed
generation or validation.

Cover missing initial output, concurrent regeneration, catalog mutation during
generation, stale data and dependency unavailability. Readers must not observe
partially written output. Define publication ordering, startup behavior and stale
serving policy before implementing them. Atomic publication alone does not establish
durability, a consistent database snapshot, freshness or availability guarantees.

## Hypotheses, not conclusions

- **H1:** Moving menu generation outside the HTTP request lifecycle may reduce request latency.
- **H2:** Cache-aside may achieve performance comparable to precomputed Redis during cache hits.
- **H3:** Cache misses and concurrent expiration may introduce latency spikes and redundant computation.
- **H4:** Serving precomputed JSON directly through Nginx may reduce runtime resource consumption.
- **H5:** Frequent scheduled regeneration may perform unnecessary work when traffic is low or catalog updates are infrequent.
- **H6:** Precomputation introduces data freshness and publication concerns.
- **H7:** Preserving the last known good representation may improve availability during some dependency failures.

## Open design decisions

O01–O06 are design-resolved in [foundation decisions](foundation-decisions.md); O06 executable validation is pending. O07–O10 remain open. Record later operational choices before the relevant implementation or measurement.

| ID | Decision to resolve | Required by |
|---|---|---|
| O01 | Count directly assigned products, descendants or both; define eligibility and deduplicate products assigned to multiple descendants or ancestors | M01 |
| O02 | Define whether a disabled or invisible ancestor hides descendants, whether descendants can be promoted, and whether an empty parent survives for eligible descendants | M01 |
| O03 | Define representative image selection, missing-image behavior, slug uniqueness, ordering ties and hierarchy validation | M01 |
| O04 | Define exact distributions, seeds, association density, edge-case proportions and logical checksum format for each dataset | M01 |
| O05 | Define canonical JSON fields, encoding, null handling, array order and revision tracking | M01 |
| O06 | Verify and pin dependency versions and images; choose indexes, resource limits and a portable host setup | M01 |
| O07 | Choose TTL and cache-miss concurrency policy, including any locking; document its overhead and avoid changing policy between comparable runs | M03 |
| O08 | Choose worker interval, concurrent generation coordination, snapshot policy for catalog changes, publication ordering and filesystem guarantees to test | M04 |
| O09 | Define startup response, timeouts, retries, stale serving limits and dependency-failure behavior for each approach | M03-M04 |
| O10 | Select durations, arrival rates, warm-up, timeout settings, resource instrumentation and raw artifact archive location | M05 |

Do not silently treat an unresolved choice as a requirement. Significant decisions
must record the chosen behavior, rationale, alternatives and impact on comparisons.

## Reference policy

No external implementation guarantee is asserted in this design. In M01 and later
milestones, verify relevant official documentation for the selected versions of PHP,
MySQL, Redis, Nginx, Docker Compose, PHPUnit and k6, plus filesystem behavior. Record
verified primary references alongside decisions; do not invent URLs or infer support
from an unverified version proposal.
