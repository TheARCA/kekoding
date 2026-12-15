<?php

return [
    'enabled' => env('CHALLENGE_RUNNER_ENABLED', env('APP_ENV') !== 'production'),
    'node' => env('CHALLENGE_NODE_BINARY', 'node'),
];
