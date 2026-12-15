<?php
// Copy to config/config.php (the installer does this for you). Keep this folder OUTSIDE the web root.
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
