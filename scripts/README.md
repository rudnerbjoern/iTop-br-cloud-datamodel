# Release preparation

Work on `release/X.Y.Z` in this repository. [Set up the local schemas](../.dev/tests/README.md#extension-checks) and install the locked dependencies with `composer install`. Replace the version and date with the intended values.

```bash
php scripts/prepare-release.php X.Y.Z YYYY-MM-DD
php scripts/release-version.php release/X.Y.Z
node --test .dev/ci/release.test.mjs
```

Preparation updates the descriptor, all four registrations and the bundled dependency versions. It then runs the Native and Unit suites through the project-local PHPUnit binary. Review the date and internal versions and confirm that external dependencies are unchanged. Record the results of local technical and functional acceptance in the release PR.

**Merging an authorized release PR into protected `main` triggers automatic publication.** See [release verification and recovery](../.dev/tests/README.md#release-verification) for the required checks and retry procedure.
