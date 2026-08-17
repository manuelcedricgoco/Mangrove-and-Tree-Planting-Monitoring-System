<?php
/**
 * ============================================================
 * LAYER 13 — AVAILABILITY & RECOVERY
 * ============================================================
 * Purpose: make sure the system can recover from accidental data
 * loss (a bad DELETE/UPDATE, a corrupted table, a wiped database)
 * by producing restorable backups of the database, and provides
 * the restore path back.
 *
 * Implementation notes:
 *   - Pure PHP + PDO, not `exec('mysqldump ...')`. Shared hosting
 *     and locked-down XAMPP installs often disable exec()/shell_exec(),
 *     so a portable backup that works everywhere PDO works is more
 *     reliable for a capstone deployment than depending on the
 *     mysqldump binary being on PATH.
 *   - Produces a standard .sql dump (CREATE TABLE + INSERT
 *     statements) that can also be restored manually via
 *     phpMyAdmin → Import if this app is ever unreachable.
 */

define('BACKUP_PATH', __DIR__ . '/../../backups/');

/**
 * Creates a full database backup as a single .sql file.
 * Returns the filename on success, or throws an Exception on failure.
 */
function create_backup(PDO $pdo, string $triggeredBy = 'manual'): string {
    if (!is_dir(BACKUP_PATH)) {
        mkdir(BACKUP_PATH, 0755, true);
    }

    $filename = 'backup_' . date('Y-m-d_His') . '.sql';
    $filepath = BACKUP_PATH . $filename;

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    $sql  = "-- ============================================================\n";
    $sql .= "-- " . APP_NAME . " — Database Backup\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . " (triggered by: $triggeredBy)\n";
    $sql .= "-- ============================================================\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        // --- Structure ---
        $createRow = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $createSql = $createRow['Create Table'] ?? '';

        $sql .= "-- ------------------------------------------------------------\n";
        $sql .= "-- Table: $table\n";
        $sql .= "-- ------------------------------------------------------------\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $createSql . ";\n\n";

        // --- Data ---
        $rowCount = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        if ($rowCount > 0) {
            $stmt = $pdo->query("SELECT * FROM `$table`");
            $columns = null;
            $batch = [];
            $batchSize = 0;

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if ($columns === null) {
                    $columns = array_keys($row);
                }
                $values = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote((string) $v);
                }, $row);
                $batch[] = '(' . implode(',', $values) . ')';
                $batchSize++;

                // Flush every 200 rows to keep individual INSERT statements manageable.
                if ($batchSize >= 200) {
                    $sql .= "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n"
                          . implode(",\n", $batch) . ";\n";
                    $batch = [];
                    $batchSize = 0;
                }
            }
            if (!empty($batch)) {
                $sql .= "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n"
                      . implode(",\n", $batch) . ";\n";
            }
        }
        $sql .= "\n";
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

    if (file_put_contents($filepath, $sql) === false) {
        throw new Exception('Failed to write backup file. Check that backups/ is writable.');
    }

    return $filename;
}

/**
 * Restores the database from a previously created backup file.
 * DESTRUCTIVE — drops and recreates every table in the dump.
 */
function restore_backup(PDO $pdo, string $filename): void {
    $filepath = BACKUP_PATH . basename($filename); // basename() blocks path traversal
    if (!is_file($filepath)) {
        throw new Exception('Backup file not found.');
    }

    $sql = file_get_contents($filepath);
    if ($sql === false) {
        throw new Exception('Could not read backup file.');
    }

    // Split on semicolons that end a statement (naive but fine for our
    // own generated dumps, which never contain a literal `;` outside
    // of quoted values because PDO::quote() escapes them).
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*\n/', $sql)),
        fn($s) => $s !== '' && !str_starts_with($s, '--')
    );

    $pdo->beginTransaction();
    try {
        foreach ($statements as $statement) {
            if ($statement === '') continue;
            $pdo->exec($statement);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw new Exception('Restore failed and was rolled back: ' . $e->getMessage());
    }
}

/**
 * Lists available backup files, newest first.
 * @return array<array{filename:string, size:int, created_at:int}>
 */
function list_backups(): array {
    if (!is_dir(BACKUP_PATH)) {
        return [];
    }
    $files = glob(BACKUP_PATH . 'backup_*.sql') ?: [];
    $out = [];
    foreach ($files as $f) {
        $out[] = [
            'filename'   => basename($f),
            'size'       => filesize($f),
            'created_at' => filemtime($f),
        ];
    }
    usort($out, fn($a, $b) => $b['created_at'] <=> $a['created_at']);
    return $out;
}

/**
 * Deletes a backup file by name (basename-only, blocks path traversal).
 */
function delete_backup(string $filename): bool {
    $filepath = BACKUP_PATH . basename($filename);
    if (is_file($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Deletes backups older than $days, keeping at least $keepMin most recent
 * regardless of age (so a quiet period never leaves zero recovery points).
 */
function prune_old_backups(int $days = 30, int $keepMin = 5): int {
    $backups = list_backups();
    $cutoff = time() - ($days * 86400);
    $deleted = 0;
    foreach (array_slice($backups, $keepMin) as $b) {
        if ($b['created_at'] < $cutoff) {
            if (delete_backup($b['filename'])) {
                $deleted++;
            }
        }
    }
    return $deleted;
}

function format_bytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
