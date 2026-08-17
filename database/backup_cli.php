<?php
/**
 * Layer 13 — Scheduled Backup Runner
 *
 * Run this on a schedule so backups happen even if no admin logs in
 * (e.g. daily). On XAMPP/Windows this can be automated with Task
 * Scheduler; on Linux/shared hosting, with cron.
 *
 * Usage:
 *   php database/backup_cli.php
 *
 * Example Windows Task Scheduler action:
 *   Program:   C:\xampp\php\php.exe
 *   Arguments: C:\xampp\htdocs\mangrove\database\backup_cli.php
 *   Trigger:   Daily
 *
 * Example cron (Linux, daily at 2am):
 *   0 2 * * * php /path/to/mangrove/database/backup_cli.php >> /path/to/mangrove/backups/cron.log 2>&1
 */

require_once __DIR__ . '/../includes/bootstrap.php';

if (php_sapi_name() !== 'cli') {
    die('This script can only be run from the command line.');
}

echo "🔄 Running scheduled backup...\n";

try {
    $filename = create_backup($pdo, 'scheduled_cli');
    echo "✅ Backup created: $filename\n";

    // Keep the backups folder from growing forever: prune anything
    // older than 30 days, but always keep at least 5 recent ones.
    $pruned = prune_old_backups(30, 5);
    if ($pruned > 0) {
        echo "🧹 Pruned $pruned old backup(s).\n";
    }

    log_activity($pdo, null, 'backup_created', "Scheduled backup: $filename");
} catch (Throwable $e) {
    echo "❌ Backup failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Done.\n";
