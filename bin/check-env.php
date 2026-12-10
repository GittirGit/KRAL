<?php
declare(strict_types=1);
$required=['curl','json','mbstring','openssl','pdo'];
$missing=array_values(array_filter($required,static fn(string $extension):bool=>!extension_loaded($extension)));
$drivers=class_exists(PDO::class)?PDO::getAvailableDrivers():[];
$report=[
 'php_version'=>PHP_VERSION,'php_target'=>'>=8.3 <9.0',
 'php_version_ok'=>version_compare(PHP_VERSION,'8.3.0','>=')&&version_compare(PHP_VERSION,'9.0.0','<'),
 'required_extensions_missing'=>$missing,'pdo_drivers'=>$drivers,
 'pdo_mysql_available'=>in_array('mysql',$drivers,true),
 'argon2id_available'=>defined('PASSWORD_ARGON2ID'),'sodium_available'=>extension_loaded('sodium'),
 'intl_available'=>extension_loaded('intl'),'composer_lock_present'=>is_file(dirname(__DIR__).'/composer.lock'),
 'tabler_css_present'=>is_file(dirname(__DIR__).'/public/assets/vendor/tabler/css/tabler.min.css'),
 'tabler_js_present'=>is_file(dirname(__DIR__).'/public/assets/vendor/tabler/js/tabler.min.js')
];
echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit(($report['php_version_ok']&&$missing===[]&&$report['pdo_mysql_available']&&$report['tabler_css_present']&&$report['tabler_js_present'])?0:1);
