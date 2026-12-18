<?php

declare(strict_types=1);

ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');

// Forward Vercel Serverless PHP requests to Laravel's standard front controller.
require __DIR__ . '/../public/index.php';
