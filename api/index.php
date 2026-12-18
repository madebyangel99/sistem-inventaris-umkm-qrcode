<?php

declare(strict_types=1);

ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');

// Ensure Laravel uses writable /tmp paths on Vercel's read-only serverless filesystem.
$serverlessDefaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'CACHE_DRIVER' => 'array',
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'cookie',
    'SESSION_SECURE_COOKIE' => 'true',
];

foreach ($serverlessDefaults as $key => $value) {
    $_ENV[$key] = $_ENV[$key] ?? $value;
    $_SERVER[$key] = $_SERVER[$key] ?? $value;
    if (getenv($key) === false || getenv($key) === '') {
        putenv("{$key}={$value}");
    }
}

foreach ([
    '/tmp/views',
    '/tmp/storage/app',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Forward Vercel Serverless PHP requests to Laravel's standard front controller.
try {
    require __DIR__ . '/../public/index.php';
} catch (\Throwable $e) {
    $prev = $e->getPrevious();
    error_log(sprintf(
        'VERCEL_BOOT_ERR: %s (%s:%d) | PREV: %s',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $prev ? ($prev->getMessage() . ' at ' . $prev->getFile() . ':' . $prev->getLine()) : 'none'
    ));
    throw $e;
}
