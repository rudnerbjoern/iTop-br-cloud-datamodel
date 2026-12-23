<?php

/**
 * Exercise NAT gateway identity, LAN membership, addresses and translation policies.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use Dict;
use MetaModel;
use RuntimeException;
use UserRights;

/**
 * Build an unsaved outbound TCP rule for NAT validation tests.
 *
 * @param int $iGatewayId ID of the NAT gateway to assign to the rule.
 * @param int $iAddressId ID of the public address assignment to validate against that gateway.
 * @return \DBObject Unsaved CloudNatGatewayRule, ready for validation or insertion.
 * @throws \CoreException If iTop cannot instantiate the rule or set a fixture attribute.
 */
function NewNatRule(int $iGatewayId, int $iAddressId): \DBObject
{
    $rule = MetaModel::NewObject('CloudNatGatewayRule');
    $rule->Set('nat_gateway_id', $iGatewayId);
    $rule->Set('provider_resource_id', '50ea463c-4535-4476-93ea-3b620e5543a3');
    $rule->Set('name', 'Outbound TCP');
    $rule->Set('public_address_id', $iAddressId);
    $rule->Set('protocol', 'tcp');
    $rule->Set('source_cidr', '192.0.2.0/24');
    return $rule;
}

/**
 * Validate scoped gateways and their persisted address and port rules.
 * @throws \CoreException If iTop cannot create, access or save a required fixture.
 * @throws \JsonException If PHP cannot encode the failing fixture values.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyNatGateways(
    DBObject $cloud,
    DBObject $secondCloud,
    DBObject $lan,
    string $sSharedNetworkId,
    FixtureAddresses $addresses
): DBObject {
    $providerId = $cloud->Get('org_id');
    $gatewayIds = [];
    foreach ([$cloud, $secondCloud] as $parent) {
        $gateway = MetaModel::NewObject('CloudNatGateway');
        $gateway->Set('cloud_id', $parent->GetKey());
        $gateway->Set('org_id', $parent->Get('org_id'));
        $gateway->Set('provider_resource_id', $sSharedNetworkId);
        $gateway->Set('name', 'Egress');
        if (!$gateway->CheckToWrite()[0]) {
            throw new RuntimeException('A NAT gateway can use the same provider resource ID as a LAN in its Cloud.');
        }
        $gateway->DBInsert();
        $gateway->Set('name', 'Renamed gateway');
        $gateway->DBUpdate();
        $parent->Reload();
        $gatewayIds[$parent->GetKey()] = $gateway->GetKey();
        $children = $parent->Get('cloud_network_resources_list');
        $names = $children->GetColumnAsArray('name');
        if (
            $children->Count() !== 2 || ($names[$gateway->GetKey()] ?? null) !== 'Renamed gateway'
            || array_unique($children->GetColumnAsArray('provider_resource_id', false)) !== [$sSharedNetworkId]
        ) {
            throw new RuntimeException('The Cloud resource tab must distinguish a renamed NAT gateway and a LAN with the same provider ID.');
        }
    }
    $duplicateGateway = MetaModel::NewObject('CloudNatGateway');
    $duplicateGateway->Set('name', 'Different gateway name');
    $duplicateGateway->Set('org_id', $providerId);
    $duplicateGateway->Set('provider_resource_id', $sSharedNetworkId);
    $duplicateGateway->Set('cloud_id', $cloud->GetKey());
    if ($duplicateGateway->CheckToWrite()[0]) {
        throw new RuntimeException('Two NAT gateways in the same Cloud cannot share a provider resource ID.');
    }
    $attachment = MetaModel::NewObject('CloudNatGatewayLan');
    $attachment->Set('nat_gateway_id', $gateway->GetKey());
    $attachment->Set('cloud_lan_id', $lan->GetKey());
    $attachment->DBInsert();
    $gateway->Reload();
    if ($gateway->Get('lan_attachments_list')->Count() !== 1) {
        throw new RuntimeException('A gateway must list its own LAN attachment.');
    }
    foreach (['192.0.2.11', $addresses->sSecondHost] as $host) {
        $hostValue = $addresses->Value($host);
        $assignment = MetaModel::NewObject('CloudNatGatewayLanAddress');
        $assignment->Set('attachment_id', $attachment->GetKey());
        $assignment->Set($addresses->sField, $hostValue);
        $assignment->DBInsert();
        $assignment->Reload();
        if ((string) $assignment->Get($addresses->sField) !== (string) $hostValue) {
            throw new RuntimeException('The gateway LAN address must survive a round trip.');
        }
    }
    $attachment->Reload();
    if ($attachment->Get('addresses_list')->Count() !== 2) {
        throw new RuntimeException('The attachment must retain both host assignments.');
    }
    echo "Gateway LAN attachments and address assignments passed.\n";

    $public = MetaModel::NewObject('CloudNatGatewayPublicAddress');
    $public->Set('nat_gateway_id', $gateway->GetKey());
    $public->Set($addresses->sField, $addresses->Value('192.0.2.10'));
    $public->DBInsert();
    $public->Reload();
    $gateway->Reload();
    if ((string) $public->Get($addresses->sField) !== (string) $addresses->Value('192.0.2.10') || $gateway->Get('public_addresses_list')->Count() !== 1) {
        throw new RuntimeException('A gateway must retain its public host address.');
    }
    $duplicate = MetaModel::NewObject('CloudNatGatewayPublicAddress');
    $duplicate->Set('nat_gateway_id', $gateway->GetKey());
    $duplicate->Set($addresses->sField, $addresses->Value('192.0.2.10'));
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('Two public address assignments on a gateway cannot share a host address.');
    }
    echo "Public NAT gateway address identity and ownership passed.\n";

    $otherGateway = MetaModel::GetObject('CloudNatGateway', $gatewayIds[$cloud->GetKey()]);
    $otherPublic = MetaModel::NewObject('CloudNatGatewayPublicAddress');
    $otherPublic->Set('nat_gateway_id', $otherGateway->GetKey());
    $otherPublic->Set($addresses->sField, $addresses->Value('192.0.2.11'));
    $otherPublic->DBInsert();
    $gatewayId = (int) $gateway->GetKey();
    $publicId = (int) $public->GetKey();
    // Exercise the restricted lookup before other rules can warm the single-object query cache.
    VerifyRestrictedNatRule($gateway, $publicId, $addresses->bHasBridge);
    $rule = NewNatRule($gatewayId, $publicId);
    $rule->DBInsert();
    $rule->Reload();
    $gateway->Reload();
    $selectable = MetaModel::GetAttributeDef('CloudNatGatewayRule', 'public_address_id')
        ->GetAllowedValuesAsObjectSet(['this' => $rule])->GetColumnAsArray('id');
    if (
        array_map('intval', array_values($selectable)) !== [$publicId]
        || (int) $gateway->Get('rules_list')->Fetch()->GetKey() !== (int) $rule->GetKey()
        || $rule->Get('rule_type') !== 'snat'
        || MetaModel::GetReconcKeys('CloudNatGatewayRule') !== ['nat_gateway_id', 'provider_resource_id']
    ) {
        throw new RuntimeException('Each NAT rule must be scoped to its gateway in the list, address picker and reconciliation.');
    }
    if (
        NewNatRule($gatewayId, $publicId)->CheckToWrite()[0]
        || !NewNatRule((int) $otherGateway->GetKey(), (int) $otherPublic->GetKey())->CheckToWrite()[0]
    ) {
        throw new RuntimeException('A NAT rule provider ID must be unique within its gateway.');
    }
    $public->Set('nat_gateway_id', $otherGateway->GetKey());
    if ($public->CheckToWrite()[0]) {
        throw new RuntimeException('A referenced translation address must stay on the gateway of its NAT rule.');
    }
    $public->Reload();
    foreach (['destination_port_start', 'destination_port_end'] as $field) {
        $pattern = MetaModel::GetAttributeDef('CloudNatGatewayRule', $field)->GetValidationPattern();
        foreach (['https', '1.5', '1e3'] as $input) {
            if (preg_match('/'.$pattern.'/', $input)) {
                throw new RuntimeException("Invalid integer input accepted by the NAT port field $field.");
            }
        }
    }
    foreach ([[null, null], [0, null], [null, 0], [0, 65535], [443, 443], [null, null]] as [$start, $end]) {
        $rule->Set('destination_port_start', $start);
        $rule->Set('destination_port_end', $end);
        $rule->DBUpdate();
        $rule->Reload();
        if ($rule->Get('destination_port_start') !== $start || $rule->Get('destination_port_end') !== $end) {
            throw new RuntimeException('Each destination port must retain its exact value after an iTop write, including zero and empty.');
        }
    }
    foreach (
        [
        [['source_cidr' => '192.0.2.0'], false],
        [['source_cidr' => '192.0.2.0/33'], false],
        [['destination_cidr' => '2001:db8::/129'], false],
        [['source_cidr' => '::/0', 'destination_cidr' => '2001:db8::1/128'], true],
        [['public_address_id' => $otherPublic->GetKey()], false],
        [['destination_port_start' => 65536], false],
        [['destination_port_end' => '-1'], false],
        [['destination_port_start' => -1], false],
        [['destination_port_end' => '65536'], false],
        [['destination_port_start' => 443, 'destination_port_end' => 80], false],
        [['destination_port_start' => 0], true],
        [['destination_port_end' => 65535], true],
        [['protocol' => 'icmp'], true],
        [['protocol' => 'icmp', 'destination_port_start' => 0], false],
        ] as [$values, $expected]
    ) {
        $candidate = NewNatRule($gatewayId, $publicId);
        $candidate->Set('provider_resource_id', 'fb725df2-d3e1-4f15-96ea-455f345ec977');
        foreach ($values as $code => $value) {
            $candidate->Set($code, $value);
        }
        if ($candidate->CheckToWrite()[0] !== $expected) {
            throw new RuntimeException('Unexpected NAT rule check result for '.json_encode($values, JSON_THROW_ON_ERROR));
        }
    }
    echo "NAT rules, scoped translation addresses, network filters and ports passed.\n";
    return $gateway;
}

/**
 * Verify that an organization-scoped editor cannot bypass the ownership check with an invisible address.
 * @throws \CoreException If iTop cannot create, access or save a required fixture.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyRestrictedNatRule(DBObject $gateway, int $iPublicId, bool $bHasBridge): void
{
    $otherOrg = RoutingObject('Organization', ['name' => 'NAT rule restricted test foreign organization']);
    $otherOrg->DBInsert();
    $otherCloud = RoutingObject('Cloud', ['name' => 'Restricted test foreign VDC', 'org_id' => $otherOrg->GetKey()]);
    $otherCloud->DBInsert();
    $otherGateway = RoutingObject('CloudNatGateway', [
        'name' => 'Restricted test foreign gateway',
        'org_id' => $otherOrg->GetKey(),
        'cloud_id' => $otherCloud->GetKey(),
        'provider_resource_id' => 'other-gateway',
    ]);
    $otherGateway->DBInsert();
    $addressField = ['address' => '198.51.100.10'];
    if ($bHasBridge) {
        $ip = RoutingObject('IPv4Address', [
            'org_id' => $otherOrg->GetKey(),
            'ip' => '198.51.100.10',
        ]);
        $ip->DBInsert();
        $addressField = ['ipaddress_id' => $ip->GetKey()];
    }
    $otherAddress = RoutingObject('CloudNatGatewayPublicAddress', [
        'nat_gateway_id' => $otherGateway->GetKey(),
        ...$addressField,
    ]);
    $otherAddress->DBInsert();

    $profile = (new \DBObjectSet(\DBObjectSearch::FromOQL(
        "SELECT URP_Profiles WHERE name = 'Configuration Manager'"
    )))->Fetch();
    if ($profile === false) {
        throw new RuntimeException('The restricted NAT scenario requires the Configuration Manager profile.');
    }
    $orgId = $gateway->Get('org_id');
    $person = RoutingObject('Person', [
        'first_name' => 'Alex',
        'name' => 'Restricted NAT editor',
        'org_id' => $orgId,
    ]);
    $person->DBInsert();
    $login = 'test_nat_editor_'.bin2hex(random_bytes(6));
    $user = RoutingObject('UserLocal', [
        'login' => $login,
        'contactid' => $person->GetKey(),
        'language' => 'EN US',
        'password' => bin2hex(random_bytes(24)).'!aA9',
    ]);
    // Assign each complete link set so iTop persists both grants before the editor signs in.
    $grants = [
        ['profile_list', 'URP_UserProfile', 'profileid', $profile->GetKey()],
        ['allowed_org_list', 'URP_UserOrg', 'allowed_org_id', $orgId],
    ];
    foreach ($grants as [$field, $linkClass, $key, $id]) {
        $links = new \ormLinkSet('UserLocal', $field, \DBObjectSet::FromScratch($linkClass));
        $links->AddItem(RoutingObject($linkClass, [$key => $id]));
        $user->Set($field, $links);
    }
    $user->DBInsert();
    $user->Reload();
    if (
        LinkedIds($user, 'profile_list', 'profileid') !== [(string) $profile->GetKey()]
        || LinkedIds($user, 'allowed_org_list', 'allowed_org_id') !== [(string) $orgId]
    ) {
        throw new RuntimeException('The NAT editor needs exactly the selected profile and organization.');
    }

    $previousLogin = UserRights::GetUser();
    try {
        if (!UserRights::Login($login) || UserRights::IsAdministrator()) {
            throw new RuntimeException('Could not establish an organization-scoped NAT editor session.');
        }
        $otherAddressId = (int) $otherAddress->GetKey();
        // A fresh object set applies the current editor's filters after the fixture owner's session.
        $search = \DBObjectSearch::FromOQL(
            'SELECT CloudNatGatewayPublicAddress WHERE id = :own OR id = :foreign'
        );
        $visible = new \DBObjectSet($search, [], ['own' => $iPublicId, 'foreign' => $otherAddressId]);
        $ids = array_map('intval', $visible->GetColumnAsArray('id', false));
        if (!in_array($iPublicId, $ids, true)) {
            throw new RuntimeException('The editor cannot read its own NAT address.');
        }
        if (in_array($otherAddressId, $ids, true)) {
            throw new RuntimeException('The editor can read a NAT address outside its organization.');
        }

        $gatewayId = (int) $gateway->GetKey();
        $valid = NewNatRule($gatewayId, $iPublicId);
        $valid->Set('provider_resource_id', '6baee041-3e37-447e-9f2d-c0fc37255db2');
        if (!$valid->CheckToWrite()[0]) {
            throw new RuntimeException('The editor must be able to validate a NAT rule on its own gateway.');
        }

        $foreign = NewNatRule($gatewayId, $otherAddressId);
        $foreign->Set('provider_resource_id', '6baee041-3e37-447e-9f2d-c0fc37255db2');
        [$canWrite, $issues] = $foreign->CheckToWrite();
        if ($canWrite || !in_array(Dict::S('Class:CloudNatGatewayRule/Check:PublicAddressOnGateway'), $issues, true)) {
            throw new RuntimeException('An invisible address on another gateway must trigger the NAT rule ownership check.');
        }
    } finally {
        if ($previousLogin === '') {
            UserRights::Logoff();
        } elseif (!UserRights::Login($previousLogin)) {
            throw new RuntimeException('Could not restore the original iTop user after the restricted NAT scenario.');
        }
        $user->DBDelete();
    }
}
