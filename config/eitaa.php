<?php

return [
    'endpoint' => env('EITAA_GATEWAY_ENDPOINT', 'https://sajad.eitaa.ir/eitaa/'),
    'layer' => (int) env('EITAA_LAYER', 133),
    'default_imei' => env('EITAA_DEFAULT_IMEI', '00__web'),
    'timeout' => (int) env('EITAA_TIMEOUT', 30),
    'schema_path' => env('EITAA_SCHEMA_PATH'),

    'api_id' => env('EITAA_API_ID', 2496),
    'api_hash' => env('EITAA_API_HASH', '8da85b0d5bfe62527e5b244c209159c3'),

    'login_code_ttl_minutes' => (int) env('EITAA_LOGIN_CODE_TTL_MINUTES', 10),
    'conversation_poll_seconds' => (int) env('EITAA_CONVERSATION_POLL_SECONDS', 10),

    'app_info' => [
        'build_version' => (int) env('EITAA_APP_BUILD_VERSION', 1),
        'device_model' => env('EITAA_APP_DEVICE_MODEL', 'Web'),
        'system_version' => env('EITAA_APP_SYSTEM_VERSION', 'Laravel'),
        'app_version' => env('EITAA_APP_VERSION', '1.0.0'),
        'lang_code' => env('EITAA_APP_LANG_CODE', 'fa'),
        'sign' => env('EITAA_APP_SIGN', ''),
    ],
];
