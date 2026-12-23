# Extension checks

Use PHP 8.3 with DOM and SimpleXML, Composer 2.11.4, Git Bash or Bash, Node 26, npm 12.2.3 and xmllint with strict namespace support. Install Gitleaks 8.30.1 on the Git executable path. Check `git config --get core.hooksPath` before setting `git config --local core.hooksPath .githooks`. Preserve any existing hooks by integrating the staged scan instead of replacing their directory.

For native checks, set `ITOP_SCHEMA_DIR` to a local checkout of [iTop schemas](https://github.com/rudnerbjoern/iTop-schema/tree/4647cf294e76dc7302a7f80754b3d70c6306c29e) at that revision. The default is `.tmp/schemas`. Both `extension.xsd` and `3.3/itop_design.xsd` are required. The tests read their local copies offline.

## Local verification

In Bash at the repository root, install the locked dependencies and run the same checks as CI.

```bash
composer install --no-interaction --prefer-dist --no-progress
npm ci --include=dev --ignore-scripts --no-audit --no-fund
composer lint
composer lint:json
composer cs:check
composer analyse
for file in br-*/dictionaries/en.dict.*.php; do
    composer check:dictionaries -- "$file" "${file/en.dict./de.dict.}"
done
composer test
composer test:sbom
composer sbom
node --test .dev/ci/release.test.mjs
npm run lint:md
npm run lint:spelling
npm run format:json:check
for kind in js css scss; do
    npm run "lint:$kind"
    npm run "format:$kind:check"
done
npm run format:xml:check
npm run lint:xml -- extension.xml phpunit.xml.dist phpcs.xml.dist br-*/datamodel.*.xml
npm run validate:xml:xsd -- vendor/phpunit/phpunit/phpunit.xsd --nonet phpunit.xml.dist
npm run validate:xml:xsd -- vendor/squizlabs/php_codesniffer/phpcs.xsd --nonet phpcs.xml.dist
npm run validate:xml:xsd -- "$ITOP_SCHEMA_DIR/extension.xsd" --nonet extension.xml
npm run validate:xml:xsd -- "$ITOP_SCHEMA_DIR/3.3/itop_design.xsd" --nonet --path "$ITOP_SCHEMA_DIR/3.3" br-*/datamodel.*.xml
bash .dev/ci/verify.sh audit-composer
bash .dev/ci/verify.sh audit-npm
bash .dev/ci/verify.sh secrets
```

The history scan needs a full checkout. Review spelling findings before adding project terms. For deliberate edits use `composer cs:fix`, `npm run format:json` or the corresponding `format:js`, `format:css` and `format:scss` commands. Format XML with the locked Prettier XML plugin. Review the diff before staging.

## Pull request SBOM

For each pull request, the [CI workflow](../../.github/workflows/ci.yml) runs
`composer test:sbom` against the proposed merge commit. Download `pr-sbom` from
the workflow run to inspect `pr-sbom.cdx.json`. It contains the validated
CycloneDX 1.7 inventory for the package built from that commit. A failed
check or missing inventory blocks the PR checks. The release workflow
generates its own inventory from the exact release ZIP.

## Request labels

The [PR labeler](../../.github/workflows/pr-labeler.yml) reads branch metadata for PRs targeting `main`. It never checks out PR code. It requires an Actions policy permitting `pull_request_target` with `pull-requests: write`. Preserve existing labels and skip missing labels or unmatched prefixes.

| Source branch | Existing label | Generated release section |
| --- | --- | --- |
| `feat/*` | `enhancement` | New features |
| `fix/*` | `bug` | Bug fixes |
| `doc/*` | `documentation` | Documentation |

[GitHub release categories](../../.github/release.yml) group remaining changes under maintenance. Labels have no effect on release eligibility.

## Release verification

**Merging an authorized same-repository `release/X.Y.Z` PR into protected `main` triggers automatic publication.** Complete local integration and functional acceptance before authorizing the merge. The [CI workflow](../../.github/workflows/ci.yml) runs static checks, dependency audits, Gitleaks, native tests and offline release tests. Installed-model tests run separately in the isolated local environment.

Require `PR checks` on `main`. Permit tag creation by the publishing job and prevent changes or deletion of release tags. Enable immutable releases.

The [release workflow](../../.github/workflows/release.yml) verifies the merged PR, successful `CI / PR checks`, release branch and bundle version. It reruns CI on the exact merge commit. Only the publishing job receives write access. It creates the annotated `vX.Y.Z` tag locally and verifies `br-cloud-datamodel-X.Y.Z.zip`, its SHA-256 checksum and a separate CycloneDX 1.7 SBOM before pushing the tag. GitHub combines the installation instructions with the generated notes.

Retry an interrupted run or dispatch the workflow from `main` with the merged PR number (`request`) and full merge SHA (`commit`). A retry preserves matching uploads and replaces only incomplete uploads in a draft. The job downloads all three assets and checks their sizes and hashes before publishing the draft and again after publication. Conflicting assets or tags stop publication.

To verify an existing annotated tag locally on Linux, use `bash .dev/ci/package-release.sh vX.Y.Z "$(git rev-parse HEAD)" dist` in a clean checkout of that tag with no existing `dist` directory. Verify the archive with `sha256sum -c` from that directory. The package contains only declared modules, the descriptor, README, licence and any root changelog.

## Test layout

Run the following commands at the bundle root with the locked Composer dependencies installed.

- `composer test` runs the PHPUnit 12 suites `HandbookCodingStandards`, `Native` and `Unit` once each. Their JUnit reports are `build/junit/handbook.xml`, `build/junit/native.xml` and `build/junit/unit.xml`.
- `composer test:native` checks the four module registrations, schemas, icons, PHP parent bindings, domain contracts, translations and release preparation.
- `composer test:unit` exercises the registration doubles, module discovery and offline schema validator. The declarations in `support/` provide framework types for PHPStan.
- `composer test:coverage` measures Native and Unit coverage with Xdebug in coverage mode or PCOV. It writes `build/coverage/clover.xml`.
- `composer test:sbom` validates the inventory against the package built from `HEAD`. The release job checks the exact ZIP it publishes.
- `composer test:integration` runs in the isolated installation and writes `build/junit/integration.xml`. PHPUnit launches the iTop probe in a separate PHP process.

The integration entry point checks the database guard before creating any records. It supplies the shared Cloud, LAN and address fixtures to each scenario. `integration/impact-assertions.php` checks the native dependency graph in both directions. Bare and TeemIP exercise the same ownership scenarios with the address representation for the installed profile.

## Local presentation merge test

Run this suite with the local iTop 3.3 web root and the unpacked TeemIP bundle. It uses iTop’s XML merger in memory and needs the PHP extensions required by that iTop distribution.

```sh
ITOP_WEB_ROOT=../itop-development-3-3/itop/web \
TEEMIP_BUNDLE_ROOT=../itop-development-3-3/extensions/teemip-core-ip-mgmt \
composer test:presentation
```

The test checks the Cloud LAN on the NIC form and the endpoint on the IPsec and WireGuard summary cards. It exercises Bare and both load orders of the neutral model and the TeemIP virtualization adaptor. The bridge loads after both dependencies.

## Compiled model integration test

For authorized local acceptance, prepare Docker Desktop with Linux containers, the sibling iTop 3.3 development environment, the IONOS data model and its collector. Extract Data Collector Base 1.5.1 under the collector’s `.dev/collector-base` directory and leave the default configuration unchanged. From the neutral model repository, run the shared suite in PowerShell.

```powershell
$collector = Resolve-Path ../iTop-br-ionos-cloud-collector
& "$collector/.dev/tests/Invoke-VdcSyncIntegration.ps1" -BasePath "$collector/.dev/collector-base" -Variant Both
```

The runner installs Bare without TeemIP and Bridge with TeemIP. Each installation runs the neutral and provider model checks together with one collector import. The neutral model scenarios also check organization restrictions for a synthetic editor. The runner reports the directory containing `result-Bare.xml` and `result-Bridge.xml`.

This uses the reserved `itop33-tests` Docker project with a disposable database.
It checks the installed module set, class inheritance, external keys and
mandatory image fields against the compiled iTop and TeemIP models. It checks provider identifiers, LAN and NAT gateway identity within each Cloud, VPN gateway ID uniqueness across the IPsec and WireGuard classes, and the Cloud list of TeemIP blocks and subnets.

## LAN subnet preview example

On the local preview with TeemIP, link the existing Frankfurt transit LAN and demo NAT transit subnet. Repeated runs reuse the same connection. Open **IP subnets** on the LAN or **Cloud LANs** on the subnet.

```powershell
Get-Content -Raw .dev/preview/lan-subnets.php |
    docker --context desktop-linux exec -i itop33-cloud-preview-web-1 php
```

## Managed database preview example

After refreshing the Cloud preview on port 8081, run the following command
from this repository in PowerShell. It creates the service, database engine
and logical database, and connects the service to the existing Frankfurt transit
LAN. The connection holds the example address `10.77.7.44`. With TeemIP it
references the native IPv4 address object.
Subsequent runs preserve the example records.

```powershell
Get-Content -Raw .dev/preview/database-service.php |
    docker --context desktop-linux exec -i itop33-cloud-preview-web-1 php
```

## Managed file storage example

From the sibling `iTop-br-ionos-cloud-datamodel` repository, refresh the local preview and its
synthetic examples with the existing script:

```powershell
.\.dev\preview\Start-CloudPreview.ps1
```

Open **Cloud NAS** under **Cloud infrastructure > Storage and backup** and compare the file systems
of the two Frankfurt clusters. Each owns a share named `orders-archive`.
The compiled-model integration tests above also check the required LAN in the
owning Cloud, service addresses on Bare and Bridge, independent share renames,
inherited obsolescence, and the difference between an omitted and a zero quota.
