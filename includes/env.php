<?php
/**
 * Minimal .env loader (no Composer dependency).
 * Reads KEY=VALUE lines from a .env file at the project root, if present,
 * and exposes them via getenv()/$_ENV without overwriting any variable
 * that the server environment has already set (real server env always wins).
 *
 * Lines starting with # are comments. Quoted values have surrounding
 * single/double quotes stripped.
 */
function load_env(string $path): void {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Strip matching surrounding quotes
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($key === '') continue;

        // Never override a variable already set by the real server/OS environment.
        if (getenv($key) !== false) continue;

        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}
