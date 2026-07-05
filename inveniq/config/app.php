<?php
/**
 * Global app config — brand, paths, session bootstrap.
 */
define('APP_NAME', 'InvenIQ');
define('APP_TAGLINE', 'Smart Inventory. Smarter Decisions.');
define('APP_VERSION', '1.0.0');

// Detect base URL automatically — works under any XAMPP folder name.
// Strips /modules/... or /api/... from the current script path to find the app root.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
foreach (['/modules', '/api', '/uploads', '/reports'] as $marker) {
    $pos = strpos($scriptDir, $marker);
    if ($pos !== false) { $scriptDir = substr($scriptDir, 0, $pos); break; }
}
if ($scriptDir === '' || $scriptDir === '.') $scriptDir = '/';
define('BASE_URL', rtrim($scriptDir, '/') . '/');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
