<?php
declare(strict_types=1);
namespace Kral\Providers\Registry;
use Kral\Infrastructure\Http\CurlJsonTransport;use Kral\Providers\Alibaba\WanVideoProvider;use Kral\Providers\BytePlus\BytePlusVideoProvider;use RuntimeException;
final class ProviderRegistryFactory
{
 public static function fromEnvironment(bool $testMode=false):AdapterRegistry{$config=require dirname(__DIR__,3).'/config/providers.php';$adapters=[];if(($config['byteplus']['enabled']??false)===true){$key=(string)($config['byteplus']['api_key']??'');if($key==='')throw new RuntimeException('BytePlus was enabled without an API key.');$adapters[]=new BytePlusVideoProvider(new CurlJsonTransport(['ark.ap-southeast.bytepluses.com']),(string)$config['byteplus']['base_url'],$key);}if(($config['alibaba_wan']['enabled']??false)===true){$key=(string)($config['alibaba_wan']['api_key']??'');$base=(string)($config['alibaba_wan']['base_url']??'');if($key===''||$base==='')throw new RuntimeException('Alibaba Wan was enabled without a workspace endpoint and API key.');$parts=parse_url($base);$host=is_array($parts)?strtolower((string)($parts['host']??'')):'';if($host==='')throw new RuntimeException('Alibaba Model Studio endpoint is invalid.');$adapters[]=new WanVideoProvider(new CurlJsonTransport([$host]),$base,$key);}return new AdapterRegistry($testMode,$adapters);}
}
