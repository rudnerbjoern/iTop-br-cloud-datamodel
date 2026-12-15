# Requirements

The [architecture chapters](../../docs/architecture/README.md) describe the shared model. The [test suites](../tests/README.md) verify the four module registrations, optional dependencies, Configuration rights, English, German and French dictionaries, and the installed relationships.

- The Cloud base module extends iTop 3.3 Virtualization and Container Management. Clouds, LANs and NAT gateways carry the provider's own resource identifiers.
- The optional TeemIP bridge links a Cloud to existing IP blocks and subnets when the Cloud base and TeemIP IP Management are selected.

## NAT gateway public addresses and LAN attachments

One gateway in Cloud A has the reserved public addresses `203.0.113.10` and
`203.0.113.11`. Its provider reports two private LAN attachments:

| Cloud LAN | Gateway addresses on this LAN  |
| --------- | ------------------------------ |
| LAN 7     | `10.20.0.1/24`, `10.21.0.1/25` |
| LAN 9     | `10.30.0.1/26`                 |

The example requires two attachments, three private address assignments and two
public addresses belonging directly to the gateway. Resolve LAN 7 and LAN 9
within Cloud A. A LAN with the same provider ID in Cloud B is a different LAN.

### LAN attachments and address assignments

- `CloudNatGatewayLan` represents one attachment. Its required references are
  `nat_gateway_id` and `cloud_lan_id`. The pair is unique. The LAN must belong
  to the same Cloud as the gateway. An attachment can exist before its addresses
  are known.
- `CloudNatGatewayLanAddress` represents one host address on one attachment.
  Use `attachment_id` and the canonical host address (`address`) as its key.
  A private address can recur on another LAN.
- Keep these records under the gateway in the UI. The attachment list shows
  the LAN and its address list shows each host.
- `CloudNatGatewayPublicAddress` records each public host directly on its
  gateway. The key is `nat_gateway_id` and the canonical `address`. The
  gateway displays the assignments in `public_addresses_list`. Public
  assignments use the optional TeemIP reference in the same way as the
  private addresses.
- Remove child assignments explicitly before removing their attachment or
  gateway. This allows an importer to preserve children entered by an operator.

### With and without TeemIP

The base model keeps IPv4 and IPv6 hosts as text. The collector reads each
value from `lans[].gatewayIps[]` with its LAN ID and normalizes the host
before reconciliation. A provider observation of `10.20.0.1/24` supplies
the host address `10.20.0.1`.

The optional bridge replaces `address` on the gateway assignment with a
required `ipaddress_id` reference to a TeemIP `IPAddress`. TeemIP maintains
the subnet mask on the native network object. See the [address ownership
rules](../../docs/architecture/adoc/09_architecture_decisions.adoc#ip-address-organization).

The native `IPInterface` has one address field. Its TeemIP adapter supplies a
list through `lnkIPInterfaceToIPAddress`. Using that link as the only
assignment record would require TeemIP. The two base
classes keep the attachment and its reported addresses available in both
installation profiles.
