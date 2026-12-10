<?php
declare(strict_types=1);
namespace Kral\Domain\Media;
interface PrivateStorage
{
 public function put(string $sourcePath,string $declaredMime,int $maxBytes):StoredMedia;
 public function open(string $storageKey);
 public function delete(string $storageKey):bool;
 public function exists(string $storageKey):bool;
}
