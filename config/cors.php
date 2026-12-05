<?php

/*
| The app is only used from its own pages, so no route answers cross-origin
| requests: no Access-Control-Allow-* headers are ever sent. Add paths and
| allowed_origins here only if another site must call the API.
*/

return [

    'paths' => [],

    'allowed_methods' => ['GET'],

    'allowed_origins' => [],

    'allowed_origins_patterns' => [],

    'allowed_headers' => [],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
