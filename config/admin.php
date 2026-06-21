<?php

return [

    // Email yang boleh mengakses /admin (developer/operator platform).
    // Set ADMIN_EMAILS di .env, pisahkan dengan koma.
    'emails' => array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('ADMIN_EMAILS', '')),
    )),

];
