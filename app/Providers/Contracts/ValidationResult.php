<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class ValidationResult{public function __construct(public bool $valid,public array $errors=[]){}}
