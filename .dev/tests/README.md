# Extension checks

Run `php .dev/tests/run.php` with PHP 8.3, DOM and SimpleXML. Set `ITOP_SCHEMA_DIR` to a directory containing `extension.xsd` and the standalone `3.3/itop_design.xsd` from the [iTop schemas](https://rudnerbjoern.github.io/iTop-schema/). CI downloads these into `.tmp/schemas/`. The checks validate the descriptor and all module XML files and exercise release preparation in memory.

## Test layout

- `native.php` validates the released XML and module registrations offline. `Native/` contains domain checks and shared assertions for identity and dashboard badges.
- `unit.php` exercises release preparation and dependency pins in memory.
- `integration.php` runs the domain scenarios under `Integration/` against the compiled model and disposable iTop database.

The integration entry point checks the database guard before creating any records. It supplies the shared Cloud, LAN and address fixtures to each scenario. `Integration/ImpactAssertions.php` checks the native dependency graph in both directions. Bare and TeemIP exercise the same ownership scenarios with the address representation for the installed profile.

## Local presentation merge test

Run this suite with the local iTop 3.3 web root and the unpacked TeemIP bundle. It uses iTop’s XML merger in memory and needs the PHP extensions required by that iTop distribution.

```sh
php .dev/tests/run.php Presentation ../itop-development-3-3/itop/web ../itop-development-3-3/extensions/teemip-core-ip-mgmt
```

The test checks the Cloud LAN on the NIC form and the endpoint on the IPsec and WireGuard summary cards. It exercises Bare and both load orders of the neutral model and the TeemIP virtualization adaptor. The bridge loads after both dependencies.

## Compiled model integration test

From the sibling iTop development environment, run the base installation first
and then the installation with TeemIP:

```powershell
.\scripts\tests\Invoke-Tests.ps1 -Suite Extensions `
    -ExtensionPath ../iTop-br-cloud-datamodel -ExtensionSuite Integration `
    -Profile Vanilla

.\scripts\tests\Invoke-Tests.ps1 -Suite Extensions `
    -ExtensionPath ../iTop-br-cloud-datamodel -ExtensionSuite Integration `
    -Profile Vanilla -DependencyPath ./extensions/teemip-core-ip-mgmt
```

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
