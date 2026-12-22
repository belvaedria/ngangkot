<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => ['https://ngangkot.sikc.my.id'],
    // Flutter Chrome uses a random port. Native clients do not need CORS.
    'allowed_origins_patterns' => ['#^https?://(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$#i'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
