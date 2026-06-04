<?php

declare(strict_types=1);

session_start();

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/core/Env.php';
\Core\Env::load(BASE_PATH . '/.env');

require_once BASE_PATH . '/core/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Core\\' => BASE_PATH . '/core/',
        'App\\' => BASE_PATH . '/app/',
        'Config\\' => BASE_PATH . '/config/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $path = $baseDir . $relative . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
});

$appConfig = require BASE_PATH . '/config/app.php';
$dbConfig = require BASE_PATH . '/config/database.php';

\Core\Database::init($dbConfig);
\Core\Auth::init($appConfig['auth']);

$router = new \Core\Router();

(require BASE_PATH . '/routes/web.php')($router);
(require BASE_PATH . '/routes/api.php')($router);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
