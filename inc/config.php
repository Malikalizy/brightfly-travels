<?php
/**
 * Base configuration. Anything here can be overridden in config.local.php
 * (gitignored) which is merged on top of this array.
 */
$config = [
    'site_name'    => 'Australia Brightfly Travel',
    'site_url'     => '',            // e.g. https://brightflytravels.com (auto-detected when empty)
    'timezone'     => 'Australia/Sydney',
    'currency'     => 'AUD',

    'db' => [
        'driver' => 'sqlite',        // sqlite | mysql
        'path'   => dirname(__DIR__) . '/data/brightfly.sqlite',
        'mysql'  => [
            'host' => 'localhost',
            'port' => 3306,
            'name' => 'brightfly',
            'user' => '',
            'pass' => '',
        ],
    ],

    // Admin created on first run. Leave 'password' empty and a random one is
    // generated, written to data/first-login.txt and forced to be changed on login.
    'bootstrap_admin' => [
        'username' => 'admin',
        'password' => '',
        'name'     => 'BrightFly Admin',
    ],

    'uploads_dir'   => dirname(__DIR__) . '/uploads',
    'data_dir'      => dirname(__DIR__) . '/data',
    'max_upload_mb' => 6,

    'session_name'  => 'bf_admin',
    'session_ttl'   => 60 * 60 * 8,   // 8 hours
    'login_max_tries' => 6,
    'login_lock_minutes' => 15,

    'signup_rate_limit' => 5,          // per IP per hour
    'collect_passport'  => false,      // passport numbers in a shared sheet = privacy risk
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
