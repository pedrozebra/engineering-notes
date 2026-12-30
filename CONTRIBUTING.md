# Contributing

Discuss the research question or proposed change in an issue before substantial
work. Follow [AGENTS.md](AGENTS.md), the [experiment guidelines](docs/experiment-guidelines.md)
and the assigned [milestone](docs/roadmap.md). Work on a dedicated branch and keep
pull requests focused; draft pull requests are appropriate for review in progress.
Maintainer review is required before merging.

For experiments, establish correctness before comparing performance. Use credible
baselines, reproducible synthetic inputs and equivalent workloads. Preserve raw
results and environment metadata, including failed runs and explained exclusions.
State assumptions and limitations; do not treat hypotheses as findings.

Write documentation in English. Cite verified primary sources when making external
technical claims. Check relative links and run `git diff --check` before review.
During implementation, run the relevant correctness checks and include the actual
commands and outcomes in the pull request. M00 contains no application tests.

Review every staged file for public disclosure. Do not submit proprietary code,
customer or employer data, confidential logic, secrets or private configuration.
Use local environment configuration for credentials and synthetic data for examples.
Ignore rules are a convenience, not a substitute for reviewing staged content.

Describe scope, decisions, validation, limitations and unresolved questions in the
pull request. Contributions are provided under the repository's [MIT License](LICENSE).
