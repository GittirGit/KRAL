<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
interface VideoProvider{public function key():string;public function validate(array $input,array $offer):ValidationResult;public function estimate(array $input,array $tariff):CostEstimate;public function submit(array $input,string $idempotencyKey,array $offer):SubmitResult;public function poll(string $externalTaskId,array $offer):ProviderStatus;public function cancel(string $externalTaskId,array $offer):CancelResult;public function normalizeCallback(string $rawBody,array $headers,array $offer):EventResult;public function health(array $offer):HealthResult;}
