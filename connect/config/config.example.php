<?php
// The installer generates config/config.php from this. The config/ folder is blocked from the web by config/.htaccess and ../.htaccess.
return [
    'app_name' => 'TFL Connect',
    'base_url' => 'https://connect.thefinalleap.top', // no trailing slash
    'timezone' => 'Asia/Kolkata',
    'currency' => '₹',
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'tfl_network',
        'user' => 'tfl',
        'pass' => '',
    ],
    'debug' => false,
];
