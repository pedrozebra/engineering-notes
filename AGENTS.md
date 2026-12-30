# Repository instructions

These instructions apply to AI agents and contributors throughout the repository.

## Scope management

- Work only on the explicitly assigned milestone; do not implement future milestones.
- Inspect the repository, Git status, branches and remotes before modifying files.
- Preserve unrelated changes and never overwrite existing work without approval.
- Avoid unrelated refactoring. Document significant technical decisions.

## Engineering principles

- Prefer the simplest solution that satisfies the experiment requirements.
- Avoid unnecessary frameworks and dependencies.
- Keep experiments independently executable.
- Use deterministic datasets whenever possible and synthetic data throughout.
- Pin dependency versions during implementation.
- Do not introduce intentionally inefficient baselines to exaggerate benchmark results.

## Evidence and benchmarks

- Never fabricate benchmark or test results.
- Distinguish hypotheses, estimates and measured observations.
- Preserve raw benchmark data and document the execution environment, including
  hardware, software versions and resource limits.
- Ensure comparable workloads across implementations.
- Report failed experiments and unexpected results.
- Do not remove unfavorable measurements without documenting the reason.

## Security and confidentiality

- Never include proprietary source code, real customer or employer data, or
  confidential business logic. Use synthetic datasets.
- Never commit credentials, secrets or private configuration.
- Verify that all files are suitable for public disclosure before committing.

## Git workflow

- Use dedicated milestone branches and focused, meaningful commits.
- Create draft pull requests for review when authorized.
- Never merge pull requests autonomously or force-push.
- Never create releases or deploy applications without explicit authorization.

## Documentation

- Write repository documentation in English and align it with the actual implementation.
- Prefer official documentation and primary sources; do not invent references or URLs.
- Clearly document assumptions and limitations.
- Avoid unnecessarily verbose or AI-style documentation.

## Completion reporting

At the end of each milestone provide:

1. Summary.
2. Files created or modified.
3. Technical decisions.
4. Validation performed.
5. Validation results.
6. Known limitations.
7. Open questions.
8. Git branch and commit information.
9. Pull request information, if applicable.
10. Recommended next milestone.
