<?php
/**
 * Environment Variables Loader
 * Neural Nexus - Server/Client File Management
 */

function loadEnv($path = null) {
    if ($path === null) {
        $path = dirname(__DIR__) . '/.env';
    }
    
    if (!file_exists($path)) {
        return false;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse key=value pairs
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            // Set environment variable
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
    
    return true;
}

// Helper functions to get environment variables with defaults
function env($key, $default = null) {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function getServerFileSuffix() {
    return env('SERVER_FILE_SUFFIX', '-server');
}

function getClientFileSuffix() {
    return env('CLIENT_FILE_SUFFIX', '-client');
}

function getServerApiPath() {
    return env('SERVER_API_PATH', 'api');
}

function getClientPagesPath() {
    return env('CLIENT_PAGES_PATH', 'pages');
}

function getAdminApiPath() {
    return env('ADMIN_API_PATH', 'admin/api');
}

function getAdminClientPath() {
    return env('ADMIN_CLIENT_PATH', 'admin/sections');
}

function isServerClientSeparationEnabled() {
    return env('ENABLE_SERVER_CLIENT_SEPARATION', 'true') === 'true';
}

function shouldAutoRedirectOldPaths() {
    return env('AUTO_REDIRECT_OLD_PATHS', 'true') === 'true';
}

// Load environment variables
loadEnv();
?>
