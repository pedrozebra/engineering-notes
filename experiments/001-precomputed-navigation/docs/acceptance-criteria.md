# Acceptance criteria

These are observable requirements for future milestones, not checks already passed.
No criterion requires one approach to outperform another. The [design](experiment-design.md)
and [methodology](methodology.md) define the comparison scope.

| ID | Area | Acceptance evidence |
|---|---|---|
| AC01 | Functional equivalence | For each dataset and fixed revision, A-D responses match the canonical representation and deterministic ordering; preserve comparison digests and mismatches |
| AC02 | Deterministic generation | Two clean generations with the same seed and parameters produce identical logical-data checksums, entity counts and associations; edge-case fixtures cover all declared distributions |
| AC03 | Menu correctness | Explicit expected-output tests cover hierarchy depth, counting/deduplication, eligibility, invisible ancestors, empty categories, names, slugs, images and ordering ties after O01-O05 are resolved |
| AC04 | Reproducibility | A clean checkout follows documented setup, reset, correctness and execution commands without undocumented host state; preserve versions, image digests, commands and the actual outcome of a reproduction attempt |
| AC05 | Fair comparisons | Each comparable steady-state set contains at least five independent repetitions with equivalent content, declared state, controlled resources, warm-up, rotated/randomized order, HTTP settings and load-generator capacity evidence |
| AC06 | Atomic publication | Concurrent readers during repeated C/D publications observe only complete validated old or new representations; interrupted or invalid generation leaves the previous valid output intact; record observed bodies/digests and publication events |
| AC07 | Failure handling | S07-S09 and missing-initial-output cases produce recorded statuses, content validity, timeouts and recovery behavior matching the declared policy; overlapping generation and catalog mutation tests expose ordering/snapshot behavior |
| AC08 | Freshness measurement | S06 artifacts link a known catalog revision to commit, publication and first observed response timestamps; record polling resolution, worker interval and TTL, and explicitly report updates not observed before timeout |
| AC09 | Raw result preservation | Every reported result maps to a run ID, raw artifact checksum and environment manifest; failed/excluded attempts remain retrievable with reasons; recomputation of summaries is documented |
| AC10 | Documentation completeness | README supplies verified prerequisites and reproduction steps; design decisions are resolved before dependent work; analysis separates hypotheses from observations and includes limitations and verified primary references |
| AC11 | Confidentiality and security | Public-disclosure review of all staged files and result artifacts records no credentials, private configuration, proprietary code, real customer/employer data or confidential business logic; all dataset provenance is synthetic |
| AC12 | Request-path boundaries | Instrumentation verifies zero catalog queries on C requests and no PHP, Redis or MySQL request-path involvement for D; B hits and misses are counted separately |
| AC13 | Credible baseline | Review A's query plans, indexes and query counts against the functional model; no deliberate N+1 queries, missing indexes or redundant computation are used to inflate the contrast |
| AC14 | Resource accounting | Per-run evidence separates HTTP and worker costs and includes total system use, generation attempts, successful/failed request metrics and workload scheduling drops |

Finite publication tests establish observed behavior under the recorded conditions;
they do not prove universal atomicity, crash durability or availability. Any unmet
criterion must remain visible as an open issue or documented scope adjustment.

## M00 documentation gate

M00 is ready for human review when the requested files exist, internal Markdown links
resolve, documentation is consistent, MIT licensing is present, and the complete diff
has been reviewed with `git diff --check`. Confirm that versions are proposals, there
are no claimed measurements, confidential content or secrets, and unresolved decisions
are listed explicitly. Application tests, reliability tests and benchmarks do not
exist in M00 and cannot be reported as passed.
