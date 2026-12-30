# Experiment guidelines

Give each experiment a unique, zero-padded numeric identifier and descriptive name,
such as `001-precomputed-navigation`. Keep its environment independently executable;
readers should not need another experiment's services or mutable state.

The following is a flexible documentation standard, not a mandatory directory tree.
Small experiments may combine documents; larger ones may separate them.

| Area | Expected evidence |
|---|---|
| README | Status, scope, research question, prerequisites, setup, reproduction and cleanup instructions when implemented |
| Design | Functional requirements, alternatives, hypotheses, assumptions and unresolved decisions |
| Acceptance | Observable correctness and completion criteria without requiring a preferred performance outcome |
| Dataset | Synthetic generation procedure, seed, parameters, distribution, checksums and reset process |
| Correctness | Tests for normal cases, boundaries and failures; equivalence checks before benchmarks |
| Methodology | Workload, cache state, warm-up, repetitions, order, resource constraints and error policy where benchmarking applies |
| Raw results | Unmodified outputs, run identifiers, environment metadata and failure or exclusion reasons |
| Analysis | Traceable observations, variability, trade-offs and separation from hypotheses |
| Limitations | Scope, confounders, unresolved behavior and limits of generalization |
| References | Verified primary sources supporting external claims and implementation choices |

Pin dependencies and record the commit, tool versions, hardware and resource limits
before execution. Prefer deterministic data and canonical output so results can be
checked independently. Baselines must be reasonably optimized, with equivalent
semantics and comparable HTTP behavior. Do not add inefficiency to create a contrast.

For benchmarks, distinguish fixed concurrency from fixed arrival rate, prepare cold
and warm states explicitly, repeat comparable steady-state runs at least five times
and rotate or randomize order. Report successful requests, failures and background
costs separately. Preserve all raw runs and explain any exclusion.

Choose a versioned location or durable artifact archive before collecting large
results. The repository must retain a manifest with stable artifact references,
checksums, retrieval instructions and the environment for every reported run.
Do not silently discard results because they are large or unfavorable.

Documentation must reflect current capability. A design-only experiment should say
that execution commands, tests and results do not exist yet. Follow the
[editorial principles](editorial-principles.md) when turning evidence into an article.
