<?php
// lib/security_init.php
// Centralized security initialization: HTTPS enforcement, headers, session cookie hardening.
if (PHP_SAPI === 'cli') return;

$host = $_SERVER['HTTP_HOST'] ?? '';
// Determine host simple name for localhost detection
$hostOnly = preg_replace('/:.+$/', '', $host);
$isLocalhost = in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);

// Detect HTTPS (consider forwarded proto headers in proxies)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strpos($_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') !== false);

// Enforce HTTPS for non-localhost environments
if (!$isHttps && !$isLocalhost) {
    $uri = 'https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $uri, true, 301);
    exit;
}

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header('X-Permitted-Cross-Domain-Policies: none');

// HSTS only if HTTPS
if ($isHttps) {
    header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
}

// Ensure a session exists and harden session cookie flags
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$secureFlag = $isHttps;
$cookieParams = session_get_cookie_params();
$cookieOptions = [
    'expires' => 0,
    'path' => $cookieParams['path'] ?? '/',
    'domain' => $cookieParams['domain'] ?? '',
    'secure' => $secureFlag,
    'httponly' => true,
    'samesite' => 'Strict',
];
setcookie(session_name(), session_id(), $cookieOptions);

// Regenerate session ID periodically to reduce fixation risk
if (empty($_SESSION['__created']) || (time() - $_SESSION['__created']) > 1800) {
    session_regenerate_id(true);
    $_SESSION['__created'] = time();
}
