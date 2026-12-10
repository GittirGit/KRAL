# KRAL — Tabler runtime asset installer and CI evidence — 2026-12-10

## PP and implementation
- PP-M0-004: deterministic pinned Tabler 1.8.2 asset installer.
- Added bin/install-tabler-assets.php.
- Downloads only the exact npm @tabler/core 1.8.2 package URL over TLS, redirects disabled, 8 MiB cap.
- Verifies archive SHA-256 B2F8735F8362EAF290E579342CA498DE7896DCA2A8862E9A03F9AA232A5CD201.
- Extracts only dist/css/tabler.min.css and dist/js/tabler.min.js.
- Verifies CSS SHA-256 AAAF6F11EFD416B738DA380F6F2239FF51185C4FB9244318B6352F8192B9E023 and JS SHA-256 BFE153E7DC801BE7A62380CA1AFA6839562A7CD3F8B31B6697A69881E381BC66.
- Copies verified MIT notice; no dist/libs optional libraries are installed.
- Composer command assets:tabler and GitHub Actions installer step added.

## Verified GitHub Actions
- Run #168: SUCCESS.
- PHP 8.3, Composer strict validate, composer install, Tabler asset download+hash+extract, PHP lint, 22 smoke tests, migration opt-in guard, outbox relay opt-in guard all PASS.
- The run proves the installer works on the GitHub Ubuntu runner. It does not yet prove Windows MATRIX/Hostinger installation behavior.
- No live video provider, paid API, payment or MariaDB DDL was executed.

## Remaining source parity
- Tabler runtime assets are generated during setup; their large CSS/JS files are not committed as text through the GitHub contents API.
- Local evidence screenshots and original npm tarball remain untransferred binary files.
- Some UI views, evidence and integration/security test files were transferred in this continuation. Re-run full parity inventory before release.
