# Install the Cloud data model

Use iTop 3.3 with Virtualization Management and Container Management. Advanced Storage Management enables the optional storage module. For IP address management, install TeemIP IP Management 3.3.1 or later. TeemIP IPv6 Management adds IPv6 support.

## Verify the download

Download the ZIP and its matching `.zip.sha256` file to the same directory. Replace `X.Y.Z` with the release version. Stop if verification fails.

### Linux

```bash
sha256sum -c br-cloud-datamodel-X.Y.Z.zip.sha256
```

### Windows PowerShell

```powershell
$zip = 'br-cloud-datamodel-X.Y.Z.zip'
$expected = (Get-Content -LiteralPath "$zip.sha256" -Raw).Split(' ')[0]
if ((Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash -ne $expected) {
    throw 'SHA-256 mismatch'
}
```

## Installation

1. Extract the verified ZIP into the iTop `extensions/` directory. Keep the single `br-cloud-datamodel/` folder containing `extension.xml`, the module directories, `README.md` and `LICENSE`.
2. Run iTop Setup, select **Cloud data model** and complete the installation. Setup selects the matching bridges based on the installed modules.
