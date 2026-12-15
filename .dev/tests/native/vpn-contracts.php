<?php

/**
 * Verify VPN gateway identities, protocol-specific fields and TeemIP endpoint selectors.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify VPN gateway identities, protocol-specific fields and TeemIP endpoint selectors. */
function VerifyVpnXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $vpn = $base->xpath("classes/class[@id='CloudVpnGateway' and properties/abstract='true']")[0];
    $rule = $vpn->xpath("properties/uniqueness_rules/rule[@id='gateway_id_in_cloud' and is_blocking='true']/attributes/attribute/@id");
    if (array_map('strval', $rule) !== ['cloud_id', 'provider_resource_id']) {
        throw new RuntimeException('The two VPN types must share one Cloud-local provider ID rule.');
    }
    foreach (['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'] as $vpnClass) {
        $class = $base->xpath("classes/class[@id='$vpnClass']")[0];
        if (array_map('strval', $class->xpath('properties/reconciliation/attributes/attribute/@id')) !== ['cloud_id', 'provider_resource_id']) {
            throw new RuntimeException("Unexpected reconciliation key for $vpnClass.");
        }
    }
    foreach (['CloudIpsecGateway' => ['ike_version'], 'CloudWireGuardGateway' => ['listen_port', 'interface_addresses_list']] as $vpnClass => $fields) {
        $class = $base->xpath("classes/class[@id='$vpnClass' and parent='CloudVpnGateway' and properties/abstract='false']")[0];
        if (array_map('strval', $class->xpath('fields/field/@id')) !== $fields) {
            throw new RuntimeException("Unexpected protocol-specific fields on $vpnClass.");
        }
    }
    $interfaceParent = $base->xpath("classes/class[@id='CloudVpnGatewayInterfaceAddress']/fields/field[@id='vpn_gateway_id']/target_class")[0];
    if ((string) $interfaceParent !== 'CloudWireGuardGateway') {
        throw new RuntimeException('Only WireGuard gateways can have interface addresses.');
    }
    foreach (['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'] as $class) {
        $group = $model->xpath("classes/class[@id='$class']/presentation/details/items/item[@id='col:col1']"
            ."/items/item[@id='fieldset:Virtualization:moreinfo']/items")[0] ?? null;
        if (
            $group === null || !$group->xpath("item[@id='public_endpoint' and @_delta='delete']")
            || !$group->xpath("item[@id='public_endpoint_id' and @_delta='define']")
        ) {
            throw new RuntimeException("The bridge must replace the endpoint in the $class details fieldset.");
        }
    }
}
