# Cloud infrastructure for iTop

A change is planned on a private LAN. Which gateways use it? Does a database depend on it? Which virtual machines will you need to check? With the **Cloud data model**, you can start at that LAN in iTop and follow the connections to the systems your team looks after.

![Example inventory relationships. An application LAN connects a managed database and a NAT gateway.](br-cloud-datamodel/images/cloud-infrastructure.svg)

[Explore the inventory](#explore-the-inventory) · [Install for iTop 3.3](#installation) · [Download the extension](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/releases)

## Explore the inventory

Open **Configuration Management → Cloud infrastructure**. The dashboard gives you two ways in. Open **Cloud** to see a single datacenter, or choose an object type to see it across your estate. The model is provider-neutral, so you can begin with a handful of manually documented resources and add a compatible collector when you want regular imports.

- **Trace a connection.** Start on a VM, open one of its network interfaces and follow **Cloud LAN**. From the LAN you can find other interfaces and database services, or see whether a **Private Cross Connect** joins it to another datacenter. With TeemIP, subnet and IP address records are a click away.
- **Identify an attached GPU.** On a VM, open **GPU cards** to see each card’s provider ID, vendor, model and attachment mode.
- **Plan a network change.** A **NAT gateway** shows its translation rules. An **IPsec** or **WireGuard gateway** shows its tunnels or peers. **Security groups** tell you which VMs and interfaces share a set of firewall rules. For a public-facing application, follow an **Application load balancer** through its HTTP rules to a **Target group**. Network and classic load balancers expose their backend targets or member interfaces.
- **Find an object storage bucket.** In **Cloud infrastructure → Storage and backup**, look up a bucket by name and check its owner, cloud provider and region.
- **Find what outlived a VM.** Open a Cloud's **Block volumes** tab. Both attached and detached disks appear there, so you can identify a volume even after its VM has gone. A **Backup unit** lists the volumes that referenced it at provisioning. With Advanced Storage Management, a **Cloud NAS** also shows its NFS shares and export paths.
- **Follow a certificate renewal.** An issued certificate shows its common name, validity dates and serial number. Open its issuance configuration to see the certificate provider and its issued certificates. Uploaded certificates can stand on their own.
- **Document a database from service to schema.** A **Cloud database service** brings the engine, LAN and endpoint together. Follow **Software → DB Server → DB schemas** to find the logical databases your team documents on that service.

## Review your cloud inventory

Open **Data administration → Audit → Cloud inventory**. Click a finding count to see the records and the next check.

- **Lifecycle** separates expired certificates from renewals due within 7 or 30 days. Run the audit again to refresh the deadlines, even between imports.
- **Usage** highlights detached disks, empty load balancer destinations, VPN gateways without connections and, with Storage installed, NAS clusters without shares. Confirm current use and inventory coverage before removing resources.
- **Access** highlights firewall rules allowing SSH or Remote Desktop from any source. Check effective reachability and approved exceptions with the network owner.

iTop Setup adds these checks automatically, including new rules in later releases. Keep the shipped names and queries intact. You can assign a contact and adapt the guidance and thresholds locally.

## Installation

1. Download the [release ZIP](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/releases). Copy its outer `br-cloud-datamodel/` directory, including `extension.xml` and the module directories, into `<itop>/extensions/`.
2. Run iTop 3.3 Setup with **Virtualization Management**, **Container Management** and **Cloud data model** selected.
3. If you use **Advanced Storage Management** or **TeemIP IP Management** 3.3.1 or later, Setup selects the matching cloud modules. TeemIP IPv6 Management adds IPv6 objects.

The cloud classes use iTop's **Configuration** rights group and existing organization permissions.

**Using IONOS?** Add provider details to these same records, then populate them from your account. [IONOS data model](https://github.com/rudnerbjoern/iTop-br-ionos-cloud-datamodel) · [IONOS collector](https://github.com/rudnerbjoern/iTop-br-ionos-cloud-collector)

## Project resources

See the [shared architecture](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/tree/main/docs/architecture) for the model and its relationships. Contributors can follow the [local checks and acceptance instructions](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/blob/main/.dev/tests/README.md). The release ZIP includes the four modules, the descriptor, this guide and the licence. Verify its SHA-256 checksum before installation. The separate CycloneDX 1.7 file identifies the release commit and the SHA-256 hash of that ZIP.

## Development and troubleshooting

The core module defines the shared Cloud classes. The storage module adds Cloud NAS. Each has a TeemIP bridge that selects native IP objects when the matching dependencies are present. The bundle needs no provider credentials or connection settings.

Use PHP 8.3 and the [verification instructions](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/blob/main/.dev/tests/README.md) to prepare the local schemas and tools. Install the locked dependencies with `composer install` and `npm ci`. Run `composer test` for the coding rules, native contracts and unit tests. Run installed-model checks only in the isolated environment described in those instructions.

If a class or field is missing, check the installed modules in iTop and the setup log for unmet dependencies. For a failed write, check the selected Cloud, organization and linked addresses. Debug the matching handler under the module's `src/Model/` directory in a development installation. Remove customer data and credentials from diagnostic examples.

Follow the [release preparation instructions](https://github.com/rudnerbjoern/iTop-br-cloud-datamodel/blob/main/scripts/README.md) for versioning and packaging. The project is distributed under the [GNU General Public License, version 3](LICENSE).

## Local software bill of materials

Run `composer sbom` from the checkout to generate `.tmp/sbom/<extension-id>-<version>.cdx.json`.
The command scans the unpacked ZIP built from `HEAD` with the local Git export rules.
It leaves the installable ZIP unchanged. External iTop requirements are listed separately from shipped modules.
Minimum versions describe compatibility. The installed versions of external modules remain unknown.

Use PHP 8.3, Composer, Bash (Git Bash on Windows), Git, curl, sha256sum, tar and unzip on x86-64 Windows or Linux.
The first run downloads pinned Syft and CycloneDX CLI releases from GitHub to `.tmp/sbom-tools/`.
Subsequent runs verify the cached files and can work offline. Run `composer test:sbom` for the local regression checks.
