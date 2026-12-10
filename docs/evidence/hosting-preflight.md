# KRAL local environment preflight — 2026-12-10

## Verified on MATRIX
- Local PHP CLI: PHP 8.5.10 x64; PHP 8.3 target runtime still needs separate verification.
- PHP modules include curl, openssl, mbstring, fileinfo, json, PDO, pdo_mysql, sqlite3, zip, zlib, bcmath. sodium and intl were not present in the module list.
- Composer 2.11.4 installed locally after official installer SHA-384 verification. No external runtime packages currently locked.
- MariaDB/MySQL CLI binaries were not found on PATH. DB service/version/credentials remain unverified.
- Disk C: free space at inspection: ~26.95 GiB.
- Ports 8001, 8002, 8003 had no listening sockets during preflight; 8002 is an isolated development candidate.
- Hostinger Business actual account quotas, CLI PHP, cron, database, docroot, SMTP and webhook reachability were not inspected from this local MATRIX preflight.
- KRAL uses separate repository, configuration, DB identity, session cookie and port. KING/KingoLink files and databases were not accessed for this preflight.

## Follow-up
- Isolated MinGit 2.56.1.2 downloaded into KRAL/tools and SHA-256 checked.
- KRAL root repository initialized on main. No remote push from local shell.
- Hostinger account remains uninspected. No hPanel login, production DB, public_html or remote account was accessed.

## Blockers
1. PHP 8.3 runtime target verification.
2. Dedicated KRAL MariaDB 10.5 database/user/secret and backup/restore.
3. Actual Hostinger hPanel preflight.
4. SMTP and cron configuration.
