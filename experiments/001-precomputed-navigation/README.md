# 001 - Precomputed Navigation

Status: **in design**. M00 defines the experiment only. There is no application,
environment, dataset generator, test suite, benchmark runner or measured result yet.

## Research question

Under which conditions does moving data computation outside the HTTP request
lifecycle improve application performance, scalability and reliability compared
with optimized runtime computation and conventional caching?

DemoCommerce is a fictional e-commerce platform whose public navigation menu is
derived from a synthetic product catalog. Compare optimized runtime computation,
Redis cache-aside, precomputed Redis and static precomputed JSON served by Nginx.
Correctness and equivalent content must be established before performance comparison.

## Design and reproduction

- [Experiment design](docs/experiment-design.md): scope, hypotheses and open decisions.
- [Methodology](docs/methodology.md): proposed scenarios, measurements and raw evidence.
- [Acceptance criteria](docs/acceptance-criteria.md): observable checks for future implementation.
- [Limitations](docs/limitations.md): anticipated constraints on interpretation.

Setup and reproduction commands will be added when the environment and
implementations exist. The proposed stack is PHP 8.5, MySQL 8.4 LTS, Redis, Nginx,
Docker Compose, Composer, PDO, PHPUnit and k6. These are proposals, not verified or
finalized dependency versions; exact versions, compatibility and container image
availability will be verified during M01.

## Working article titles

- English: *The fastest query is the one you never execute*
- Italian: *La query più veloce è quella che non esegui*

These titles do not imply a performance conclusion. Follow the repository
[editorial principles](../../docs/editorial-principles.md) and
[roadmap](../../docs/roadmap.md). M01 is the recommended next milestone after review;
it is not part of M00.
