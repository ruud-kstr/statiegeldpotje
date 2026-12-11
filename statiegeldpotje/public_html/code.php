<?php
// Toont eenmalig de code die bunq terugstuurt. Zonder je client secret is die waardeloos.
require __DIR__ . '/../prive/veilig.php';
eis_https();
veiligheidsheaders();
$schoon = fn($v) => is_string($v) && preg_match('/^[A-Za-z0-9._~-]{1,300}$/', $v) ? $v : '';
$code = $schoon($_GET['code'] ?? '');
$state = $schoon($_GET['state'] ?? '');
?><!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Code</title><link rel="stylesheet" href="stijl.css"></head>
<body><main>
<?php if ($code && $state): ?><p>Kopieer deze regel naar koppel.php:</p><p><strong><?= h("$code $state") ?></strong></p>
<?php else: ?><p>Geen code ontvangen.</p><?php endif ?>
</main></body></html>
