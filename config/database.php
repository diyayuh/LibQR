<?php
require_once __DIR__ . '/deployment_settings.php';

try {
    $database = deploymentSettings();

    if ($database !== null) {
        foreach (['host', 'dbname', 'username', 'password'] as $key) {
            if (!is_string($database[$key] ?? null) || $database[$key] === '') {
                throw new RuntimeException('Missing database setting in config/deployment.php: ' . $key);
            }
        }
    } elseif (PHP_OS_FAMILY === 'Windows') {
        // Local Windows XAMPP installation.
        $database = [
            'host' => 'localhost',
            'dbname' => 'vsu_qrlib',
            'username' => 'root',
            'password' => '',
        ];
    } else {
        throw new RuntimeException('Missing config/deployment.php.');
    }

    $pdo = new PDO(
        "mysql:host={$database['host']};dbname={$database['dbname']};charset=utf8mb4",
        $database['username'],
        $database['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

} catch (RuntimeException | ParseError $e) {
    if (PHP_SAPI === 'cli' && !empty($throwOnDatabaseConnectionFailure)) {
        throw $e;
    }

    error_log('Database connection error: ' . $e->getMessage());

    http_response_code(500);
    exit('Database connection failed. Please check the configuration.');
}
