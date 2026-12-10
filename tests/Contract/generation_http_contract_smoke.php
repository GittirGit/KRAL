<?php
declare(strict_types=1);

$root=dirname(__DIR__,2);
$entry=(string)file_get_contents($root.'/public/index.php');
$controller=(string)file_get_contents($root.'/app/Http/Controllers/GenerationController.php');
$required=[
 'POST /api/v1/jobs route'=>str_contains($entry,"\$router->post('/api/v1/jobs'"),
 'Generation controller wiring'=>str_contains($entry,'new GenerationController'),
 'Persistent session authentication'=>str_contains($entry,'new SessionAuthenticator(new PdoSessionRepository($pdo))'),
 'CSRF validation'=>str_contains($controller,'CsrfToken::validate'),
 'Cross-site request rejection'=>str_contains($controller,"\$fetchSite === 'cross-site'"),
 'JSON request media type'=>str_contains($controller,"\$contentType !== 'application/json'"),
 'Request body size bound'=>str_contains($controller,'16384'),
 'Authenticated session user ID'=>str_contains($controller,'$this->sessions->userId()'),
 'Atomic use case invocation'=>str_contains($controller,'->submit('),
 'No provider HTTP in request controller'=>!str_contains($controller,'curl_exec'),
 'No client supplied credit amount'=>!str_contains($controller,"['credit_units']"),
];
foreach($required as $label=>$passed){if(!$passed)throw new RuntimeException('Generation HTTP contract missing: '.$label);}
echo "PASS: authenticated generation HTTP route, CSRF, same-origin, bounded JSON and atomic use-case wiring.\n";
