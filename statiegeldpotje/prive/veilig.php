<?php
ini_set('display_errors', '0');

function config(): array {
    static $c;
    return $c ??= require __DIR__ . '/config.php';
}

// Https verplicht; alleen op de eigen computer (testen) mag het zonder.
function eis_https(): void {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $lokaal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
    if (!$https && !$lokaal) {
        http_response_code(403);
        exit('Alleen via https.');
    }
}

function veiligheidsheaders(): void {
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    header('Strict-Transport-Security: max-age=31536000');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');
    header_remove('X-Powered-By');
}

function h($t): string {
    return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
}

function euro(int $centen): string {
    return number_format($centen / 100, 2, ',', '.');
}
