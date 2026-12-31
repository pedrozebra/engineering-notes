# Engineering Notes

Reproducible software engineering experiments by Pietro Della Notte, covering
backend development, performance, reliability, architecture, databases, testing,
security and technical trade-offs.

This repository provides the experimental evidence behind technical articles on
[pietrodellanotte.dev](https://pietrodellanotte.dev), published in Italian and
English. Repository documentation is in English. It is a collection of independent
experiments, not a production application, framework or system of connected services.

## Approach

Start with a concrete question, define correctness and compare credible alternatives.
Separate hypotheses from observations, preserve raw measurements and explain
limitations. An unexpected or unfavorable result is still useful evidence.

## Experiments

| ID | Experiment | Status |
|---|---|---|
| 001 | [Precomputed Navigation](experiments/001-precomputed-navigation/README.md) | Runtime baseline implemented; independent M02 review pending |

Each experiment lives under `experiments/<numeric-id>-<name>/` and will provide its
own setup, deterministic dataset, correctness checks and reproduction commands.
Follow the experiment README for its prerequisites and execution steps once
implemented. Experiment 001 provides an environment, deterministic datasets and a
runtime navigation endpoint. Comparative benchmarks do not exist yet.

See the [experiment guidelines](docs/experiment-guidelines.md),
[editorial principles](docs/editorial-principles.md) and [roadmap](docs/roadmap.md).
M00 and M01 are merged; M02 adds the runtime baseline for review.

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) and [AGENTS.md](AGENTS.md). Keep changes
within an agreed milestone and support technical claims with reproducible evidence.

## License

Copyright (c) 2026 Pietro Della Notte. Released under the [MIT License](LICENSE).
