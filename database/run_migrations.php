<?php
/**
 * Database Migration Runner
 * Run this script once to apply all pending migrations
 * 
 * Usage: php database/run_migrations.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// Only allow CLI execution
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from the command line.');
}

echo "🔄 Running database migrations...\n\n";

$migrations_dir = __DIR__ . '/migrations';

if (!is_dir($migrations_dir)) {
    echo "❌ Migrations directory not found.\n";
    exit(1);
}

$migration_files = glob($migrations_dir . '/*.sql');
usort($migration_files, function($a, $b) {
    return strcmp(basename($a), basename($b));
});

if (empty($migration_files)) {
    echo "ℹ️  No migrations found.\n";
    exit(0);
}

foreach ($migration_files as $file) {
    $filename = basename($file);
    echo "Executing: $filename ... ";
    
    try {
        $sql = file_get_contents($file);
        
        // Execute each statement separately (for multiple statements)
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) { return !empty($stmt) && !str_starts_with($stmt, '--'); }
        );
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        echo "✅ Done\n";
    } catch (Exception $e) {
        echo "❌ Error\n";
        echo "   Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\n✅ All migrations completed successfully!\n";
?>
