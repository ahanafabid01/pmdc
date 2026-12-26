<?php
// Copy to config.local.php (never commit that file) and fill in your own values.
return [
    'DB_HOST' => 'localhost',
    'DB_PORT' => 3306,
    'DB_USER' => 'pmdc_app',   // on a live server use a dedicated user, not root
    'DB_PASS' => '',
    'DB_NAME' => 'pmdc',
    // 'BASE_URL' => 'https://www.example.edu.bd',   // recommended on the live server
    // 'BEHIND_HTTPS_PROXY' => true,                 // only when Cloudflare or a proxy terminates HTTPS
];
