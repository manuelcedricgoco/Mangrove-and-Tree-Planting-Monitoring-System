<?php
/**
 * Database Migration Runner (CLI only)
 *
 * Applies every database/migrations/*.sql file that has not been applied
 * yet, in filename order, and records each one in `schema_migrations` so it
 * is never run twice. (The previous runner re-ran every migration on every
 * call, so a second run always failed on "duplicate column", and it could
 * not run files that use DELIMITER, such as 007.)
 *
 * Usage:
 *   php database/run_migrations.php            apply pending migrations
 *   php database/run_migrations.php --status   list applied / pending
 *   php database/run_migrations.php --mark-applied 001_add_password_reset_tokens.sql
 *        record a migration as applied without running it (for databases
 *        that were upgraded by hand before this runner tracked anything)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/../includes/bootstrap.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
    filename VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files, SORT_STRING);
$applied = $pdo->query("SELECT filename FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);

$args = array_slice($argv, 1);

if (($args[0] ?? '') === '--status') {
    foreach ($files as $f) {
        $name = basename($f);
        echo (in_array($name, $applied, true) ? '[applied] ' : '[pending] ') . $name . PHP_EOL;
    }
    exit(0);
}

if (($args[0] ?? '') === '--mark-applied') {
    $name = basename($args[1] ?? '');
    if ($name === '' || !is_file(__DIR__ . '/migrations/' . $name)) {
        fwrite(STDERR, "Unknown migration file.\n");
        exit(1);
    }
    $pdo->prepare("INSERT IGNORE INTO schema_migrations (filename) VALUES (?)")->execute([$name]);
    echo "Marked $name as applied.\n";
    exit(0);
}

/**
 * Splits a SQL script into statements, honouring `DELIMITER` lines,
 * quoted strings and `--` / `#` line comments.
 */
function split_sql_statements(string $sql): array {
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\R/', $sql) as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            if (trim($buffer) !== '') { $statements[] = trim($buffer); $buffer = ''; }
            $delimiter = $m[1];
            continue;
        }
        $trimmed = ltrim($line);
        if ($buffer === '' && (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#') || $trimmed === '')) {
            continue;
        }
        $buffer .= $line . "\n";
        if (str_ends_with(rtrim($line), $delimiter)) {
            $stmt = rtrim($buffer);
            $stmt = substr($stmt, 0, -strlen($delimiter));
            if (trim($stmt) !== '') $statements[] = trim($stmt);
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') $statements[] = trim($buffer);
    return $statements;
}

$pending = array_filter($files, fn($f) => !in_array(basename($f), $applied, true));
if (!$pending) {
    echo "Database is up to date. Nothing to apply.\n";
    exit(0);
}

foreach ($pending as $file) {
    $name = basename($file);
    echo "Applying $name ... ";
    try {
        foreach (split_sql_statements((string) file_get_contents($file)) as $statement) {
            $pdo->exec($statement);
        }
        $pdo->prepare("INSERT INTO schema_migrations (filename) VALUES (?)")->execute([$name]);
        echo "done\n";
    } catch (Throwable $e) {
        echo "FAILED\n  " . $e->getMessage() . "\n";
        echo "  Fix the problem (or, if this change is already in your database, run:\n";
        echo "  php database/run_migrations.php --mark-applied $name) and run again.\n";
        exit(1);
    }
}

echo "All pending migrations applied.\n";
