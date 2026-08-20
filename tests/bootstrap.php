<?php

/**
 * Bootstrap Pengujian PHPUnit
 */

define('BASE_PATH', dirname(__DIR__));

if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class) {
        $prefixApp = 'App\\';
        $prefixTests = 'Tests\\';

        if (strncmp($prefixApp, $class, strlen($prefixApp)) === 0) {
            $relative = substr($class, strlen($prefixApp));
            $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) require_once $file;
        } elseif (strncmp($prefixTests, $class, strlen($prefixTests)) === 0) {
            $relative = substr($class, strlen($prefixTests));
            $file = BASE_PATH . '/tests/' . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) require_once $file;
        }
    });
}

use App\Utils\Env;

// Muat environment testing
Env::load(BASE_PATH . '/.env.testing');
