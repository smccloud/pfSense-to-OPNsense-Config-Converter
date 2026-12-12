<?php
/**
 * Read-only shared-hosting environment probe.
 *
 * This file is optional and is not part of the production converter.
 * It returns a small JSON document with PHP, module, extension, and limit
 * information. It does not write files, create sessions, set cookies, or store
 * user data.
 *
 * DELETE THIS FILE IMMEDIATELY AFTER USE.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

/**
 * Apache module names are not available on every SAPI. Return null when the
 * host cannot enumerate them instead of incorrectly reporting "missing".
 *
 * @param array<int, string> $modules
 */
function hosting_check_module(array $modules, string $name): ?bool
{
    if ($modules === []) {
        return null;
    }

    return in_array($name, $modules, true);
}

$apacheModules = function_exists('apache_get_modules') ? apache_get_modules() : [];

$moduleMap = [
    'headers' => 'mod_headers',
    'deflate' => 'mod_deflate',
    'expires' => 'mod_expires',
    'rewrite' => 'mod_rewrite',
    'mime' => 'mod_mime',
    'http2' => 'mod_http2',
    'ssl' => 'mod_ssl',
];

$modules = [];
foreach ($moduleMap as $label => $moduleName) {
    $modules[$label] = hosting_check_module($apacheModules, $moduleName);
}

$extensionNames = [
    'json',
    'openssl',
    'mbstring',
    'xml',
    'zip',
    'curl',
    'gd',
    'fileinfo',
    'intl',
    'pdo',
    'mysqli',
    'sqlite3',
];

$extensions = [];
foreach ($extensionNames as $extensionName) {
    $extensions[$extensionName] = extension_loaded($extensionName);
}

$opcacheEnabled = null;
if (function_exists('opcache_get_status')) {
    $opcacheStatus = @opcache_get_status(false);
    if (is_array($opcacheStatus)) {
        $opcacheEnabled = (bool) ($opcacheStatus['opcache_enabled'] ?? false);
    }
}

$disabledFunctions = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) ini_get('disable_functions'))
)));

$response = [
    'ok' => true,
    'probe' => 'hosting-check',
    'version' => 1,
    'generated_at' => gmdate('c'),
    'note' => 'Read-only diagnostic. No files were written and no user data was stored. Delete this file after use.',
    'php' => [
        'version' => PHP_VERSION,
        'sapi' => PHP_SAPI,
        'os_family' => defined('PHP_OS_FAMILY') ? PHP_OS_FAMILY : PHP_OS,
        'architecture' => function_exists('php_uname') ? (@php_uname('m') ?: null) : null,
    ],
    'server' => [
        'software' => $_SERVER['SERVER_SOFTWARE'] ?? null,
        'https' => (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        ),
    ],
    'apache_modules' => $modules,
    'apache_module_enumeration_available' => $apacheModules !== [],
    'extensions' => $extensions,
    'opcache_enabled' => $opcacheEnabled,
    'limits' => [
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'max_input_time' => ini_get('max_input_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_file_uploads' => ini_get('max_file_uploads'),
        'max_input_vars' => ini_get('max_input_vars'),
    ],
    'ini' => [
        'allow_url_fopen' => filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN),
        'open_basedir_restricted' => ini_get('open_basedir') !== '',
        'disabled_function_count' => count($disabledFunctions),
        'disabled_functions' => $disabledFunctions,
    ],
    'directory_writable' => function_exists('is_writable') ? is_writable(__DIR__) : null,
    'disk_free_space_bytes' => function_exists('disk_free_space') ? (@disk_free_space(__DIR__) ?: null) : null,
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
