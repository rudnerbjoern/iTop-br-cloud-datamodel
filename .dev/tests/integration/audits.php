<?php

/**
 * Verify cloud audits and additive setup in the isolated iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use Combodo\iTop\Setup\ModuleDiscovery\ModuleFileReader;
use DBObject;
use DBObjectSearch;
use DBObjectSet;
use MetaModel;
use RuntimeException;

/**
 * Evaluate a native negative rule within its category, as in the audit report.
 *
 * @param DBObject $rule Installed rule.
 * @return list<int> Finding IDs in the selected object class.
 */
function AuditFindings(DBObject $rule): array
{
    $category = MetaModel::GetObject('AuditCategory', $rule->Get('category_id'));
    $scope = DBObjectSearch::FromOQL($category->Get('definition_set'));
    $query = DBObjectSearch::FromOQL($rule->Get('query'));
    return array_map('intval', (new DBObjectSet($query->Intersect($scope)))->GetColumnAsArray('id', false));
}

/**
 * Verify that an upgrade leaves earlier rules under local control.
 *
 * @param bool $bStorage Whether the NAS module is installed.
 * @return array<string, DBObject> Rules indexed by their English titles.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function InstalledAuditRules(bool $bStorage): array
{
    $root = \utils::GetCompiledEnvironmentPath();
    $applicationRoot = rtrim(getenv('ITOP_TEST_ROOT') ?: '/var/www/html', '/');
    require_once $applicationRoot.'/setup/modulediscovery.class.inc.php';
    $reader = ModuleFileReader::GetInstance();
    $catalog = [];
    $modules = $bStorage ? ['br-cloud-datamodel', 'br-cloud-datamodel-storage'] : ['br-cloud-datamodel'];
    foreach ($modules as $module) {
        $info = $reader->ReadModuleFileInformation($root."$module/module.$module.php");
        $installer = $reader->GetAndCheckModuleInstallerClass($info[ModuleFileReader::MODULE_INFO_CONFIG]);
        if ($installer === null || !is_callable([$installer, 'GetAudits'])) {
            throw new RuntimeException("Expected an audit installer for $module.");
        }
        array_push($catalog, ...$installer::GetAudits());
    }
    $domains = new DBObjectSet(DBObjectSearch::FromOQL("SELECT AuditDomain WHERE name = 'Cloud inventory'"));
    if ($domains->Count() !== 1 || count($catalog) !== ($bStorage ? 9 : 8)) {
        throw new RuntimeException('Expected one installed cloud audit domain and all applicable categories.');
    }
    $domain = $domains->Fetch();
    if ($domain === false) {
        throw new RuntimeException('Missing installed cloud audit domain.');
    }
    $rules = [];
    $categories = $domain->Get('categories_list');
    if ($categories->Count() !== count($catalog)) {
        throw new RuntimeException('Unexpected number of installed cloud audit categories.');
    }
    while ($link = $categories->Fetch()) {
        $category = MetaModel::GetObject('AuditCategory', $link->Get('category_id'));
        $list = $category->Get('rules_list');
        while ($rule = $list->Fetch()) {
            if ($rule->Get('valid_flag') !== 'false' || isset($rules[$rule->Get('name')])) {
                throw new RuntimeException('Expected one negative audit rule per name.');
            }
            $rules[$rule->Get('name')] = $rule;
            AuditFindings($rule);
        }
    }
    if (count($rules) !== ($bStorage ? 12 : 11)) {
        throw new RuntimeException('Missing native cloud audit rule.');
    }

    return $rules;
}

/**
 * Check time windows, attachment changes and both firewall assignment paths in the disposable installation.
 *
 * @param DBObject $cloud Cloud owning the test volume.
 * @param DBObject $nic Interface used by the network fixtures.
 * @param bool $bStorage Whether the NAS category must be present.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyAudits(DBObject $cloud, DBObject $nic, bool $bStorage): void
{
    $rules = InstalledAuditRules($bStorage);
    $org = $cloud->Get('org_id');
    $certificate = MetaModel::NewObject('CloudCertificate', [
        'name' => 'Audit certificate', 'org_id' => $org, 'provider_id' => $org, 'status' => 'production',
        'provider_resource_id' => 'e70ff894-49c3-4f4a-ab00-7c2d30706ce2', 'common_name' => 'audit.example.org',
        'valid_from' => '2020-01-01 00:00:00', 'valid_until' => '2021-01-01 00:00:00', 'serial_number' => '01:AB',
    ]);
    $certificate->DBInsert();
    $windows = ['Certificate expired', 'Certificate expires within 7 days', 'Certificate renewal reminder (30 days)'];
    foreach ([-1 => 0, 3 => 1, 15 => 2, 35 => null] as $days => $expected) {
        $certificate->Set('valid_until', date('Y-m-d H:i:s', time() + $days * 86400));
        $certificate->DBUpdate();
        foreach ($windows as $index => $name) {
            if (in_array((int) $certificate->GetKey(), AuditFindings($rules[$name]), true) !== ($expected === $index)) {
                throw new RuntimeException("Unexpected certificate finding at $days days for $name.");
            }
        }
    }

    $volume = MetaModel::NewObject('CloudBlockVolume', [
        'name' => 'Audit disk', 'org_id' => $org, 'cloud_id' => $cloud->GetKey(), 'status' => 'production',
        'provider_resource_id' => '21ef5be8-d5ca-4371-878a-328758c8647e', 'capacity_gb' => 10,
    ]);
    $volume->DBInsert();
    $detached = $rules['Volume has no VM attachment'];
    if (!in_array((int) $volume->GetKey(), AuditFindings($detached), true)) {
        throw new RuntimeException('The audit missed the detached disk.');
    }
    MetaModel::NewObject('lnkCloudBlockVolumeToVirtualMachine', [
        'volume_id' => $volume->GetKey(), 'virtualmachine_id' => $nic->Get('virtualmachine_id'),
    ])->DBInsert();
    if (in_array((int) $volume->GetKey(), AuditFindings($detached), true)) {
        throw new RuntimeException('Attaching the disk must clear the finding.');
    }

    $ssh = $rules['SSH from any source (TCP 22)'];
    $rdp = $rules['Remote Desktop from any source (TCP 3389)'];
    $groups = new DBObjectSet(DBObjectSearch::FromOQL("SELECT CloudSecurityGroup WHERE name LIKE 'Example % policy'"));
    $owners = [['logicalinterface_id' => $nic->GetKey()]];
    while ($group = $groups->Fetch()) {
        $owners[] = ['security_group_id' => $group->GetKey()];
    }
    if (count($owners) !== 3) {
        throw new RuntimeException('Expected direct, VM group and NIC group audit fixtures.');
    }
    foreach ($owners as $i => $owner) {
        $access = MetaModel::NewObject('CloudFirewallRule', $owner + [
            'name' => 'Audit access', 'provider_resource_id' => '2b8784e4-5a46-488e-beb5-f6488b1217e'.$i,
            'direction' => 'ingress', 'protocol' => 'tcp', 'source_ip' => $i === 0 ? '0.0.0.0/0' : '::/0',
            'port_range_start' => 22, 'port_range_end' => 3389,
        ]);
        $access->DBInsert();
        foreach ([$ssh, $rdp] as $service) {
            if (!in_array((int) $access->GetKey(), AuditFindings($service), true)) {
                throw new RuntimeException('Unrestricted access missed for '.array_key_first($owner));
            }
        }
        $access->Set('source_ip', '2001:db8::/64');
        $access->DBUpdate();
        if (in_array((int) $access->GetKey(), AuditFindings($ssh), true)) {
            throw new RuntimeException('A restricted source must clear the access finding.');
        }
    }

    // A site may change a query, rename a rule or remove one before the next release.
    $local = $rules['Certificate expired'];
    $local->Set('name', 'Local certificate check');
    $local->Set('description', 'Site guidance');
    $local->Set('query', 'SELECT CloudCertificate WHERE id = 0');
    $local->DBUpdate();
    $rules['Certificate expires within 7 days']->DBDelete();
    $config = MetaModel::GetConfig();
    \BRCloudAuditInstaller::AfterDataLoad($config, '0.4.0', '0.4.0');
    \BRCloudAuditInstaller::AfterDataLoad($config, '0.4.0', '0.5.0');
    $local->Reload();
    $originals = DBObjectSearch::FromOQL(
        "SELECT AuditRule WHERE name IN ('Certificate expired', 'Certificate expires within 7 days')"
    );
    if (
        (new DBObjectSet($originals))->Count() !== 0 || $local->Get('name') !== 'Local certificate check'
        || $local->Get('query') !== 'SELECT CloudCertificate WHERE id = 0'
        || $local->Get('description') !== 'Site guidance'
    ) {
        throw new RuntimeException('An upgrade must preserve edited, renamed and deleted audit rules.');
    }
    echo "Audit setup, findings and local changes on upgrade passed.\n";
}
