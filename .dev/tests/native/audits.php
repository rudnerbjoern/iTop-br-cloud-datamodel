<?php

/**
 * Check audit registrations and localized catalog entries offline.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SetupWebPage;

/**
 * Check every shipped translation and native name key before installation.
 *
 * @param string $sRoot Bundle source directory.
 * @param string $sVersion Expected module version.
 * @throws RuntimeException For missing installer metadata, text or duplicate names.
 */
function VerifyAuditDefinitions(string $sRoot, string $sVersion): void
{
    $names = [];
    $rules = 0;
    $categories = 0;
    $installers = [
        'br-cloud-datamodel' => 'BRCloudAuditInstaller',
        'br-cloud-datamodel-storage' => 'BRCloudStorageAuditInstaller',
    ];
    foreach ($installers as $module => $installer) {
        $registration = SetupWebPage::$aModules["$module/$sVersion"];
        if (
            ($registration['installer'] ?? null) !== $installer
            || get_parent_class($installer) !== \ModuleInstallerAPI::class
            || (new \ReflectionClass($installer))->getFileName() !== realpath("$sRoot/$module/module.$module.php")
        ) {
            throw new RuntimeException("Missing audit installer in $module.");
        }
        foreach ($installer::GetAudits() as $category) {
            VerifyAuditText('AuditCategory', $category, $names);
            ++$categories;
            if ($category['scope'] === '' || $category['rules'] === []) {
                throw new RuntimeException('Each audit category requires a scope and rules.');
            }
            foreach ($category['rules'] as $rule) {
                VerifyAuditText('AuditRule', $rule, $names);
                ++$rules;
            }
        }
    }
    if ($categories !== 9 || $rules !== 12) {
        throw new RuntimeException('Expected nine cloud audit categories and twelve rules including NAS.');
    }
}

/**
 * Validate the English, German and French variants of one catalog entry.
 *
 * @param string $sClass Native object class.
 * @param array $aEntry Shipped category or rule.
 * @param array $aNames Localized keys already reserved by this bundle.
 * @throws RuntimeException For incomplete translations or conflicting reconciliation keys.
 */
function VerifyAuditText(string $sClass, array $aEntry, array &$aNames): void
{
    $fields = $sClass === 'AuditRule' ? ['name', 'description', 'process'] : ['name', 'description'];
    foreach ($fields as $field) {
        if (count($aEntry[$field]) !== 3 || in_array('', array_map('trim', $aEntry[$field]), true)) {
            throw new RuntimeException("Incomplete $sClass $field translations.");
        }
    }
    foreach (array_unique($aEntry['name']) as $name) {
        $key = strtolower($name);
        if (isset($aNames[$sClass][$key])) {
            throw new RuntimeException("Duplicate $sClass name: $name");
        }
        $aNames[$sClass][$key] = true;
    }
}
