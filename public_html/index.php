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
<link rel="stylesheet" href="stijl.css?v=6">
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
    <?php // Schatting: statiegeld / 0,15 euro, afgerond op hele stuks.
    $stuks = $sleutel === 's' ? intdiv(max(0, $deel['totaal']), 15) : 0; ?>
    <?php if ($stuks > 0): ?><span class="teller">&plusmn; <?= number_format($stuks, 0, ',', '.') ?> stuks ingeleverd</span><?php endif ?>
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
<?php // GitHub-icoon uit Octicons (MIT-licentie, (c) GitHub Inc.). ?>
<a class="github" href="https://github.com/ruud-kstr/statiegeldpotje" rel="noopener noreferrer" aria-label="Code op GitHub" title="Code op GitHub">
  <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="M10.226 17.284c-2.965-.36-5.054-2.493-5.054-5.256 0-1.123.404-2.336 1.078-3.144-.292-.741-.247-2.314.09-2.965.898-.112 2.111.36 2.83 1.01.853-.269 1.752-.404 2.853-.404 1.1 0 1.999.135 2.807.382.696-.629 1.932-1.1 2.83-.988.315.606.36 2.179.067 2.942.72.854 1.101 2 1.101 3.167 0 2.763-2.089 4.852-5.098 5.234.763.494 1.28 1.572 1.28 2.807v2.336c0 .674.561 1.056 1.235.786 4.066-1.55 7.255-5.615 7.255-10.646C23.5 6.188 18.334 1 11.978 1 5.62 1 .5 6.188.5 12.545c0 4.986 3.167 9.12 7.435 10.669.606.225 1.19-.18 1.19-.786V20.63a2.9 2.9 0 0 1-1.078.224c-1.483 0-2.359-.808-2.987-2.313-.247-.607-.517-.966-1.034-1.033-.27-.023-.359-.135-.359-.27 0-.27.45-.471.898-.471.652 0 1.213.404 1.797 1.235.45.651.921.943 1.483.943.561 0 .92-.202 1.437-.719.382-.381.674-.718.944-.943"/></svg></a>
</body>
</html>
