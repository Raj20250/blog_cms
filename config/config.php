<?php
// Simple .env parser and config loader for this project
if (!function_exists('load_env_file')) {
    function load_env_file(string $path): array {
        $result = [];
        if (!file_exists($path)) return $result; 
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); // read file into array, ignoring empty lines
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue; 
            if (!strpos($line, '=')) continue; // skip lines without '='
            [$key, $val] = array_map('trim', explode('=', $line, 2)); // split on first '=' and trim whitespace
            $val = trim($val, " \t\n\r\0\x0B\"'");
            $result[$key] = $val; // store in result array
        }
        return $result;
    }
}
// Load .env file if it exists
$env = load_env_file(__DIR__ . '/../.env');

// fallback to environment variables if set
$config = [
    'db' => [
        'host' => $env['DB_HOST'] ?? getenv('DB_HOST') ?? '127.0.0.1',
        'name' => $env['DB_NAME'] ?? getenv('DB_NAME') ?? 'blog_cms',
        'user' => $env['DB_USER'] ?? getenv('DB_USER') ?? 'root',
        'pass' => $env['DB_PASS'] ?? getenv('DB_PASS') ?? '',
        'charset' => $env['DB_CHARSET'] ?? getenv('DB_CHARSET') ?? 'utf8mb4',
    ],
    // other config options can go here, e.g. app settings, cache settings, etc.
    'app' => [
        'env' => $env['APP_ENV'] ?? getenv('APP_ENV') ?? 'production',
        'debug' => ($env['APP_DEBUG'] ?? getenv('APP_DEBUG') ?? 'false') === 'true'
    ]
];

// Allow overriding config with environment variables directly
return $config;
