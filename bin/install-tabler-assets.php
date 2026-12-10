<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$target = $root . '/public/assets/vendor/tabler';
$cssHash = 'AAAF6F11EFD416B738DA380F6F2239FF51185C4FB9244318B6352F8192B9E023';
$jsHash = 'BFE153E7DC801BE7A62380CA1AFA6839562A7CD3F8B31B6697A69881E381BC66';
$archiveHash = 'B2F8735F8362EAF290E579342CA498DE7896DCA2A8862E9A03F9AA232A5CD201';
$url = 'https://registry.npmjs.org/@tabler/core/-/core-1.8.2.tgz';

function sha256(string $path): string
{
    $hash = hash_file('sha256', $path);
    if (!is_string($hash)) {
        throw new RuntimeException('Asset checksum could not be calculated.');
    }
    return strtoupper($hash);
}

$css = $target . '/css/tabler.min.css';
$js = $target . '/js/tabler.min.js';
$license = $target . '/LICENSE';

if (is_file($css) && is_file($js) && is_file($license)
    && hash_equals($cssHash, sha256($css))
    && hash_equals($jsHash, sha256($js))) {
    echo "PASS: pinned Tabler 1.8.2 assets already verified.\n";
    exit(0);
}

if (!extension_loaded('curl') || !class_exists(PharData::class)) {
    fwrite(STDERR, "PHP cURL and PharData are required to install pinned Tabler assets.\n");
    exit(1);
}

$tempRoot = sys_get_temp_dir() . '/kral-tabler-' . bin2hex(random_bytes(8));
if (!mkdir($tempRoot, 0700, true)) {
    throw new RuntimeException('Temporary asset directory could not be created.');
}
$archive = $tempRoot . '/tabler-core-1.8.2.tar.gz';
$handle = fopen($archive, 'xb');
if ($handle === false) {
    throw new RuntimeException('Temporary archive could not be opened.');
}

try {
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Could not initialize pinned Tabler download.');
    }
    $bytes = 0;
    curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/octet-stream'],
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use ($handle, &$bytes): int {
            $bytes += strlen($chunk);
            if ($bytes > 8 * 1024 * 1024) {
                return 0;
            }
            return fwrite($handle, $chunk) ?: 0;
        },
    ]);
    $ok = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    fclose($handle);
    if ($ok !== true || $status !== 200 || $bytes < 1024) {
        throw new RuntimeException('Pinned Tabler package download failed.');
    }
    if (!hash_equals($archiveHash, sha256($archive))) {
        throw new RuntimeException('Pinned Tabler archive SHA-256 mismatch.');
    }

    $phar = new PharData($archive);
    $tarPath = $phar->decompress()->getPath();
    $tar = new PharData($tarPath);
    $extract = $tempRoot . '/extract';
    if (!mkdir($extract, 0700)) {
        throw new RuntimeException('Tabler extraction directory could not be created.');
    }
    $tar->extractTo($extract, [
        'package/dist/css/tabler.min.css',
        'package/dist/js/tabler.min.js',
    ], true);

    $sourceCss = $extract . '/package/dist/css/tabler.min.css';
    $sourceJs = $extract . '/package/dist/js/tabler.min.js';
    if (!is_file($sourceCss) || !is_file($sourceJs)
        || !hash_equals($cssHash, sha256($sourceCss))
        || !hash_equals($jsHash, sha256($sourceJs))) {
        throw new RuntimeException('Extracted Tabler runtime assets failed integrity verification.');
    }

    foreach (['css', 'js'] as $directory) {
        $path = $target . '/' . $directory;
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new RuntimeException('Tabler runtime target directory could not be created.');
        }
    }

    $licenseSource = $root . '/third_party/TABLER-LICENSE';
    if (!is_file($licenseSource)) {
        throw new RuntimeException('Verified Tabler MIT license copy is missing.');
    }

    $copies = [
        [$sourceCss, $css],
        [$sourceJs, $js],
        [$licenseSource, $license],
    ];
    foreach ($copies as [$source, $destination]) {
        $temporary = $destination . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (!copy($source, $temporary)) {
            throw new RuntimeException('Tabler asset staging copy failed.');
        }
        if (!rename($temporary, $destination)) {
            @unlink($temporary);
            throw new RuntimeException('Tabler asset atomic replace failed.');
        }
    }

    if (!hash_equals($cssHash, sha256($css)) || !hash_equals($jsHash, sha256($js))) {
        throw new RuntimeException('Installed Tabler assets failed final integrity verification.');
    }

    echo "PASS: official @tabler/core 1.8.2 CSS/JS installed with pinned SHA-256 and MIT notice.\n";
} finally {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tempRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($tempRoot);
}
