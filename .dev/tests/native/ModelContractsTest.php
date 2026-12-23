<?php

/**
 * Run the source model checks without a live iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

require_once __DIR__.'/../../../scripts/release-version.php';

require_once __DIR__.'/model-assertions.php';
require_once __DIR__.'/cloud-inventory.php';
require_once __DIR__.'/storage-contracts.php';
require_once __DIR__.'/database-services.php';
require_once __DIR__.'/interfaces-contracts.php';
require_once __DIR__.'/vpn-contracts.php';
require_once __DIR__.'/ipam-contracts.php';
require_once __DIR__.'/nat-contracts.php';
require_once __DIR__.'/load-balancers.php';
require_once __DIR__.'/security-contracts.php';

/**
 * Verify the provider-neutral domain and the optional XML deltas without iTop.
 *
 * @since 0.4.0
 */
final class ModelContractsTest extends TestCase
{
    /**
     * Load the requested source model without resolving network references.
     *
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     */
    private function Model(string $sId): SimpleXMLElement
    {
        $path = dirname(__DIR__, 3)."/$sId/datamodel.$sId.xml";
        $model = simplexml_load_file($path, SimpleXMLElement::class, LIBXML_NONET);
        self::assertNotFalse($model, $path);
        self::assertSame('3.3', (string) $model['version'], $path);

        return $model;
    }

    /**
     * Check dedicated parent names and files for every class with PHP behavior.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function PhpParents(): void
    {
        $root = dirname(__DIR__, 3);
        foreach ([CLOUD_BASE_MODULE, CLOUD_STORAGE_MODULE] as $module) {
            $namespace = $module === CLOUD_STORAGE_MODULE
                ? 'BR\\Cloud\\Datamodel\\Storage\\Model\\'
                : 'BR\\Cloud\\Datamodel\\Model\\';
            $classes = Nodes($this->Model($module), 'classes/class[php_parent]');
            self::assertNotEmpty($classes);
            foreach ($classes as $class) {
                $name = '_'.$class['id'];
                $path = "src/Model/$name.php";
                self::assertSame($namespace.$name, (string) $class->php_parent->name);
                self::assertSame($path, (string) $class->php_parent->file);
                self::assertFileExists("$root/$module/$path");
            }
        }
    }

    /**
     * Check Cloud identities, reconciliation and navigation entries.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function CloudInventoryXml(): void
    {
        VerifyCloudInventoryXml($this->Model(CLOUD_BASE_MODULE));
    }

    /**
     * Verify the combined presentation across the base, IPAM and storage modules.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function PresentationViews(): void
    {
        VerifyPresentationViews(
            $this->Model(CLOUD_BASE_MODULE),
            $this->Model(CLOUD_TEEMIP_BRIDGE),
            $this->Model(CLOUD_STORAGE_MODULE)
        );
    }

    /**
     * Check network interface relationships before and after the IPAM delta.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function InterfaceXml(): void
    {
        VerifyInterfaceXml($this->Model(CLOUD_BASE_MODULE), $this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Verify service placement and database engine relationships.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function DatabaseXml(): void
    {
        VerifyDatabaseXml($this->Model(CLOUD_BASE_MODULE), $this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Check NAS ownership and file system identities.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function StorageXml(): void
    {
        VerifyStorageXml($this->Model(CLOUD_STORAGE_MODULE));
    }

    /**
     * Verify the optional subnet and address links.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function IpamXml(): void
    {
        VerifyIpamXml($this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Check gateway, LAN and address ownership rules.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function NatXml(): void
    {
        VerifyNatXml($this->Model(CLOUD_BASE_MODULE), $this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Verify VPN identities and addressing in both profiles.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function VpnXml(): void
    {
        VerifyVpnXml($this->Model(CLOUD_BASE_MODULE), $this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Check listener ownership, routing rules and target membership.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function LoadBalancerXml(): void
    {
        VerifyLoadBalancerXml($this->Model(CLOUD_BASE_MODULE), $this->Model(CLOUD_TEEMIP_BRIDGE));
    }

    /**
     * Verify security group membership and firewall ownership.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function SecurityXml(): void
    {
        VerifySecurityXml($this->Model(CLOUD_BASE_MODULE));
    }
}
