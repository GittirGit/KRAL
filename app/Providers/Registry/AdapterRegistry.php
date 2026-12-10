<?php
declare(strict_types=1);
namespace Kral\Providers\Registry;
use InvalidArgumentException;use Kral\Providers\Contracts\VideoProvider;use Kral\Providers\Mock\MockVideoProvider;
final class AdapterRegistry
{
 private array $adapters;
 public function __construct(bool $testMode=false,array $additionalAdapters=[]){$this->adapters=['mock'=>new MockVideoProvider($testMode)];foreach($additionalAdapters as $adapter){if(!$adapter instanceof VideoProvider)throw new InvalidArgumentException('Every provider adapter must implement VideoProvider.');$key=$adapter->key();if(!preg_match('/^[a-z0-9-]{2,80}$/',$key)||isset($this->adapters[$key]))throw new InvalidArgumentException('Provider adapter key is invalid or duplicated.');$this->adapters[$key]=$adapter;}}
 public function get(string $key):VideoProvider{if(!isset($this->adapters[$key]))throw new InvalidArgumentException('Provider adapter is not registered.');return $this->adapters[$key];}
 public function keys():array{return array_keys($this->adapters);}
}
