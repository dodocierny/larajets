<?php

declare(strict_types=1);

return [
    'host' => env('RAY_HOST', 'localhost'),

    'port' => env('RAY_PORT', 23517),

    'remote_path' => env('RAY_REMOTE_PATH'),

    'local_path' => env('RAY_LOCAL_PATH'),

    'send_cache_to_ray' => env('SEND_CACHE_TO_RAY', false),

    'send_dumps_to_ray' => env('SEND_DUMPS_TO_RAY', true),

    'send_jobs_to_ray' => env('SEND_JOBS_TO_RAY', false),

    'send_mails_to_ray' => env('SEND_MAILS_TO_RAY', true),

    'send_log_calls_to_ray' => env('SEND_LOG_CALLS_TO_RAY', true),

    'send_queries_to_ray' => env('SEND_QUERIES_TO_RAY', false),

    'send_duplicate_queries_to_ray' => env('SEND_DUPLICATE_QUERIES_TO_RAY', false),

    'send_slow_queries_to_ray' => env('SEND_SLOW_QUERIES_TO_RAY', false),

    'slow_query_threshold_in_ms' => env('RAY_SLOW_QUERY_THRESHOLD_IN_MS', 500),

    'send_update_queries_to_ray' => env('SEND_UPDATE_QUERIES_TO_RAY', false),

    'send_insert_queries_to_ray' => env('SEND_INSERT_QUERIES_TO_RAY', false),

    'send_delete_queries_to_ray' => env('SEND_DELETE_QUERIES_TO_RAY', false),

    'send_select_queries_to_ray' => env('SEND_SELECT_QUERIES_TO_RAY', false),

    'send_requests_to_ray' => env('SEND_REQUESTS_TO_RAY', false),

    'send_http_client_requests_to_ray' => env('SEND_HTTP_CLIENT_REQUESTS_TO_RAY', false),

    'send_views_to_ray' => env('SEND_VIEWS_TO_RAY', false),

    'send_exceptions_to_ray' => env('SEND_EXCEPTIONS_TO_RAY', true),

    'send_deprecated_notices_to_ray' => env('SEND_DEPRECATED_NOTICES_TO_RAY', false),
];
