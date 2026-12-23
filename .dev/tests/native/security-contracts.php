<?php

/**
 * Verify direct security group memberships and firewall rule ownership.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify direct security group memberships and firewall rule ownership.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifySecurityXml(SimpleXMLElement $base): void
{
    foreach (
        ['VirtualMachine' => ['virtualmachine_id', 'virtualmachines_list'],
        'LogicalInterface' => ['logicalinterface_id', 'logicalinterfaces_list']] as $endpoint => [$field, $tab]
    ) {
        $link = 'lnkCloudSecurityGroupTo'.$endpoint;
        foreach (
            ['CloudSecurityGroup' => [$tab, 'security_group_id', $field],
            $endpoint => ['security_groups_list', $field, 'security_group_id']] as $class => [$attribute, $local, $remote]
        ) {
            if (
                !Nodes($base, "classes/class[@id='$class']/fields/field[@id='$attribute' and linked_class='$link'"
                ." and ext_key_to_me='$local' and ext_key_to_remote='$remote']")
                || !Nodes($base, "classes/class[@id='$class']/presentation/details//item[@id='$attribute']")
            ) {
                Assert::fail("Missing direct security group membership on $class.");
            }
        }
    }
    foreach (['CloudSecurityGroup' => 'security_group_id', 'LogicalInterface' => 'logicalinterface_id'] as $owner => $field) {
        if (
            !Nodes($base, "classes/class[@id='$owner']/fields/field[@id='firewall_rules_list'"
            ." and linked_class='CloudFirewallRule' and ext_key_to_me='$field']")
            || !Nodes($base, "classes/class[@id='CloudFirewallRule']/fields/field[@id='$field' and target_class='$owner'"
                ." and is_null_allowed='true']")
            || !Nodes($base, "classes/class[@id='$owner']/relations/relation[@id='impacts']//neighbour[attribute='firewall_rules_list']")
        ) {
            Assert::fail("The firewall rule must be reachable through the $owner that owns it.");
        }
    }
}
