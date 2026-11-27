<?php

$local = is_file(__DIR__.'/midtrans.local.php') ? require __DIR__.'/midtrans.local.php' : [];

return [
    'is_production' => env('MIDTRANS_IS_PRODUCTION', $local['is_production'] ?? false),
    'server_key' => env('MIDTRANS_SERVER_KEY', $local['server_key'] ?? ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', $local['client_key'] ?? ''),
    'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY', $local['signature_secret_key'] ?? ''),
];
