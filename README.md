# Cloud data model for iTop

This extension adds provider-neutral cloud inventory to iTop 3.3. It extends the
native `Cloud` with block volumes, LANs, NAT gateways, IPsec and WireGuard VPN gateways, and classic, network and application load balancers.
Provider extensions can depend on `br-cloud-datamodel/0.4.0` and add fields, sample data or collectors independently.

See the [arc42 architecture documentation](docs/architecture/README.md) for repository responsibilities and the identity of a LAN across imports.

## Installation

Extract the release ZIP and place its `br-cloud-datamodel/` bundle (including
`extension.xml` and all module directories) under the iTop `extensions/`
directory. Run iTop Setup with Virtualization Management and Container
Management selected. Setup selects the optional bridge when TeemIP IP
Management 3.3.1 or later is installed. With Advanced Storage Management selected,
Setup also selects the cloud storage module. Its TeemIP bridge requires IP Management.
Open **Cloud NAS** in the configuration overview to view managed NFS clusters. Each cluster shows its Cloud, LAN, service address and exported file systems. With TeemIP installed, the service address links to the IPAM record.

The Cloud details form includes an **IP blocks and subnets** list
(`ip_objects_list`). Add any number of existing TeemIP blocks and subnets.
The selector accepts descendants of `IPBlock` and `IPSubnet`, including IPv6
types when IPv6 Management is installed. Removing an entry unlinks it from the
Cloud and keeps the IP object in TeemIP.

The link class `lnkCloudToIPObject` identifies each assignment by `cloud_id`
and `ipobject_id`. Each pair can occur once. iTop records the association
between a synchronization source and its imported links in native replicas.

On a Cloud LAN, open **IP subnets** to see its connected TeemIP subnets. On an IPv4 or IPv6 subnet, open **Cloud LANs** to see all LANs using that subnet. You can also document additional connections manually.

## Managed database services

Open **Configuration management > Overview > Virtualization** and select
**Cloud database service**. A service represents one managed cluster or replica
set. It records the engine, provider resource ID and service location.

The **Network** section on the right shows the optional **Cloud LAN**,
**Host address** and **DNS name**. Select the service's LAN and enter its IPv4
or IPv6 address, or select the existing IP address when TeemIP is installed.
For example, enter `10.77.7.44` for a host reported as `10.77.7.44/24`.

Open the **Database services** tab on a LAN to see the services that use it.
The impact analysis follows the LAN to each service and its database server.

To document its engine, select the service in the **System** field on a native
`DBServer`. Use one database server per managed service, regardless of replica
count. Open the service's **Software** tab, then the server's **DB schemas** tab.
Each logical database is a native `DatabaseSchema` linked to the server.
The same path is visible in the impact analysis.

## Block volumes

Open a Cloud's **Block volumes** tab to see all its disks, including detached volumes.
The same tab on a virtual machine shows its attached disks. Open a volume to see
its owning Cloud, capacity in GB, storage class, lifecycle status and attached VM.
These views are available in both installation profiles.

## Clouds and their LANs

Open **Configuration management > Overview > Virtualization** to browse
all Cloud block volumes, Cloud LANs, Cloud NAT and VPN gateways, and Cloud classic, network and application load balancers.

`Cloud.provider_resource_id` is the identifier assigned by the provider.
The field is optional for manually maintained Clouds. Collectors must resolve
clouds within the provider's identifier scope. Providers that reuse identifiers
between accounts need to include their account context during reconciliation.

The native `VirtualMachine` has an optional `hostname` for its configured host name and an optional `provider_resource_id`. Its
**Cloud provider** section holds the VM's own ID. A manually reserved VM can
leave this field empty until the provider assigns an ID.

LANs, NAT gateways, load balancers and VPN gateways share the abstract
`CloudNetworkResource` class. It inherits name and organization from
`FunctionalCI` and defines the required owning Cloud (`cloud_id`), its display
name (`cloud_name`) and the required `provider_resource_id`. Its lifecycle status defaults to **Implementation**. All network resource types support **Production** and **Obsolete**. iTop uses the latter for its standard filtering of obsolete CIs.

Each Cloud has a **Network resources** tab listing its LANs, NAT and VPN gateways, and load balancers. The linked name opens the resource. The **CI sub-class** column identifies its concrete type.
The combination of parent and `provider_resource_id` uniquely
identifies the LAN. The `public` flag describes the provider's classification
of the LAN as public or private. A manually created LAN starts in
**Implementation**. Set it to **Production** when the LAN enters service.
Setting it to **Obsolete** makes it subject to iTop's standard filtering of
obsolete objects. Returning it to **Production** keeps its ID and links.

A **Private cross connect** lists its connected LANs, including each LAN's
Cloud. A connection can exist before any LAN joins. Open a LAN to see or change
its optional **Private cross connect**. Disconnecting the last LAN keeps the
connection and its lifecycle status.

Open the native VM's **Network Interfaces** tab to see its interfaces.
An interface can show its provider resource ID and link to a **Cloud LAN**.
The LAN's **Logical interfaces** tab lists the interfaces attached to it.
Manual interfaces may leave both Cloud provider fields empty.

