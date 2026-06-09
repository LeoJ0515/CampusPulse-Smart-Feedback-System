
<?php

return [
    'driver' => 'mysql',
    'mysql' => [
        'host' => 'localhost',
        'port' => 3306,
        'dbname' => 'smart_feedback',
        'user' => 'root',
        'pass' => ''
    ],
    'sqlite' => [
        'path' => __DIR__ . '/../database/feedback.db'
    ]
];
