<?php
declare(strict_types=1);
namespace Kral\Providers\Mock;
use Kral\Providers\Contracts\CancelResult;use Kral\Providers\Contracts\CostEstimate;use Kral\Providers\Contracts\EventResult;use Kral\Providers\Contracts\HealthResult;use Kral\Providers\Contracts\ProviderStatus;use Kral\Providers\Contracts\SubmitResult;use Kral\Providers\Contracts\ValidationResult;use Kral\Providers\Contracts\VideoProvider;use RuntimeException;
final class MockVideoProvider implements VideoProvider
{
 public function __construct(private readonly bool $testMode=false){}
 public function key():string{return 'mock';}
 public function validate(array $input,array $offer):ValidationResult{$p=$input['prompt']??null;$e=[];if(!is_string($p)||trim($p)===''||mb_strlen($p)>1000)$e['prompt']='Prompt must contain 1-1000 characters.';return new ValidationResult($e===[],$e);}
 public function estimate(array $input,array $tariff):CostEstimate{return new CostEstimate(false,null,'Mock provider has no billable price.');}
 public function submit(array $input,string $idempotencyKey,array $offer):SubmitResult{if(!$this->testMode)throw new RuntimeException('Mock provider is disabled outside isolated tests.');if($idempotencyKey==='')throw new RuntimeException('Idempotency key is required.');return new SubmitResult(true,'mock_'.substr(hash('sha256',$idempotencyKey),0,24));}
 public function poll(string $externalTaskId,array $offer):ProviderStatus{if(!$this->testMode||!str_starts_with($externalTaskId,'mock_'))throw new RuntimeException('Mock task polling is restricted to isolated tests.');return new ProviderStatus('succeeded',100,null,null);}
 public function cancel(string $externalTaskId,array $offer):CancelResult{return new CancelResult(false,false,'unsupported');}
 public function normalizeCallback(string $rawBody,array $headers,array $offer):EventResult{return new EventResult(false,null,null,[]);}
 public function health(array $offer):HealthResult{return new HealthResult('mock_only',null,'No external service is contacted.');}
}
