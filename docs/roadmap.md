# Roadmap

M00 and M01 are merged. M02 implements the runtime baseline and is pending
independent review. M03–M09 remain planned; each milestone needs explicit
assignment before work starts. See the experiment's
[M02 validation record](../experiments/001-precomputed-navigation/docs/m02-validation.md).

| ID | Milestone | Objective and expected deliverables | Dependencies |
|---|---|---|---|
| M00 | Repository bootstrap | Repository policies, experiment 001 design, methodology, acceptance criteria and limitations; draft review | Empty repository inspection |
| M01 | Experiment foundation | Resolve functional semantics; verify and pin stack versions and images; independent environment, schema, indexed synthetic dataset and correctness foundation | Reviewed M00 |
| M02 | Runtime baseline | Credible optimized PHP/MySQL implementation, shared generation and serialization, canonical fixtures and correctness tests | M01 |
| M03 | Cache-aside | Redis cache-aside implementation, configurable TTL, explicit miss and expiration behavior, equivalence checks | M02 |
| M04 | Precomputation | Scheduled generation, Redis and static JSON publication, validation and last known good handling | M02, M03 |
| M05 | Benchmark suite | k6 workloads, state preparation, instrumentation, run metadata and raw artifact preservation | M02-M04 |
| M06 | Reliability testing | Controlled failures, concurrent publication and freshness tests with recorded outcomes | M04, M05 |
| M07 | Results and documentation | Repeated measurements, traceable analysis, final reproduction instructions and revised limitations | M05, M06 |
| M08 | Technical article | Evidence-based Italian and English article drafts, references and experiment revision links | M07 |
| M09 | Blog publishing | Reviewed bilingual publication on pietrodellanotte.dev and links to reproducible evidence; explicit publication authorization | M08 |

For experiment 001, unresolved decisions are tracked in the
[design document](../experiments/001-precomputed-navigation/docs/experiment-design.md#open-design-decisions).
No release, deployment or blog publication is authorized by this roadmap.
