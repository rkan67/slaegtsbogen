<?php
declare(strict_types=1);

// Copy this file to config.php and configure your own unique administrator
// password before opening the app. Never commit config.php to Git.
return [
    'password_hash' => '',
    'password' => '', // Optional alternative: at least 16 characters, not recommended.
    'database' => __DIR__ . '/data/slaegtsbogen.sqlite',
    'require_https' => true,
    // Only true if a trusted reverse proxy enforces HTTPS.
    'behind_https_proxy' => false,
];
