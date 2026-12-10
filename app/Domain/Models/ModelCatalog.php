<?php
declare(strict_types=1);
namespace Kral\Domain\Models;
use RuntimeException;
final class ModelCatalog
{
 public function __construct(private readonly string $directory){}
 public function all():array
 {
  if(!is_dir($this->directory))return [];$models=[];
  foreach(glob($this->directory.DIRECTORY_SEPARATOR.'*.json')?:[] as $file){$raw=file_get_contents($file);if($raw===false)throw new RuntimeException('Model manifest could not be read.');try{$m=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(\JsonException $e){throw new RuntimeException('Invalid model manifest JSON.',0,$e);}
   if(!is_array($m)||($m['schema_version']??null)!==1||!isset($m['slug'],$m['family'],$m['version'],$m['task_kind'],$m['title_tr'])||!is_bool($m['enabled']??null)||!is_array($m['offers']??null)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',(string)$m['slug']))throw new RuntimeException('Model manifest failed structural validation.');$models[]=$m;
  }usort($models,static fn(array $a,array $b):int=>strcmp((string)$a['title_tr'],(string)$b['title_tr']));return $models;
 }
}
