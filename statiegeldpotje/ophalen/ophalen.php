<?php
// Haalt saldo en betalingen op en stuurt een kale, ondertekende samenvatting naar de site.
// Namen, rekeningnummers en omschrijvingen van bunq komen niet op de pagina.
require __DIR__ . '/bunq.php';
$c = cfg();
$centen = fn($v) => (int) round(((float) $v) * 100);
try {
    $id = lees('keuze')['rekening'] ?? exit("Nog geen rekening gekozen: php koppel.php\n");
    $s = sessie();
    $alle = rekeningen($s);
    if (!isset($alle[$id])) throw new RuntimeException('Gekozen rekening niet gevonden.');
    $delen = array_fill_keys(['s', 'i', 'u'], ['totaal' => 0, 'regels' => []]);
    foreach (betalingen($s, $id) as $p) {
        $bedrag = $centen($p['amount']['value']);
        $deel = $c['verplaats'][$p['id']] ?? ($bedrag < 0 ? 'u' : (stripos($p['description'] ?? '', 'statiegeld') !== false ? 's' : 'i'));
        if (in_array('--lijst', $argv, true)) {
            printf("%d  %s  %9s  [%s]  %s\n", $p['id'], substr($p['created'], 0, 10), $p['amount']['value'], $deel, $p['description'] ?? '');
        }
        if (!isset($delen[$deel])) continue;
        $delen[$deel]['totaal'] += $bedrag;
        if (count($delen[$deel]['regels']) < 20) {
            $d = (new DateTime($p['created'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Amsterdam'));
            $delen[$deel]['regels'][] = ['d' => $d->format('d-m-Y'), 'b' => $bedrag, 'n' => substr((string) ($c['notities'][$p['id']] ?? ''), 0, 160)];
        }
    }
    if (in_array('--lijst', $argv, true)) exit;

    $body = json_encode(['tijd' => time(), 'saldo' => $centen($alle[$id]['saldo']), 'contant' => $centen($c['contant']), 'delen' => $delen]);
    $geheim = base64_decode(lees('teken')['geheim'] ?? '', true);
    if (!$geheim) throw new RuntimeException('Geen sleutel: php sleutels.php');
    [$code] = http('POST', $c['website_url'], ['Content-Type: application/json',
        'X-Handtekening: ' . base64_encode(sodium_crypto_sign_detached($body, $geheim))], $body);
    if ($code !== 200) throw new RuntimeException("De website weigerde het bericht ($code).");
    echo date('c'), " bijgewerkt\n";
} catch (Throwable $e) {
    fwrite(STDERR, date('c') . ' ' . $e->getMessage() . "\n");
    exit(1);
}
