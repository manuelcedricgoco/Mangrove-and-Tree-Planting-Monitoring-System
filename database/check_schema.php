<?php
/**
 * Check and Add Password Reset Columns
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// SECURITY: this reveals schema details and must only ever run from the CLI.
// (The database/ folder also has its own .htaccess denying all web access —
// this check is defense in depth in case that ever gets misconfigured.)
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

echo "🔍 Checking users table structure...\n\n";

try {
    // Check if columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'password_reset_%'");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $has_token = in_array('password_reset_token', $existing_columns);
    $has_expires = in_array('password_reset_expires', $existing_columns);
    
    echo "Current columns:\n";
    echo "  - password_reset_token: " . ($has_token ? "✅ EXISTS\n" : "❌ MISSING\n");
    echo "  - password_reset_expires: " . ($has_expires ? "✅ EXISTS\n" : "❌ MISSING\n");
    
    if (!$has_token || !$has_expires) {
        echo "\nAdding missing columns...\n";
        
        if (!$has_token) {
            echo "  - Adding password_reset_token column... ";
            $pdo->exec("ALTER TABLE users ADD COLUMN password_reset_token VARCHAR(64) NULL AFTER password_hash");
            echo "✅ Done\n";
        }
        
        if (!$has_expires) {
            echo "  - Adding password_reset_expires column... ";
            $pdo->exec("ALTER TABLE users ADD COLUMN password_reset_expires DATETIME NULL AFTER password_reset_token");
            echo "✅ Done\n";
        }
        
        // Add indexes
        echo "\nAdding indexes...\n";
        echo "  - Adding password_reset_token index... ";
        try {
            $pdo->exec("CREATE INDEX idx_users_password_reset_token ON users(password_reset_token)");
            echo "✅ Done\n";
        } catch (Exception $e) {
            echo "⚠️  Already exists\n";
        }
        
        echo "  - Adding password_reset_expires index... ";
        try {
            $pdo->exec("CREATE INDEX idx_users_password_reset_expires ON users(password_reset_expires)");
            echo "✅ Done\n";
        } catch (Exception $e) {
            echo "⚠️  Already exists\n";
        }
        
        echo "\n✅ Database schema updated successfully!\n";
    } else {
        echo "\n✅ Database schema is already up to date!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
