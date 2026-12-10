<?php
declare(strict_types=1);
namespace Kral\Domain\Media;
final readonly class StoredMedia
{
 public function __construct(public string $storageKey,public string $mimeType,public int $sizeBytes,public string $sha256){}
}
