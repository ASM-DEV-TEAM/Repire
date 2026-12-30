<?php
// quick debug
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
chdir(__DIR__);
require __DIR__ . '/vendor/autoload.php';
// bootstrap CI4 testing
$_SERVER['argv'] = ['phpunit'];
$_SERVER['argc'] = 1;
