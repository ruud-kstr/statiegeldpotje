<?php
// Controleert of de server geschikt is en de mappen goed staan.
if (PHP_SAPI !== 'cli') exit;
$ok = function (bool $goed, string $wat) { echo $goed ? '[ok]   ' : '[FOUT] ', $wat, "\n"; };
$basis = dirname(__DIR__);
$ok(PHP_VERSION_ID >= 80100, 'PHP 8.1 of hoger (nu ' . PHP_VERSION . ')');
foreach (['curl', 'openssl', 'sodium'] as $e) $ok(extension_loaded($e), "extensie $e");
$ok(is_writable(__DIR__ . '/data'), 'ophalen/data is schrijfbaar');
$ok(is_writable("$basis/prive/data"), 'prive/data is schrijfbaar');
$ok(is_file("$basis/public_html/ontvang.php"), 'public_html staat naast ophalen en prive');
$ok(!preg_match('~/(public_html|private_html)(/|$)~', __DIR__), 'ophalen staat buiten public_html');
