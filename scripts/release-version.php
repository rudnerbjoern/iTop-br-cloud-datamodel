<?php

/**
 * Read and cross-check the version used by release automation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

/**
 * Extract the canonical bundle version from a release branch.
 *
 * @param string $sBranch Source branch of the release request.
 * @return string Version without the tag prefix.
 * @throws RuntimeException If the release branch is missing or malformed.
 */
function ReleaseBranchVersion(string $sBranch): string
{
    if (!preg_match('~^release/((?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*))$~D', $sBranch, $aMatch)) {
        throw new RuntimeException('Expected release/MAJOR.MINOR.PATCH.');
    }
    return $aMatch[1];
}

const CLOUD_BASE_MODULE = 'br-cloud-datamodel';
const CLOUD_TEEMIP_BRIDGE = 'br-cloud-datamodel-bridge-for-teemip';
const CLOUD_STORAGE_MODULE = 'br-cloud-datamodel-storage';
const CLOUD_STORAGE_TEEMIP_BRIDGE = 'br-cloud-datamodel-storage-bridge-for-teemip';
const CLOUD_RELEASE_MODULES = [
    CLOUD_BASE_MODULE, CLOUD_TEEMIP_BRIDGE, CLOUD_STORAGE_MODULE, CLOUD_STORAGE_TEEMIP_BRIDGE,
];
const CLOUD_BUNDLED_DEPENDENCIES = [
    CLOUD_BASE_MODULE => [],
    CLOUD_TEEMIP_BRIDGE => [CLOUD_BASE_MODULE],
    CLOUD_STORAGE_MODULE => [CLOUD_BASE_MODULE],
    CLOUD_STORAGE_TEEMIP_BRIDGE => [CLOUD_STORAGE_MODULE],
];

/**
 * Verify the descriptor entries, all module registrations and internal dependencies.
 *
 * @param SimpleXMLElement $manifest Parsed extension descriptor.
 * @param array<string,string> $aModules Module IDs mapped to registration file contents.
 * @return string Common numeric X.Y.Z release version.
 * @throws RuntimeException When a module, version or internal dependency is inconsistent.
 */
function ReleaseMetadataVersion(SimpleXMLElement $manifest, array $aModules): string
{
    $version = (string) $manifest->version;
    $date = (string) $manifest->release_date;
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (
        $manifest->getName() !== 'extension' || (string) $manifest->extension_code !== CLOUD_BASE_MODULE
        || count($manifest->extension_code) !== 1 || count($manifest->release_date) !== 1
        || !$parsedDate || $parsedDate->format('Y-m-d') !== $date
        || count($manifest->version) !== 1 || !preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/D', $version)
        || count($manifest->modules) !== 1 || (string) $manifest->modules['type'] !== 'array'
        || count($manifest->modules->module) !== count(CLOUD_RELEASE_MODULES)
    ) {
        throw new RuntimeException('Invalid date, version or module entries in extension.xml.');
    }
    $ids = [];
    foreach ($manifest->modules->module as $entry) {
        $ids[] = (string) $entry->id;
        if (count($entry->id) !== 1 || count($entry->version) !== 1 || (string) $entry->version !== $version) {
            throw new RuntimeException('Module version differs from the descriptor version.');
        }
    }
    sort($ids);
    $provided = array_keys($aModules);
    sort($provided);
    if ($ids !== CLOUD_RELEASE_MODULES || $provided !== CLOUD_RELEASE_MODULES) {
        throw new RuntimeException('Unexpected list of Cloud modules.');
    }
    foreach ($aModules as $name => $source) {
        $pattern = "~SetupWebPage::AddModule\\(\\s*__FILE__,\\s*'".preg_quote($name, '~')."/([^']+)'~";
        if (preg_match_all($pattern, $source, $matches) !== 1 || $matches[1][0] !== $version) {
            throw new RuntimeException("Module registration must match the descriptor for $name.");
        }
    }
    foreach (CLOUD_BUNDLED_DEPENDENCIES as $name => $pins) {
        foreach ($pins as $id) {
            $pattern = "~'".preg_quote($id, '~')."/([^']+)'~";
            if (
                !preg_match("~'dependencies'\\s*=>\\s*\\[([^\\]]*)\\]~s", $aModules[$name], $dependencies)
                || preg_match_all($pattern, $dependencies[1], $matches) !== 1 || $matches[1][0] !== $version
            ) {
                throw new RuntimeException("$name must depend on the bundled version of $id.");
            }
        }
    }
    return $version;
}

/**
 * Read the common version from the descriptor and all registered runtime modules.
 *
 * @param string $sRoot Repository root containing extension.xml.
 * @return string Validated semantic release version.
 * @throws RuntimeException When a file cannot be read or its metadata is inconsistent.
 */
function ProjectVersion(string $sRoot): string
{
    $manifest = simplexml_load_file($sRoot.'/extension.xml', SimpleXMLElement::class, LIBXML_NONET);
    if ($manifest === false) {
        throw new RuntimeException('Cannot read the extension descriptor.');
    }
    $modules = [];
    foreach (CLOUD_RELEASE_MODULES as $name) {
        $source = file_get_contents("$sRoot/$name/module.$name.php");
        if ($source === false) {
            throw new RuntimeException("Cannot read the registration for $name.");
        }
        $modules[$name] = $source;
    }
    return ReleaseMetadataVersion($manifest, $modules);
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $sVersion = ReleaseBranchVersion($argv[1] ?? '');
    if ($sVersion !== ProjectVersion(dirname(__DIR__))) {
        throw new RuntimeException('Release branch and project version must match.');
    }
    echo $sVersion, PHP_EOL;
}
