<?php

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all of the various parts.
|
*/

$app = new Illuminate\Foundation\Application(
    $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Configure Writable Storage Path On Serverless (Vercel)
|--------------------------------------------------------------------------
|
| Vercel's serverless runtime mounts the project directory as read-only
| and provides /tmp as the writable directory. Redirect Laravel's storage
| path to /tmp/storage only when running on Vercel so local development
| remains completely unchanged.
|
*/

if (
    isset($_ENV['VERCEL'])
    || isset($_SERVER['VERCEL'])
    || getenv('VERCEL')
    || str_starts_with((string) ($_ENV['APP_CONFIG_CACHE'] ?? getenv('APP_CONFIG_CACHE') ?: ''), '/tmp/')
    || ! is_writable(dirname(__DIR__).'/storage')
) {
    $storagePath = '/tmp/storage';
    $app->useStoragePath($storagePath);

    foreach ([
        $storagePath.'/app',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
        '/tmp/views',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}

/*
|--------------------------------------------------------------------------
| Bind Important Interfaces
|--------------------------------------------------------------------------
|
| Next, we need to bind some important interfaces into the container so
| we will be able to resolve them when needed. The kernels serve the
| incoming requests to this application from both the web and CLI.
|
*/

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

/*
|--------------------------------------------------------------------------
| Return The Application
|--------------------------------------------------------------------------
|
| This script returns the application instance. The instance is given to
| the calling script so we can separate the building of the instances
| from the actual running of the application and sending responses.
|
*/

return $app;
