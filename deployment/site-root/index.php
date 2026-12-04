<?php

declare(strict_types=1);

// FOCUS_GROUP_PUBLIC_ENTRY
define('FOCUS_PUBLIC_ENTRY', true);

$application = __DIR__ . '/app/index.php';
if (!is_file($application)) {
    http_response_code(503);
    exit('Le site est temporairement indisponible.');
}

require $application;
