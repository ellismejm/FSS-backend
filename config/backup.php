<?php

return [
    // Resolve from PATH by default; set absolute server paths in .env when needed.
    'mysql_dump_binary' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    'mysql_binary' => env('MYSQL_BINARY', 'mysql'),
    'process_timeout' => (int) env('DATABASE_BACKUP_TIMEOUT', 1800),
    'retention_count' => (int) env('DATABASE_BACKUP_RETENTION', 14),
];
