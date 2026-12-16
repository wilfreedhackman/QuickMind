<?php

/* Réglages du moteur des TP SQL (docs/06-moteur-tp-sql.md). */
return [
    'statement_timeout_ms' => (int) env('SANDBOX_STATEMENT_TIMEOUT_MS', 2000),
    'max_rows' => (int) env('SANDBOX_MAX_ROWS', 1000),
    'reader_role' => env('SANDBOX_DB_USERNAME', 'sandbox_reader'),
];
