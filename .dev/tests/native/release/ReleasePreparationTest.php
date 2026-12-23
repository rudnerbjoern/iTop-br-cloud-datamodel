<?php

/** Check version updates and preservation of unrelated descriptor content. */

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/../../../../scripts/prepare-release.php';

/** Verify edits to the descriptor and registration pins in memory.
 * @since 0.4.0
 */
final class ReleasePreparationTest extends TestCase
{
    /**
     * @return array{string, array<string, string>, string, string, SimpleXMLElement}
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    private function Inputs(): array
    {
        $sRoot = dirname(__DIR__, 4);
        $sVersion = ProjectVersion($sRoot);
        $sManifest = file_get_contents($sRoot.'/extension.xml');
        if ($sManifest === false || ($oXml = simplexml_load_string($sManifest)) === false) {
            throw new RuntimeException('Cannot load extension descriptor.');
        }
        $aModules = [];
        foreach (CLOUD_RELEASE_MODULES as $sId) {
            $sFile = file_get_contents("$sRoot/$sId/module.$sId.php");
            if ($sFile === false) {
                throw new RuntimeException("Cannot load $sId.");
            }
            $aModules[$sId] = $sFile;
        }
        [$sMajor, $sMinor, $sPatch] = explode('.', $sVersion);
        $sNext = "$sMajor.$sMinor.".((int) $sPatch + 1);
        return [$sManifest, $aModules, $sNext, $sVersion, $oXml];
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function ReleaseMetadataAndPins(): void
    {
        [$sManifest, $aModules, $sNext, $sVersion, $oXml] = $this->Inputs();
        [$sNew, $aNew] = PrepareReleaseContents($sManifest, $aModules, $sNext, '2028-02-29');
        $oNew = simplexml_load_string($sNew);
        self::assertNotFalse($oNew);
        self::assertSame($sNext, ReleaseMetadataVersion($oNew, $aNew));
        self::assertSame('2028-02-29', (string) $oNew->release_date);
        foreach (CLOUD_RELEASE_MODULES as $sId) {
            $sOriginal = $aNew[$sId];
            foreach ([$sId, ...CLOUD_BUNDLED_DEPENDENCIES[$sId]] as $sUpdated) {
                $sOriginal = str_replace("$sUpdated/$sNext", "$sUpdated/$sVersion", $sOriginal, $count);
                self::assertSame(1, $count);
            }
            self::assertSame($aModules[$sId], $sOriginal, $sId);
        }
    }

    /** @return iterable<array{bool}> */
    public static function InvalidRegistrations(): iterable
    {
        yield 'missing' => [true];
        yield 'stale' => [false];
    }

    /**
     * @throws \PHPUnit\Framework\AssertionFailedError If a required contract is violated.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[DataProvider('InvalidRegistrations')]
    #[Test]
    public function RejectInvalidRegistrations(bool $bMissing): void
    {
        [$sManifest, $aModules, $sNext] = $this->Inputs();
        [$sNew] = PrepareReleaseContents($sManifest, $aModules, $sNext, '2028-02-29');
        $this->expectException(RuntimeException::class);
        $oManifest = simplexml_load_string($sNew);
        if ($oManifest === false) {
            self::fail('Invalid fixture XML.');
        }
        ReleaseMetadataVersion($oManifest, $bMissing ? [] : $aModules);
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function PreserveUnrelatedXml(): void
    {
        [$sManifest, $aModules, $sNext] = $this->Inputs();
        [$sNew] = PrepareReleaseContents($sManifest, $aModules, $sNext, '2028-02-29');
        $sExample = '<description><![CDATA[<version>4.5.6</version><release_date>2024-01-01</release_date>'
            .'<module><id>demo</id><version>1.0.0</version></module>]]></description>'
            .'<!-- <version>1.0.0</version> --><extra><version>7.8.9</version></extra>';
        $sFixture = str_replace('</extension>', $sExample.'</extension>', $sManifest);
        [$sEdited] = PrepareReleaseContents($sFixture, $aModules, $sNext, '2028-02-29');
        self::assertNotSame($sManifest, $sFixture);
        self::assertSame(str_replace('</extension>', $sExample.'</extension>', $sNew), $sEdited);
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function PreserveCdata(): void
    {
        [$sManifest, $aModules, $sNext] = $this->Inputs();
        [$sNew, $aNew] = PrepareReleaseContents($sManifest, $aModules, $sNext, '2028-02-29');
        $fnWrap = static function (string $sXml): string {
            return preg_replace(
                '~<(version|release_date)>([0-9.-]+)</\1>~',
                '<$1><![CDATA[$2]]></$1>',
                $sXml
            ) ?? throw new RuntimeException('Invalid fixture.');
        };
        [$sWrapped, $aWrapped] = PrepareReleaseContents($fnWrap($sManifest), $aModules, $sNext, '2028-02-29');
        self::assertSame($fnWrap($sNew), $sWrapped);
        self::assertSame($aNew, $aWrapped);
        self::assertStringContainsString("<![CDATA[$sNext]]>", $sWrapped);
    }

    /** @return iterable<string, array{string}> */
    public static function InvalidBranches(): iterable
    {
        foreach (['', 'main', 'release/01.2.3', 'release/v1.2.3', 'release/1.2.3-rc1'] as $branch) {
            yield 'branch '.$branch => [$branch];
        }
    }

    /**
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    #[DataProvider('InvalidBranches')]
    public function RejectInvalidBranch(string $sBranch): void
    {
        $this->expectException(RuntimeException::class);
        ReleaseBranchVersion($sBranch);
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function ReleaseBranchUsesTheManifestVersion(): void
    {
        $version = ProjectVersion(dirname(__DIR__, 4));
        self::assertSame($version, ReleaseBranchVersion("release/$version"));
    }

    /**
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    #[DataProvider('InvalidRegistrations')]
    public function RejectMissingBridgeOrStaleDependency(bool $bMissing): void
    {
        [$manifest, $modules, $next, $version] = $this->Inputs();
        $base = CLOUD_BASE_MODULE;
        if ($bMissing) {
            $modules = [$base => $modules[$base]];
        } else {
            $modules[CLOUD_TEEMIP_BRIDGE] = str_replace(
                "'$base/$version'",
                "'$base/$next'",
                $modules[CLOUD_TEEMIP_BRIDGE]
            );
        }
        $this->expectException(RuntimeException::class);
        PrepareReleaseContents($manifest, $modules, $next, '2028-02-29');
    }

    /**
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function RejectInvalidDate(): void
    {
        [, $modules, , , $xml] = $this->Inputs();
        $xml->release_date = '2027-02-29';
        $this->expectException(RuntimeException::class);
        ReleaseMetadataVersion($xml, $modules);
    }

    /**
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function RejectAmbiguousModuleId(): void
    {
        [, $modules, , , $xml] = $this->Inputs();
        $xml->modules->module[0]->addChild('id', CLOUD_BASE_MODULE);
        $this->expectException(RuntimeException::class);
        ReleaseMetadataVersion($xml, $modules);
    }
}