Without TeemIP, the interface's native IP address field shows the first IPv4
address reported by the provider. With TeemIP, the inherited IP list shows the
IPv4 and IPv6 hosts linked through `lnkIPInterfaceToIPAddress`. Observations
that cannot be assigned remain available in the collector's inventory report.

## NAT gateways

Select a NAT gateway in the Cloud’s **Network resources** tab. Each
gateway is a `FunctionalCI` with a name and an organization. It belongs to one
Cloud through `cloud_id` and has a required `provider_resource_id`. The same
identifier can occur in different Clouds. Renaming a gateway preserves its
identity. This inventory is available with the base module alone.

Open **NAT rules** on a gateway to see its source NAT configuration.
Each rule lists the protocol, source and destination CIDR filters,
destination port range and the gateway's public translation address.
An empty destination or port range matches any destination or port, respectively.
External CIDRs are stored as filter values.

Open **LAN attachments** on a gateway and select a Cloud LAN to see its
**Gateway addresses**. In the Frankfurt preview, LAN 7 has `10.20.0.1`
and `10.21.0.1` on the same
attachment. The **Public IP addresses** tab lists the gateway's public
hosts, including `203.0.113.10` and `203.0.113.11` in the preview.

Each assignment has one **Host address**. With the base module it stores
the IP literal in `address`. The TeemIP bridge replaces that field with a
required `ipaddress_id` reference to an IP address in the gateway's
organization. The address can occur once per gateway (public) or per LAN
attachment (private). Each row's name shows the host. The assignment details
provide the link to the TeemIP record when the bridge is installed.

## VPN gateways

Open the Cloud's **Network resources** tab to find both VPN gateway types. To create a gateway,
select **Cloud IPsec gateway** or **Cloud WireGuard gateway** in the
Virtualization overview. Each gateway has a public endpoint and LAN attachments
with their host addresses. An IPsec gateway records the IKE version.
A WireGuard gateway records the listen port and has a **WireGuard interface addresses**
list. With TeemIP, the public endpoint and the host assignments link to IP objects.

### Gateway class decision

The abstract `CloudVpnGateway` inherits from `CloudNetworkResource` and adds
its public endpoint and LAN attachments. Its
concrete classes are `CloudIpsecGateway` and `CloudWireGuardGateway`.
The Cloud and provider resource ID identify a VPN gateway. A Cloud can contain
only one VPN gateway with a given provider ID across both classes.
The linked Cloud supplies the location. Native synchronization replicas
associate imported gateways with their synchronization sources.

A NAT gateway also belongs to a Cloud. Its public addresses and its LAN
attachments describe NAT inventory separately from the VPN hierarchy.

## Classic load balancers

Select a classic load balancer under **Network resources** on its Cloud to see
its address, DHCP setting and member network interfaces. Each member opens the
existing VM interface and its LAN. With TeemIP, the address opens the shared
IPAM object. The balancer remains visible when its last member leaves.

## Managed network and application load balancers

Open **Network resources** on the Cloud and select a network or application load balancer.
Each load balancer identifies its **Listener LAN** and **Backend LAN** within
that Cloud and lists the host addresses used on each side. The Cloud and
provider resource ID identify the load balancer across renames.

Each row represents a single host. For example, `10.20.0.7/24` supplies
the host `10.20.0.7`. The base module stores the host literal, and the
TeemIP bridge links to the customer organization's IP address object.
Removing an assignment keeps the linked address in TeemIP.

On an application load balancer, open **Forwarding rules** and select an HTTP or HTTPS listener.
Its **HTTP rules** tab lists actions in evaluation order. Select an action to inspect its match conditions,
forwarding target group, redirect destination or static response status. Open **Used by** on a target group
to find the HTTP rules that send traffic to it.

Open **Targets** on the group to see each backend IP and port, its weight and its maintenance setting.
A weight of zero keeps the endpoint listed. With TeemIP, open the target IP to inspect its existing interface assignments.
Removing the target from a group preserves the IP address and its assignments.

Open **Forwarding rules** on a network load balancer to see each listener address,
port, protocol and distribution algorithm. Each rule's **Targets** tab shows
the backend hosts, ports and weights. A weight of zero keeps the target in the
configuration. Removing a target preserves the load balancer's backend address
assignments and the linked TeemIP address.

## Development

See [local checks](.dev/tests/README.md) and [release preparation](scripts/README.md).
Run the Markdown and spelling checks from the repository root:

```sh
npm ci --cache .tmp/npm-cache
npm run lint:md
npm run lint:spelling
```

## Commit attribution

Before a checkout is used for publishing, install the repository check in its active Git hooks directory. For a standard checkout, use the commands below in Git Bash. An existing pre-push hook should invoke the same check.

```sh
hook=$(git rev-parse --git-path hooks/pre-push)
test ! -e "$hook" && git show origin/main:scripts/check-commit-attribution.sh > "$hook" && chmod +x "$hook"
```

The hook checks author, committer and co-author identities across the outgoing history. Pull requests also run the policy from the protected base revision. Request owner approval before adding a new contributor identity.
