<?php

/**
 * Check installer registrations and validate each module against its declared schema.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DOMDocument;
use RuntimeException;

/** Capture the real setup registration during a native check without loading the iTop runtime. */
final class RegistrationCapture
{
    /** @var array<string,mixed> Module metadata passed to the installer. */
    public static array $metadata = [];

    /**
     * Capture the latest module registration so the native test can inspect its setup metadata.
     *
     * @param string $file Path supplied by the module registration. Accepted for setup API compatibility.
     * @param string $id Module identifier and version. Accepted for setup API compatibility.
     * @param array<string,mixed> $metadata Registration properties saved for the test assertions.
     * @return void
     */
    public static function AddModule(string $file, string $id, array $metadata): void
    {
        self::$metadata = $metadata;
    }
}

/** Check module registration and optional dependency selection for this bundle. */
function verifyInstallation(string $root, string $name, string $bridge, string $schemas): void
{
    $version = projectVersion($root);
    $schemaFiles = ['extension.xml' => 'extension.xsd'];
    foreach (CLOUD_RELEASE_MODULES as $module) {
        $schemaFiles["$module/datamodel.$module.xml"] = '3.3/itop_design.xsd';
    }
    foreach ($schemaFiles as $file => $schema) {
        $xml = new DOMDocument();
        if (!$xml->load("$root/$file", LIBXML_NONET) || !$xml->schemaValidate("$schemas/$schema")) {
            throw new RuntimeException("Schema validation failed for $file using $schemas/$schema");
        }
    }
    // Check rights at each independent class root. iTop propagates those grants to subclasses.
    foreach (CLOUD_RELEASE_MODULES as $module) {
        $model = simplexml_load_file("$root/$module/datamodel.$module.xml", options: LIBXML_NONET);
        verifyDictionaryKeys("$root/$module");
        verifyClassIcons("$root/$module", $model);
        $roots = $model->xpath('/itop_design/classes/class[@_delta="define" and parent="cmdbAbstractObject"]');
        $members = $model->xpath('/itop_design/user_rights/groups/group[@id="Configuration"]/classes/class');
        $names = static fn ($element): string => (string) $element['id'];
        $expected = array_map($names, $roots);
        $actual = array_map($names, $members);
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            throw new RuntimeException("Configuration group membership differs from the independent cloud class roots in $module.");
        }
    }
    class_alias(RegistrationCapture::class, 'SetupWebPage');
    require "$root/$name/module.$name.php";
    $required = ['itop-virtualization-mgmt/3.3.0', 'itop-container-mgmt/3.3.0'];
    $metadata = RegistrationCapture::$metadata;
    if ($metadata['dependencies'] !== $required || $metadata['data.struct'] !== []
        || $metadata['data.sample'] !== []) {
        throw new RuntimeException('Unexpected dependencies or sample registration.');
    }
    require "$root/$bridge/module.$bridge.php";
    $bridgeMetadata = RegistrationCapture::$metadata;
    if ($bridgeMetadata['dependencies'] !== ["$name/$version", 'teemip-ip-mgmt/3.3.1 || !(teemip-ip-mgmt/0.0.0)',
            'teemip-ipv6-mgmt/3.3.1 || !(teemip-ipv6-mgmt/0.0.0)',
            'teemip-virtualization-mgmt-adaptor/3.2.3 || !(teemip-virtualization-mgmt-adaptor/0.0.0)']
        || $bridgeMetadata['mandatory'] !== false || empty($bridgeMetadata['auto_select'])) {
        throw new RuntimeException('Unexpected optional bridge registration.');
    }
    foreach ([CLOUD_STORAGE_MODULE => ['br-cloud-datamodel', 'itop-storage-mgmt'],
        CLOUD_STORAGE_TEEMIP_BRIDGE => ['br-cloud-datamodel', 'itop-storage-mgmt', 'teemip-ip-mgmt']] as $module => $prerequisites) {
        require "$root/$module/module.$module.php";
        $registration = RegistrationCapture::$metadata;
        $selection = array_map(
            /**
             * Build the installer predicate for a prerequisite module.
             *
             * @param string $id Module identifier to include in the selection expression.
             * @return string PHP expression used in the expected auto_select setting.
             */
            static fn (string $id): string => 'SetupInfo::ModuleIsSelected("' . $id . '")',
            $prerequisites
        );
        $external = $module === CLOUD_STORAGE_MODULE ? 'itop-storage-mgmt/3.3.0' : 'teemip-ip-mgmt/3.3.1';
        [$externalId] = explode('/', $external);
        $parent = CLOUD_BUNDLED_DEPENDENCIES[$module][0];
        if ($registration['mandatory'] !== false || $registration['auto_select'] !== implode(' && ', $selection)
            || $registration['dependencies'] !== ["$parent/$version", "$external || !($externalId/0.0.0)"]) {
            throw new RuntimeException("Unexpected optional dependencies or setup selection for $module.");
        }
    }
}
