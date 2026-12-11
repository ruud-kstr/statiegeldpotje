<?php
require __DIR__ . '/../prive/veilig.php';
eis_https();
veiligheidsheaders();
$c = config();
// Paginatitel: de kop zonder sterretjes, bv. "Statiegeldbon".
$naam_site = ucfirst(strtolower(trim($c['titel'], '* ')));
$f = __DIR__ . '/../prive/data/stand.json';
$stand = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
$datum = fn(int $t, string $vorm) => (new DateTime('@' . $t))->setTimezone(new DateTimeZone('Europe/Amsterdam'))->format($vorm);
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($naam_site) ?></title>
<meta name="apple-mobile-web-app-title" content="<?= h($naam_site) ?>">
<link rel="stylesheet" href="stijl.css?v=5">
<link rel="icon" href="favicon.ico" sizes="32x32">
<link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
</head>
<body>
<main>
  <h1><?= h($c['titel']) ?></h1>
<?php if (!$stand): ?>
  <p class="klein">Het saldo is nog niet beschikbaar.</p>
<?php else: ?>
  <?php foreach ($c['namen'] as $sleutel => $naam): $deel = $stand['delen'][$sleutel]; ?>
  <details>
    <summary><span class="rij"><span class="naam"><?= h($naam) ?></span><span><?= euro($deel['totaal']) ?></span><svg class="pijl" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></span>
    <?php // Schatting: statiegeld / 0,15 euro, naar beneden afgerond op tientallen.
    $stuks = $sleutel === 's' ? intdiv(max(0, $deel['totaal']), 15) : 0; ?>
    <?php if ($stuks > 0): ?><span class="teller">&plusmn; <?= number_format($stuks >= 10 ? $stuks - $stuks % 10 : $stuks, 0, ',', '.') ?> stuks ingeleverd</span><?php endif ?>
    </summary>
    <ul>
    <?php foreach ($deel['regels'] as $r): ?>
      <li><span><?= h($r['d']) ?><?= $r['n'] !== '' ? ' · ' . h($r['n']) : '' ?></span><span><?= euro($r['b']) ?></span></li>
    <?php endforeach ?>
    <?php if (!$deel['regels']): ?><li>Nog niets</li><?php endif ?>
    </ul>
  </details>
  <?php endforeach ?>
  <p class="totaal"><span>IN DE POT</span><strong><svg class="stift" viewBox="0 0 200 60" preserveAspectRatio="none" aria-hidden="true"><path d="M4 12C40 6 120 8 196 5L193 30L199 34L190 53C130 55 70 52 6 56L9 38L2 33Z" fill="#FFE83B"/><path d="M8 44C70 39 140 42 192 38" fill="none" stroke="#F7D912" stroke-width="7" opacity=".45"/></svg><span>&euro;<?= euro($stand['saldo']) ?></span></strong></p>
  <?php if ($stand['contant']): ?><p class="klein">Daarnaast contant: &euro;<?= euro($stand['contant']) ?></p><?php endif ?>
  <p class="klein">Bijgewerkt op <?= h($datum($stand['tijd'], 'd-m-Y \o\m H:i')) ?><br>Elke 15 minuten een update</p>
<?php endif ?>
  <h2>Inleggen in de pot</h2>
  <?php $bunq = 'https://bunq.me/' . rawurlencode($c['bunqme_naam']); ?>
  <div class="knoppen">
    <a class="rand" href="<?= h($bunq . '?description=Statiegeld') ?>" rel="noopener noreferrer">
      <svg width="20" height="34" viewBox="17 5 30 54" aria-hidden="true"><rect x="21" y="7" width="22" height="5" rx="2" fill="#222222"/><path d="M21 13h22l4 6v31l-4 7H21l-4-7V19z" fill="#222222"/><path d="M39 27.5a9 9 0 1 0 0 15M21.5 33h13M21.5 38h13" fill="none" stroke="#FFFEFA" stroke-width="3.6"/></svg>
      <span>Statiegeld<br>inleveren</span></a>
    <a class="zwart" href="<?= h($bunq) ?>" rel="noopener noreferrer">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
      <span>Extra inleg<br>doen</span></a>
  </div>
  <div class="streepjes" aria-hidden="true"></div>
</main>
</body>
</html>
