<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$scanRoots=[$root.'/app',$root.'/public',$root.'/bin',$root.'/tests'];
$files=[];
foreach($scanRoots as $scanRoot){
 if(!is_dir($scanRoot))continue;
 $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scanRoot,FilesystemIterator::SKIP_DOTS));
 foreach($iterator as $item)if($item->isFile()&&strtolower($item->getExtension())==='php')$files[]=$item->getPathname();
}
sort($files);$failures=[];
foreach($files as $file){
 $pipes=[];$process=proc_open([PHP_BINARY,'-l',$file],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
 if(!is_resource($process)){$failures[]=$file.': lint process unavailable';continue;}
 fclose($pipes[0]);$stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($process)!==0)$failures[]=$file.': '.trim((string)$stderr.' '.(string)$stdout);
}
echo 'PHP files checked: '.count($files).PHP_EOL;
if($failures!==[]){foreach($failures as $failure)fwrite(STDERR,$failure.PHP_EOL);exit(1);}
echo "PASS: all KRAL PHP files pass syntax check.".PHP_EOL;
