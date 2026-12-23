<?php

/**
 * Exercise direct VM and NIC security memberships and firewall rule ownership.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/**
 * Keep direct NIC assignments independent of VM-wide membership and validate each rule owner.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifySecurityGroups(DBObject $secondCloud, DBObject $memberNic): void
{
    $providerId = $secondCloud->Get('org_id');
    // A VM-wide group and an explicitly assigned NIC group are independent memberships.
    $securityGroups = [];
    $securityVm = MetaModel::GetObject('VirtualMachine', $memberNic->Get('virtualmachine_id'));
    $secondNic = MetaModel::NewObject('LogicalInterface');
    $secondNic->Set('name', 'Second security test interface');
    $secondNic->Set('virtualmachine_id', $securityVm->GetKey());
    $secondNic->DBInsert();
    foreach (['1b11943d-511b-4367-a776-a07cf48604a9', '380ca011-343b-4bb3-b4d2-07475f9e1d30'] as $index => $groupUuid) {
        $group = MetaModel::NewObject('CloudSecurityGroup');
        $group->Set('name', $index === 0 ? 'Example VM policy' : 'Example NIC policy');
        $group->Set('cloud_id', $secondCloud->GetKey());
        $group->Set('org_id', $providerId);
        $group->Set('provider_resource_id', $groupUuid);
        $group->DBInsert();
        $securityGroups[$index] = $group;
    }
    foreach (
        [['VirtualMachine', 'virtualmachine_id', 'virtualmachines_list', $securityVm],
        ['LogicalInterface', 'logicalinterface_id', 'logicalinterfaces_list', $memberNic]] as $index => [$class, $field, $tab, $member]
    ) {
        $group = $securityGroups[$index];
        $membership = MetaModel::NewObject('lnkCloudSecurityGroupTo'.$class);
        $membership->Set('security_group_id', $group->GetKey());
        $membership->Set($field, $member->GetKey());
        $membership->DBInsert();
        $member->Reload();
        $group->Reload();
        if (
            LinkedIds($group, $tab, $field) !== [(string) $member->GetKey()]
            || LinkedIds($member, 'security_groups_list', 'security_group_id') !== [(string) $group->GetKey()]
        ) {
            throw new RuntimeException("The $class membership must be visible from both endpoints.");
        }
    }
    $secondNic->Reload();
    if ($secondNic->Get('security_groups_list')->Count() !== 0 || $securityGroups[0]->Get('logicalinterfaces_list')->Count() !== 0) {
        throw new RuntimeException('VM membership must not create direct memberships for its interfaces.');
    }
    foreach (
        [['security_group_id', $securityGroups[0], '6f84bca9-dd22-4615-bf60-5f8cede76857'],
        ['logicalinterface_id', $memberNic, '612ee9ba-f47b-46c9-90cd-5ad0df82e74e'],
        ['logicalinterface_id', $secondNic, '23576f76-2c3d-4c12-8fae-e5cb54480b74']] as [$ownerField, $owner, $ruleUuid]
    ) {
        $rule = MetaModel::NewObject('CloudFirewallRule');
        $rule->Set('name', 'Example inbound rule');
        $rule->Set('provider_resource_id', $ruleUuid);
        $rule->Set('protocol', 'tcp');
        $rule->Set('source_ip', '198.51.100.0/24');
        if ($rule->CheckToWrite()[0]) {
            throw new RuntimeException('A firewall rule must have an owner.');
        }
        $rule->Set($ownerField, $owner->GetKey());
        $rule->DBInsert();
        $owner->Reload();
        if (
            LinkedIds($owner, 'firewall_rules_list') !== [(string) $rule->GetKey()]
            || $rule->Get('source_ip') !== '198.51.100.0/24'
        ) {
            throw new RuntimeException('Only the configured owner must expose the rule and its external source prefix.');
        }
        $rule->Set('logicalinterface_id', $memberNic->GetKey());
        $rule->Set('security_group_id', $securityGroups[0]->GetKey());
        if ($rule->CheckToWrite()[0]) {
            throw new RuntimeException('A firewall rule cannot belong to both a NIC and a security group.');
        }
    }
    echo "Direct security memberships, firewall rule ownership and external prefixes passed.\n";
}
