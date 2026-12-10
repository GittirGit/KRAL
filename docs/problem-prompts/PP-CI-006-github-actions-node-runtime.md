# PP-CI-006 — GitHub Actions deprecated Node.js runtime warning

## Kanıt
Run #46 PHP test job succeeded but its cleanup log warns that actions/checkout@v4 targets Node.js 20 and the runner is forcing Node.js 24.

## Gereksinimler
1. Upgrade checkout to a maintained Node.js 24-compatible major version supported by the current GitHub runner.
2. Preserve checkout behavior and repository permissions.
3. Re-run PHP CI and inspect logs for disappearance of the Node 20 warning.
4. Do not claim warning resolved until the new run logs prove it.
