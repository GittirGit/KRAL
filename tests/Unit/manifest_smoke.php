<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Domain\Models\ModelCatalog;
$catalog=new ModelCatalog(dirname(__DIR__,2).'/catalog/models');$models=$catalog->all();$slugs=array_column($models,'slug');sort($slugs);$expected=['mock-video-v1','seedance-2-5-candidate','wan-3-0-candidate'];sort($expected);if($slugs!==$expected)throw new RuntimeException('Model manifest catalogue contents do not match expected candidates.');foreach($models as $model)if($model['enabled']!==false)throw new RuntimeException('Unverified candidate model must remain disabled.');echo "PASS: all model manifests load dynamically; mock, Seedance and Wan remain disabled.\n";
