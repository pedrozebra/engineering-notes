# Anticipated limitations

Foundation/runtime correctness tests and preliminary M02 query diagnostics have
run; see [the validation record](m02-validation.md). No comparative benchmark,
durability or availability guarantee has been established. These anticipated
constraints still limit interpretation.

- **Synthetic data:** deterministic catalogs enable reproduction but may not capture
  production skew, correlations, update patterns, image selection or business rules.
- **Local Docker environment:** container networking, storage and scheduling may
  differ from deployed environments; host OS and mount behavior must be recorded.
- **Single-host execution:** database, cache, worker, web server and possibly the
  load generator compete for the same resources and share a failure domain.
- **No real production traffic:** controlled VU and arrival-rate workloads omit
  real browsing patterns, bursts, geographic distribution and client diversity.
- **No distributed network latency:** local service communication does not model
  realistic remote database/cache latency, packet loss or cross-zone failures.
- **Filesystem-specific behavior:** temporary files and same-filesystem rename
  must be tested on the chosen filesystem and mount. Observed publication behavior
  does not establish persistence through crashes, storage failure or other mounts.
- **Container resource contention:** shared CPU, memory, disk and page cache can
  confound comparisons even when service limits are declared.
- **Load generator overhead:** generator scheduling, CPU or network limits can cap
  observed throughput or distort latency; runs need capacity evidence.
- **Simplified catalog semantics:** the chosen counting, visibility and hierarchy
  rules describe DemoCommerce only, not a universal commerce navigation model.
- **No CDN or multi-region infrastructure:** results omit edge caching, replication,
  geographic routing and distributed publication or invalidation concerns.
- **Freshness and failure coverage:** finite observation windows, polling resolution,
  selected TTLs and worker schedules constrain interpretation. Tested failures do
  not cover every outage combination, recovery race or data loss mode.
- **Implementation and measurement choices:** selected versions, indexes, cache
  policy, instrumentation overhead and finite repetitions affect results; percentile
  estimates require adequate samples and visible run-to-run variability.

Local benchmark results cannot automatically be generalized to production
environments. Conclusions must stay within the measured configurations and workloads.
Faster request handling alone does not establish lower total cost or better reliability;
include worker work, staleness and observed failure behavior in the interpretation.
