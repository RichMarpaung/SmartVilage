<?php

return [
    'queue_backlog_warning' => (int) env('OPS_QUEUE_BACKLOG_WARNING', 500),
    'disk_free_warning_mb' => (int) env('OPS_DISK_FREE_WARNING_MB', 2048),
    'scheduler_stale_seconds' => (int) env('OPS_SCHEDULER_STALE_SECONDS', 180),
    'backup_max_age_hours' => (int) env('OPS_BACKUP_MAX_AGE_HOURS', 30),
    'backup_encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
    'backup_disk' => env('BACKUP_DISK', 'local'),
    'incident_owner' => env('INCIDENT_OWNER', 'Kepala Dinas/Owner Smart Village'),
];
