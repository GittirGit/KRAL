<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use RuntimeException;
final class SqlScriptParser
{
 public static function split(string $sql):array{$out=[];$buf='';$n=strlen($sql);$state='normal';$tick=chr(96);for($i=0;$i<$n;$i++){$c=$sql[$i];$next=$i+1<$n?$sql[$i+1]:'';if($state==='line'){if($c==="\n"){$state='normal';$buf.="\n";}continue;}if($state==='block'){if($c==='*'&&$next==='/'){$i++;$state='normal';$buf.=' ';}continue;}if(in_array($state,['single','double','tick'],true)){$end=$state==='single'?"'":($state==='double'?'"':$tick);$buf.=$c;if($c==="\\"&&$i+1<$n){$buf.=$sql[++$i];continue;}if($c===$end){if($next===$end)$buf.=$sql[++$i];else $state='normal';}continue;}if($c==="'"){$state='single';$buf.=$c;continue;}if($c==='"'){$state='double';$buf.=$c;continue;}if($c===$tick){$state='tick';$buf.=$c;continue;}if($c==='#'||($c==='-'&&$next==='-'&&($i+2>=$n||ord($sql[$i+2])<=32))){if($c==='-')$i++;$state='line';continue;}if($c==='/'&&$next==='*'){$i++;$state='block';continue;}if($c===';'){$s=trim($buf);if($s!=='')$out[]=$s;$buf='';continue;}$buf.=$c;}if(in_array($state,['single','double','tick','block'],true))throw new RuntimeException('Unterminated SQL string, identifier or comment.');$tail=trim($buf);if($tail!=='')$out[]=$tail;return $out;}
}
