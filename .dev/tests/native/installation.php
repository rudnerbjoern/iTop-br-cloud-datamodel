<?php

/**
 * Check installer registrations and validate each module against its declared schema.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;

/**
 * Check module registration and optional dependency selection for this bundle.
 *
 * @throws \PHPUnit\Framework\AssertionFailedError If a required contract is violated.
 * @throws \RuntimeException If a required project input is missing or invalid.
 */
function VerifyInstallation(string $sRoot, string $sName, string $sBridge): void
{
    $version = ProjectVersion($sRoot);
    $dictionaryFiles = [];
    // Check rights at each independent class root. iTop propagates those grants to subclasses.
    foreach (BundleFiles::Modules($sRoot) as $module => $directory) {
        require $directory.'/module.'.$module.'.php';
        $metadata = \SetupWebPage::$aModules[$module.'/'.$version] ?? null;
        if ($metadata === null) {
            Assert::fail('Missing module registration: '.$module);
        }
        // Required keys from ModuleDiscovery::$m_aModuleArgs in iTop 3.3.
        $missing = array_diff([
            'label', 'dependencies', 'mandatory', 'visible', 'datamodel',
            'data.struct', 'data.sample', 'doc.manual_setup', 'doc.more_information',
        ], array_keys($metadata));
        if ($missing !== []) {
            Assert::fail('Module '.$module.': missing required metadata: '.implode(', ', $missing));
        }
        if ($metadata['mandatory'] !== false) {
            Assert::fail('Bundle modules must be optional.');
        }
        $model = simplexml_load_file("$sRoot/$module/datamodel.$module.xml", options: LIBXML_NONET);
        Assert::assertNotFalse($model, $module);
        foreach (['datamodel', 'webservice', 'data.struct', 'data.sample', 'settings'] as $key) {
            Assert::assertSame([], $metadata[$key], "$module: $key");
        }
        foreach (['dictionaries', 'images', 'src'] as $folder) {
            Assert::assertDirectoryExists($directory.'/'.$folder);
        }
        VerifyDictionaryKeys($directory);
        \Dict::Reset();
        foreach (['en' => 'EN US', 'de' => 'DE DE', 'fr' => 'FR FR'] as $language => $locale) {
            $file = "$directory/dictionaries/$language.dict.$module.php";
            require $file;
            if (empty(\Dict::$aLanguages[$locale])) {
                Assert::fail("Missing dictionary registration for $locale in $module.");
            }
            if ($language !== 'fr') {
                $dictionaryFiles[] = $file;
            }
        }
        VerifyClassIcons("$sRoot/$module", $model);
        $roots = Nodes($model, '/itop_design/classes/class[@_delta="define" and parent="cmdbAbstractObject"]');
        $members = Nodes($model, '/itop_design/user_rights/groups/group[@id="Configuration"]/classes/class');
        $names = static fn ($element): string => (string) $element['id'];
        $expected = array_map($names, $roots);
        $actual = array_map($names, $members);
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            Assert::fail("Configuration group membership differs from the independent cloud class roots in $module.");
        }
    }
    // The pair checker provides its own Dict implementation in a separate process.
    $checker = __DIR__.'/../handbook/check-dictionaries.php';
    $process = proc_open([PHP_BINARY, $checker, ...$dictionaryFiles], [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($process) || proc_close($process) !== 0) {
        Assert::fail('Dictionary validation failed.');
    }

    $required = ['itop-virtualization-mgmt/3.3.0', 'itop-container-mgmt/3.3.0'];
    $metadata = \SetupWebPage::$aModules["$sName/$version"];
    if (
        $metadata['dependencies'] !== $required || $metadata['data.struct'] !== []
        || $metadata['data.sample'] !== []
    ) {
        Assert::fail('Unexpected dependencies or sample registration.');
    }
    $bridgeMetadata = \SetupWebPage::$aModules["$sBridge/$version"];
    if (
        $bridgeMetadata['dependencies'] !== ["$sName/$version", 'teemip-ip-mgmt/3.3.1 || !(teemip-ip-mgmt/0.0.0)',
            'teemip-ipv6-mgmt/3.3.1 || !(teemip-ipv6-mgmt/0.0.0)',
            'teemip-virtualization-mgmt-adaptor/3.2.3 || !(teemip-virtualization-mgmt-adaptor/0.0.0)']
        || $bridgeMetadata['mandatory'] !== false || empty($bridgeMetadata['auto_select'])
    ) {
        Assert::fail('Unexpected optional bridge registration.');
    }
    foreach (
        [CLOUD_STORAGE_MODULE => ['br-cloud-datamodel', 'itop-storage-mgmt'],
        CLOUD_STORAGE_TEEMIP_BRIDGE => ['br-cloud-datamodel', 'itop-storage-mgmt', 'teemip-ip-mgmt']] as $module => $prerequisites
    ) {
        $registration = \SetupWebPage::$aModules["$module/$version"];
        $selection = array_map(
            /**
             * Build the installer predicate for a prerequisite module.
             *
             * @param string $id Module identifier to include in the selection expression.
             * @return string PHP expression used in the expected auto_select setting.
             */
            static fn (string $id): string => 'SetupInfo::ModuleIsSelected("'.$id.'")',
            $prerequisites
        );
        $external = $module === CLOUD_STORAGE_MODULE ? 'itop-storage-mgmt/3.3.0' : 'teemip-ip-mgmt/3.3.1';
        [$externalId] = explode('/', $external);
        $parent = CLOUD_BUNDLED_DEPENDENCIES[$module][0];
        if (
            $registration['mandatory'] !== false || $registration['auto_select'] !== implode(' && ', $selection)
            || $registration['dependencies'] !== ["$parent/$version", "$external || !($externalId/0.0.0)"]
        ) {
            Assert::fail("Unexpected optional dependencies or setup selection for $module.");
        }
    }
}
