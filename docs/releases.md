# Release Versioning

HomeLedger starts a corrected numbering series at **v1.27.0**. The previous
v27.x tags remain untouched as historical references; this is a numbering
correction, not a rollback of features or data.

## Release Flow

1. Test and merge a feature or fix PR into `develop`. No version is generated.
2. Open the release PR from `develop` to `main`.
3. Select at most one release label on that PR:
   - No label, or `release:patch`: corrections, e.g. v1.27.0 to v1.27.1.
   - `release:minor`: compatible features, e.g. v1.27.1 to v1.28.0.
   - `release:major`: incompatible changes, e.g. v1.28.0 to v2.0.0.
4. Merge after CI passes. Auto Version Bump prepares a release commit and tag,
   publishes both atomically, then calls Deploy Production to build/restart
   the VPS containers and run its smoke check.

The first release is always v1.27.0, including when a release label is present.
Subsequent releases apply the requested increment. Conflicting or unknown
`release:` labels stop the workflow rather than guessing.

## Safety and Recovery

- `config/version.php` is the version source; the numerically largest Git tag
  is no longer used. Legacy tags therefore cannot select the old v27 series.
- Version writes run only against the merged `main`, not untrusted PR heads.
  The write token is limited to the version job; deploy gets read permission.
- Rerunning the same PR/run does not increment again: a release-event trailer
  in Git history identifies an already published release.
- Concurrent release workflows are serialized, without cancelling an active
  deployment. Git pushes are non-forced and atomic; concurrent branch changes
  cause a safe push failure, not an overwritten branch or orphaned release tag.
- GitHub concurrency retains only one pending run. Avoid merging multiple
  release PRs while another release/deploy is in progress. Check skipped or
  cancelled runs before scheduling the next release.
- Repository rules must permit the existing Actions bot to create release
  commits on `main` and create version tags. This change does not bypass branch
  protection and requires no personal access token or new secret.
- On a failed release push, rerun the workflow after checking `main`. No deploy
  is performed unless version preparation/publication succeeds.
- To create a manual release, run **Auto Version Bump** on `main` and select
  patch/minor/major. To retry deployment without another version, rerun the
  failed job or run **Deploy Production** manually on `main`.
- Direct pushes to `main` no longer trigger a separate deploy. Use merged PRs,
  or the manual release/deploy actions when recovery is needed.
- After a release, merge `main` back into `develop` so future PRs start from the
  current version file. Never restore the old v27 version when resolving a
  version-file conflict.

The explicit reusable deploy is necessary because pushes made with
`GITHUB_TOKEN` do not start another push workflow. See the official
[token behavior](https://docs.github.com/en/actions/concepts/security/github_token)
and [reusable workflows](https://docs.github.com/en/actions/how-tos/reuse-automations/reuse-workflows).

## Local Verification

`composer test:unit` covers version arithmetic, release labels and the actual
release script using temporary Git repositories. It tests bootstrap with legacy
tags, repeated events, invalid events, main-only execution, tag collisions and
manual releases. It never pushes or contacts the VPS.

Verification for this change: 80 tests / 390 assertions, PHP syntax checks,
`actionlint` on both changed workflows, and `git diff --check`. Publication
tests use local temporary bare remotes only. Real GitHub execution and VPS
deployment remain to be verified after the PR is merged.
