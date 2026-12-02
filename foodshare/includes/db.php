<?php
declare(strict_types=1);

// Database configuration (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'foodshare_db');

// Compute BASE_URL dynamically so the app works in /foodshare or any root folder
if (!defined('BASE_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(dirname(__DIR__)) ?: '';
    $docRootNorm = strtolower(str_replace('\\', '/', rtrim($docRoot, '/\\')));
    $appRootNorm = strtolower(str_replace('\\', '/', rtrim($appRoot, '/\\')));
    $appRootOrig = str_replace('\\', '/', rtrim($appRoot, '/\\'));

    if ($docRootNorm !== '' && strpos($appRootNorm, $docRootNorm) === 0) {
        $rel = substr($appRootOrig, strlen($docRootNorm));
        $rel = '/' . ltrim((string) $rel, '/');
        define('BASE_URL', $rel === '/' ? '' : rtrim($rel, '/'));
    } else {
        define('BASE_URL', '');
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    $safeError = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Error — FoodShare</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f6f8f4; color: #1b2a1e; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 24px; }
        .card { max-width: 560px; background: #fff; border: 1px solid #dbe5db; border-radius: 16px; padding: 32px; box-shadow: 0 12px 30px rgba(17, 46, 26, 0.08); }
        h1 { margin-top: 0; color: #b91c1c; font-size: 1.35rem; }
        code { background: #f1f5f1; padding: 2px 6px; border-radius: 6px; }
        ol { padding-left: 20px; line-height: 1.7; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Database Connection Failed</h1>
        <p>FoodShare could not connect to the MySQL database <code>foodshare_db</code>.</p>
        <ol>
            <li>Open <strong>XAMPP Control Panel</strong> and make sure <strong>MySQL</strong> is running.</li>
            <li>Open <code>http://localhost/phpmyadmin</code> and import <code>database.sql</code>.</li>
            <li>Verify credentials in <code>includes/db.php</code>.</li>
        </ol>
        <p><small>Details: {$safeError}</small></p>
    </div>
</body>
</html>
HTML;
    exit;
}
