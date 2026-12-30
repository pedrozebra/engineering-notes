# Proposed methodology

This is a measurement plan, not an execution report. No benchmark values or numerical
performance targets have been established. Resolve the [open decisions](experiment-design.md#open-design-decisions)
and pass [correctness criteria](acceptance-criteria.md) before comparisons.

## Scenario matrix

Apply scenarios to A-D where relevant. Record non-applicability explicitly, and keep
unaffected approaches as controls in failure scenarios. Use the same catalog revision
and canonical content for comparisons without updates.

| ID | Scenario | Preparation and observations |
|---|---|---|
| S01 | Single-request baseline | One request to each approach after declaring process, database, cache and artifact state; distinguish first-use from warmed behavior |
| S02 | Warm-cache workload | Populate B/C and publish D; warm the declared service state; verify hits and measure steady-state requests plus scheduled worker activity |
| S03 | Cold-cache workload | Remove only the relevant B/C representation or D artifact through a documented reset; observe B misses and C/D startup policy without silently regenerating them first |
| S04 | Concurrent requests | Sweep the proposed concurrency levels, then test selected fixed arrival rates; observe latency, throughput, saturation and errors |
| S05 | Cache expiration and stampede | Align B requests around a declared TTL expiry; record concurrent generation, latency and query counts; observe C/D refresh windows separately since their expiration semantics differ |
| S06 | Catalog update and data freshness | Apply a deterministic eligible catalog mutation with a revision marker; timestamp commit, generation, publication and first observed updated response |
| S07 | MySQL unavailability | Introduce and recover from a controlled outage in both warm and missing-representation states; record request behavior and worker outcomes |
| S08 | Redis unavailability | Introduce and recover from a controlled outage; test B/C according to declared fallback policy and use A/D as controls |
| S09 | Worker failure during regeneration | Interrupt before and during publication; inspect reader content, last known good preservation and recovery; include invalid candidate output and overlapping generations |

Include cold start with no initial representation, concurrent regeneration and catalog
mutation during generation in reliability coverage. Record injection timing, duration,
recovery steps and actual observations. Do not equate serving stale content with
serving current content successfully.

## Workload models

Initial fixed-concurrency levels are **1, 10, 50 and 100 virtual users**. Define think
time and iteration behavior. In this closed model, a slow response delays that user's
next request, so achieved arrival rate falls as latency rises. VU counts alone do not
specify requests per second and can hide overload behavior.

Add a fixed-arrival-rate model in M05 with explicitly selected rates, duration and
enough VUs to sustain scheduled arrivals. This open model continues scheduling work
independently of response completion and can expose queue growth. Record offered
rate, completed throughput and dropped iterations or unscheduled work separately;
do not treat dropped work as successful throughput or zero latency. Avoid comparing
different workload models as though they imposed the same demand.

## Comparison controls

1. Use identical deterministic datasets and verify canonical response equivalence
   before each comparable group. Reset mutable state between repetitions.
2. Record fixed CPU and memory limits per service and shared host conditions.
   Apply identical limits to corresponding services where appropriate. Explain
   differences in component counts and report total consumption across all components.
3. Keep HTTP protocol, connection reuse, keep-alive, compression, headers, response
   encoding and TLS settings comparable. Document any necessary difference for static
   serving and verify status, size and body instead of comparing endpoint names alone.
4. Define warm-up and measurement windows before collection. Separate warm-up data.
   Do not silently include generation setup in one steady-state run but exclude it
   from another; report preparation cost separately.
5. Perform at least five independent repetitions for comparable steady-state
   benchmarks, resetting state and rotating or randomizing implementation order.
   Record order and seed. Report per-run results and variability; do not average
   percentiles into an unexplained aggregate.
6. Prepare cold states explicitly. Record Redis keys/TTL, artifact existence and
   database/process warm state. A missing menu is not the same as a cold database
   buffer pool or filesystem page cache; state which layers were reset.
7. Fix timeouts, retries and error classification before running. Report non-success
   statuses, transport failures, timeouts, invalid content and failed iterations.
   Separate successful latency distributions from failure latency and counts.
8. Track worker activity across the measurement window, including generations that
   straddle its boundary. Report request-path cost and background cost separately,
   then account for total system consumption over a comparable observation period.
9. Monitor the load generator's CPU, memory, achieved arrival rate, scheduling drops
   and network capacity. Use a control or reduced load check to establish that it
   is not limiting the result; mark runs inconclusive if this cannot be established.

Failure and transition scenarios need repetitions with recorded timing and state,
but must not be pooled into steady-state distributions. Predeclare repetitions and
report all attempts, including failed preparation. Do not remove unfavorable samples;
retain excluded runs with the reason and the rule used to exclude them.

## Metrics and instrumentation plan

| Metric | Proposed recording method |
|---|---|
| HTTP latency p50, p95, p99 | Load-generator request timings per run, with success and failure classes separated |
| Throughput and error rate | Completed requests per measurement second, offered load, error counts and denominators |
| SQL query count | Request/generation instrumentation and database-side counters; distinguish worker queries from HTTP queries |
| CPU and memory | Timestamped per-service/container and load-generator samples; record sampling interval, CPU time and peak memory |
| Menu generation duration | Worker and runtime generation start/end timings, separate from publication |
| Response size | Canonical payload bytes and transferred bytes with compression settings |
| Regeneration frequency | Attempted, completed, failed and redundant generation counts per observation period |
| Data freshness delay | Catalog commit to publication and commit to first observed updated response, tied to a known revision |
| Background computation cost | Worker CPU time, memory, query activity and generation duration over the same observation period |

Choose exact instruments and overhead checks in M05. Distinguish total system
resource use from request-path performance: lower HTTP latency alone does not imply
less total work. Include low-traffic/update-frequency combinations to assess H5,
and record TTL and regeneration interval for freshness comparisons.

For freshness, use a shared clock basis for event timestamps and monotonic clocks
for durations where available. Record polling interval and timestamp resolution so
the detection bound is visible. If an update is never observed before the observation
timeout, report it as not observed within that window rather than assigning a finite
freshness delay. Catalog changes during generation require the chosen snapshot policy
and revision provenance to be recorded.

## Raw evidence and environment metadata

Assign every attempt a unique run identifier. Preserve original k6 output, service
and worker logs, resource samples, correctness digests and failure-injection events.
Maintain a manifest linking each artifact to its checksum and run identifier.

Record Git commit and dirty status; commands and configuration; timestamps; scenario;
dataset seed, parameters, counts, checksum and revision; approach; TTL and worker
interval; cache and artifact state; warm-up and measurement duration; workload model;
VU count or arrival rate; timeouts; run order; and any exclusion reason.

Record host CPU model and available cores, RAM, OS, kernel, architecture, Docker and
Compose versions, container image digests, service/runtime/tool versions, filesystem
and mount type, CPU/memory limits, network setup and other host activity. Record
instrumentation configuration and load-generator placement and capacity.

Choose the artifact path/archive in M05 before collecting results. Keep small raw
outputs in version control where practical. For large artifacts, preserve a durable
archive and commit its manifest, stable retrieval instructions and checksums. Retain
failed and excluded runs. Derived tables must trace back to immutable raw evidence;
sanitize secrets before collection and inspect artifacts before public disclosure.
